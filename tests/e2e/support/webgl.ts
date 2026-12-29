import type { Locator, Page } from '@playwright/test';
import { test } from './test';

/**
 * Whether the engine draws WebGL 2 here; shared by every spec that opens the 3D view. CI's Linux Firefox has none
 * (#173, D-538, D-2476), so a test that needs the 3D stage says so, and the fallback tests cover that path.
 *
 * @param page The page.
 */
export const drawsWebGL = ( page: Page ): Promise< boolean > =>
	page.evaluate(
		() => null !== document.createElement( 'canvas' ).getContext( 'webgl2' )
	);

/**
 * Skip the test where the engine draws no WebGL 2, saying what covers it: the skip written once, where 15 specs each
 * wrote it (the 1.14.0 audit's TJS-30). Ask it before the page opens: the engine's WebGL 2 is the same on a blank page,
 * and a browser with none skips without loading the builder (D-3775).
 *
 * @param page The page.
 * @param why  What the skip leaves to another test, or what never shows without it.
 */
export async function needsWebGL(
	page: Page,
	why = 'the fallback tests cover it'
): Promise< void > {
	test.skip(
		! ( await drawsWebGL( page ) ),
		`This browser has no WebGL 2 here (D-538, D-2476); ${ why }.`
	);
}

/** A rectangle of one colour, on a picture made in the page. */
export interface Fill {
	colour: string;
	x: number;
	y: number;
	width: number;
	height: number;
}

/**
 * A PNG made in the page, as base64: transparent but for the fills given, in order. Three tests each drew and encoded
 * their own (the 1.11.0 audit's ALL-J2-12, D-3437).
 *
 * @param page   The page.
 * @param width  Its width.
 * @param height Its height.
 * @param fills  What is painted on it.
 */
export const paperPng = (
	page: Page,
	width: number,
	height: number,
	fills: Fill[] = []
): Promise< string > =>
	page.evaluate(
		async ( [ wide, high, painted ] ) => {
			const paper = new OffscreenCanvas( wide, high );
			const pen = paper.getContext( '2d' )!;
			pen.clearRect( 0, 0, wide, high );
			for ( const fill of painted ) {
				pen.fillStyle = fill.colour;
				pen.fillRect( fill.x, fill.y, fill.width, fill.height );
			}
			const bytes = new Uint8Array(
				await ( await paper.convertToBlob() ).arrayBuffer()
			);
			let text = '';
			for ( const byte of bytes ) {
				text += String.fromCharCode( byte );
			}
			return btoa( text );
		},
		[ width, height, fills ] as const
	);

/**
 * The pixel in the middle of a shot of the element, as red, green, blue and alpha.
 *
 * @param page  The page, which decodes the shot.
 * @param shown The element.
 */
export async function middlePixel(
	page: Page,
	shown: Locator
): Promise< number[] > {
	const shot = ( await shown.screenshot() ).toString( 'base64' );
	return page.evaluate( async ( png ) => {
		const image = await createImageBitmap(
			await ( await fetch( `data:image/png;base64,${ png }` ) ).blob()
		);
		const paper = new OffscreenCanvas( image.width, image.height );
		const pen = paper.getContext( '2d' )!;
		pen.drawImage( image, 0, 0 );
		return Array.from(
			pen.getImageData(
				Math.floor( image.width / 2 ),
				Math.floor( image.height / 2 ),
				1,
				1
			).data
		);
	}, shot );
}

/** What a shot holds against its ground, the colour of its top right corner. */
export interface Scanned {
	width: number;
	height: number;
	/** The box of every pixel off the ground: left, top, right and bottom, or -1s where there is none. */
	box: [ number, number, number, number ];
	/** The middle of the strong red pixels and of the strong blue ones, against the box's middle, or null. */
	red: [ number, number ] | null;
	blue: [ number, number ] | null;
}

/**
 * Scan a shot of the element: the box of what is drawn off the ground, and where its red and blue lie. Two tests each
 * scanned their own (the 1.11.0 audit's ALL-J2-12, D-3437).
 *
 * @param page  The page, which decodes the shot.
 * @param shown The element.
 * @param bare  Whether grey counts as ground too, as the floor, the shadow and the bare metal are grey.
 */
export async function scanShot(
	page: Page,
	shown: Locator,
	bare = false
): Promise< Scanned > {
	const shot = ( await shown.screenshot() ).toString( 'base64' );
	return page.evaluate(
		async ( [ png, greyIsGround ] ) => {
			const image = await createImageBitmap(
				await ( await fetch( `data:image/png;base64,${ png }` ) ).blob()
			);
			const paper = new OffscreenCanvas( image.width, image.height );
			const pen = paper.getContext( '2d' )!;
			pen.drawImage( image, 0, 0 );
			const { data } = pen.getImageData(
				0,
				0,
				image.width,
				image.height
			);
			const corner = ( image.width - 1 ) * 4;
			const ground = [ 0, 1, 2 ].map( ( c ) => data[ corner + c ]! );
			const box: [ number, number, number, number ] = [
				image.width,
				image.height,
				-1,
				-1,
			];
			const sums = { red: [ 0, 0, 0 ], blue: [ 0, 0, 0 ] };
			for ( let y = 0; y < image.height; y++ ) {
				for ( let x = 0; x < image.width; x++ ) {
					const i = ( y * image.width + x ) * 4;
					const [ r, g, b ] = [
						data[ i ]!,
						data[ i + 1 ]!,
						data[ i + 2 ]!,
					];
					const grey = Math.max( r, g, b ) - Math.min( r, g, b ) <= 8;
					if (
						Math.abs( r - ground[ 0 ]! ) +
							Math.abs( g - ground[ 1 ]! ) +
							Math.abs( b - ground[ 2 ]! ) >
							24 &&
						! ( greyIsGround && grey )
					) {
						box[ 0 ] = Math.min( box[ 0 ], x );
						box[ 1 ] = Math.min( box[ 1 ], y );
						box[ 2 ] = Math.max( box[ 2 ], x );
						box[ 3 ] = Math.max( box[ 3 ], y );
					}
					let colour: number[] | null = null;
					if ( r > 100 && r > 2 * g && r > 2 * b ) {
						colour = sums.red;
					} else if ( b > 100 && b > 2 * r && b > 1.5 * g ) {
						colour = sums.blue;
					}
					if ( colour ) {
						colour[ 0 ]! += x;
						colour[ 1 ]! += y;
						colour[ 2 ]! += 1;
					}
				}
			}
			const middle = [
				( box[ 0 ] + box[ 2 ] ) / 2,
				( box[ 1 ] + box[ 3 ] ) / 2,
			];
			const from = ( [ x, y, n ]: number[] ):
				[ number, number ] | null =>
				n! > 0
					? [ x! / n! - middle[ 0 ]!, y! / n! - middle[ 1 ]! ]
					: null;
			return {
				width: image.width,
				height: image.height,
				box,
				red: from( sums.red ),
				blue: from( sums.blue ),
			};
		},
		[ shot, bare ] as const
	);
}
