/**
 * Contrast as painted, for every browser test that measures it (the 1.11.0 audit's ALL-J-3 and ALL-J2-6, D-3434).
 *
 * Relative luminance was written in eight places with two thresholds, and three of them read a transparent ground as
 * black: light words on a see-through fill over a white page passed as if on black. Here the page gives only the
 * colours, as computed: the element's own (its words or its border) and each ground behind it, up to the root. The
 * grounds are laid over the canvas's white from the root down, each by its alpha, and the words over the ground they
 * make, so a colour half see-through counts as the mix a shopper sees (WCAG 2.2's relative luminance, sRGB's 0.04045).
 */
import type { Locator } from '@playwright/test';

/** A colour's channels, each 0 to 1, and its alpha. */
export interface Rgba {
	r: number;
	g: number;
	b: number;
	a: number;
}

/** What an element is painted in: its colour, and each ground behind it from the nearest out. */
export interface Paint {
	colour: string;
	grounds: string[];
}

/** Which of an element's colours is measured, and where its ground starts. */
export interface PaintAsked {
	/** Its words (`-webkit-text-fill-color` where set, else `color`), or its border's top edge. */
	part: 'words' | 'border';
	/** Its own fill and out, or its parent's and out: a border sits on the page, not on its own fill. */
	from: 'own' | 'parent';
}

/** The canvas's white, under every page's grounds. */
const CANVAS: Rgba = { r: 1, g: 1, b: 1, a: 1 };

/**
 * In the page: an element's colour and the grounds behind it, as computed. Run by `evaluate()`, so it holds all it
 * needs.
 *
 * @param element The element.
 * @param asked   Which colour, and where the ground starts.
 */
export function paintOf( element: Element, asked: PaintAsked ): Paint {
	const own = getComputedStyle( element );
	const colour =
		'border' === asked.part
			? own.borderTopColor
			: own.webkitTextFillColor || own.color;
	const grounds: string[] = [];
	for (
		let at: Element | null =
			'own' === asked.from ? element : element.parentElement;
		at;
		at = at.parentElement
	) {
		grounds.push( getComputedStyle( at ).backgroundColor );
	}
	return { colour, grounds };
}

/**
 * A computed colour's channels: `rgb()` and `rgba()`, with commas or spaces, `color(srgb …)` (a relative colour, as
 * the accent is from 1.9.0, D-2411), and `transparent`.
 *
 * @param colour The computed colour.
 */
export function parse( colour: string ): Rgba {
	if ( 'transparent' === colour.trim() ) {
		return { r: 0, g: 0, b: 0, a: 0 };
	}
	const scale = colour.trim().startsWith( 'color(' ) ? 1 : 255;
	const parts = ( colour.match( /-?[\d.]+%?/g ) ?? [] ).map( ( part ) =>
		part.endsWith( '%' )
			? Number( part.slice( 0, -1 ) ) / 100
			: Number( part )
	);
	if ( parts.length < 3 ) {
		throw new Error( `Not a colour this reads: ${ colour }` );
	}
	return {
		r: parts[ 0 ]! / scale,
		g: parts[ 1 ]! / scale,
		b: parts[ 2 ]! / scale,
		a: parts[ 3 ] ?? 1,
	};
}

/**
 * One colour laid over another, by the top one's alpha.
 *
 * @param top   The colour on top.
 * @param under The colour under it, opaque.
 */
export function over( top: Rgba, under: Rgba ): Rgba {
	const mix = ( a: number, b: number ) => a * top.a + b * ( 1 - top.a );
	return {
		r: mix( top.r, under.r ),
		g: mix( top.g, under.g ),
		b: mix( top.b, under.b ),
		a: 1,
	};
}

/**
 * The ground the grounds make, laid from the root down over the canvas's white.
 *
 * @param grounds Each ground, from the nearest out.
 */
export function groundOf( grounds: string[] ): Rgba {
	return [ ...grounds ]
		.reverse()
		.reduce( ( under, ground ) => over( parse( ground ), under ), CANVAS );
}

/**
 * A colour's relative luminance (WCAG 2.2). A colour given as a string is taken as opaque.
 *
 * @param colour The colour.
 */
export function luminance( colour: string | Rgba ): number {
	const { r, g, b } = 'string' === typeof colour ? parse( colour ) : colour;
	const linear = ( c: number ) =>
		c <= 0.04045 ? c / 12.92 : ( ( c + 0.055 ) / 1.055 ) ** 2.4;
	return 0.2126 * linear( r ) + 0.7152 * linear( g ) + 0.0722 * linear( b );
}

/**
 * The contrast ratio of two luminances.
 *
 * @param one   One luminance.
 * @param other The other.
 */
export function ratio( one: number, other: number ): number {
	return (
		( Math.max( one, other ) + 0.05 ) / ( Math.min( one, other ) + 0.05 )
	);
}

/**
 * The contrast of what a paint says: its colour laid over its ground, against that ground.
 *
 * @param paint The element's colour and grounds.
 */
export function contrastOf( paint: Paint ): number {
	const ground = groundOf( paint.grounds );
	return ratio(
		luminance( over( parse( paint.colour ), ground ) ),
		luminance( ground )
	);
}

/**
 * The ground a paint's colour sits on, as `rgb()`, for a failure's message.
 *
 * @param paint The element's colour and grounds.
 */
export function groundSaid( paint: Paint ): string {
	const { r, g, b } = groundOf( paint.grounds );
	return `rgb(${ [ r, g, b ]
		.map( ( c ) => Math.round( c * 255 ) )
		.join( ', ' ) })`;
}

/**
 * The contrast of an element's words, or its border, as painted on the page.
 *
 * @param element The element.
 * @param asked   Which colour, and where its ground starts: its words on its own fill and out, unless said.
 */
export async function paintContrast(
	element: Locator,
	asked: Partial< PaintAsked > = {}
): Promise< number > {
	return contrastOf(
		await element.evaluate( paintOf, {
			part: asked.part ?? 'words',
			from: asked.from ?? 'own',
		} )
	);
}
