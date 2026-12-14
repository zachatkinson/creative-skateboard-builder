import { readFileSync } from 'node:fs';
import path from 'node:path';
import { test, expect, Page, SITE } from './support/test';

/**
 * Cowork's 0.8.0 review, F1 (#53; D-229): on the demo's dark Kadence, whose "contrast" preset is dark too, focus took
 * that colour and could not be seen on the near-black page, on a deck card and on the step's Next, where the theme's
 * own dark ring on buttons won. Here, on the same palette (the e2e theme mu-plugin's `demo-dark`), focus is moved by
 * the keyboard alone, and each ring must stand out from the page behind it at 3:1 or better (WCAG 2.4.11), in one of
 * its two tones, and be the builder's, not the theme's.
 */

const page = (): string =>
	(
		JSON.parse(
			readFileSync(
				path.join( process.cwd(), 'tmp', 'e2e-builder.json' ),
				'utf8'
			)
		) as { page: string }
	 ).page;

/**
 * A colour's relative luminance (WCAG 2.2), from `rgb(…)` or `rgba(…)` as computed styles write it.
 *
 * @param colour The computed colour.
 */
function luminance( colour: string ): number {
	const [ r, g, b ] = ( colour.match( /[\d.]+/g ) || [] )
		.slice( 0, 3 )
		.map( Number )
		.map( ( value ) => {
			const c = value / 255;
			return c <= 0.03928 ? c / 12.92 : ( ( c + 0.055 ) / 1.055 ) ** 2.4;
		} );
	return 0.2126 * ( r ?? 0 ) + 0.7152 * ( g ?? 0 ) + 0.0722 * ( b ?? 0 );
}

/**
 * The contrast ratio of two computed colours.
 *
 * @param a One colour.
 * @param b The other.
 */
function ratio( a: string, b: string ): number {
	const one = luminance( a );
	const two = luminance( b );
	return ( Math.max( one, two ) + 0.05 ) / ( Math.min( one, two ) + 0.05 );
}

// The ring is the same at every width, so it is read at a desktop's, in each engine.
const DESKTOPS = [ 'chromium-desktop', 'firefox-desktop', 'webkit-desktop' ];
const ONE_WIDTH = 'A desktop width: the ring is the same at every width.';

/**
 * Open the deck step with a width in the link, so the step lists a deck to focus (D-241), and wait for it.
 *
 * @param on The page.
 */
async function decks( on: Page ) {
	const url = new URL( page() );
	url.searchParams.set( 'cbuild[_width]', '8in' );
	await on.goto( url.toString() );
	await expect( on.locator( '.cbuild' ) ).toHaveAttribute(
		'aria-busy',
		'false'
	);
}

/**
 * Press Tab until the element `selector` matches has focus, or the focus ring's element does.
 *
 * @param on       The page.
 * @param selector What should come to have focus.
 */
async function tabTo( on: Page, selector: string ) {
	// Safari's Tab reaches only text fields and the like, the rest with Option-Tab, and Playwright's WebKit keeps
	// that default (D-408), as guide.spec.ts and builder.spec.ts press it (ALL-M-18, D-3008).
	const tab =
		'webkit' === on.context().browser()?.browserType().name()
			? 'Alt+Tab'
			: 'Tab';
	for ( let i = 0; i < 120; i++ ) {
		await on.keyboard.press( tab );
		if (
			await on.evaluate(
				( s ) =>
					document.documentElement.ownerDocument.activeElement?.matches(
						s
					) ?? false,
				selector
			)
		) {
			return;
		}
	}
	throw new Error( `Tab never reached ${ selector }` );
}

/**
 * The ring around the element `selector` matches: its outline and the colour of the band its box-shadow draws.
 *
 * @param on       The page.
 * @param selector The element the ring is drawn on.
 */
async function ring( on: Page, selector: string ) {
	return on.evaluate( ( s ) => {
		const element = document.querySelector( s );
		if ( ! element ) {
			throw new Error( `No ${ s }` );
		}
		const style = getComputedStyle( element );
		const band = style.boxShadow.match( /rgba?\([^)]+\)(?![^,]*inset)/g );
		return {
			outline: style.outlineColor,
			width: parseFloat( style.outlineWidth ),
			outlineStyle: style.outlineStyle,
			band: band?.[ band.length - 1 ] ?? '',
			ground: getComputedStyle( document.body ).backgroundColor,
		};
	}, selector );
}

test.describe( 'Focus on a dark theme whose contrast colour is dark', () => {
	test.beforeEach( async ( { context, baseURL } ) => {
		const url = baseURL || SITE;
		await context.addCookies( [
			{ name: 'cbuild_e2e_theme', value: 'kadence', url },
			{ name: 'cbuild_e2e_scheme', value: 'demo-dark', url },
		] );
	} );

	test( 'a deck card and the footer’s Next each show a ring that stands out from the page', async ( {
		page: on,
	}, info ) => {
		test.skip( ! DESKTOPS.includes( info.project.name ), ONE_WIDTH );
		await decks( on );
		// The page is the demo's: near-black behind a dark "contrast" preset.
		expect(
			await on.evaluate( () =>
				getComputedStyle( document.documentElement )
					.getPropertyValue( '--wp--preset--color--contrast' )
					.trim()
			)
		).toBe( '#2a2a2a' );

		const checks = [
			{
				name: 'a deck card',
				focus: '.cbuild-card__control',
				drawn: '.cbuild-card:has(> .cbuild-card__control:focus-visible)',
			},
			// The footer's Next stands in for the step's own, which is hidden (D-271).
			{
				name: 'the footer’s Next',
				focus: '.cbuild-bar__next:not([hidden])',
				drawn: '.cbuild-bar__next:focus-visible',
			},
		];
		for ( const check of checks ) {
			await tabTo( on, check.focus );
			// The ring comes whole, with no transition of a theme's on its way (#309, D-2791): Kadence's button
			// carries one on every property, and under load the footer's Next ring was read at 1.51:1 between its
			// two tones while the colours moved, which a shopper sees as much as a test.
			expect(
				await on
					.locator( check.drawn )
					.evaluate( ( drawn ) =>
						drawn
							.getAnimations()
							.map(
								( one ) =>
									( one as CSSTransition )
										.transitionProperty ??
									one.constructor.name
							)
					),
				`${ check.name }: what moves as focus comes`
			).toEqual( [] );
			// The width is read as before, once the ring is drawn.
			await expect
				.poll( async () => ( await ring( on, check.drawn ) ).width, {
					message: check.name,
				} )
				.toBe( 2 );
			const seen = await ring( on, check.drawn );
			expect( seen.outlineStyle, check.name ).toBe( 'solid' );
			expect(
				Math.max(
					ratio( seen.outline, seen.ground ),
					seen.band ? ratio( seen.band, seen.ground ) : 1
				),
				`${ check.name }: ${ JSON.stringify( seen ) }`
			).toBeGreaterThanOrEqual( 3 );
			// The two tones contrast with each other too, so the ring reads on a ground of either.
			expect(
				ratio( seen.outline, seen.band ),
				check.name
			).toBeGreaterThanOrEqual( 3 );
		}
	} );
} );

// ALL-G-8 (D-2419): the step's heading takes focus as a step comes (spec: Accessibility). A rule said it was never
// boxed, and the ring's rule outranked it, so Enter on Next boxed it. It is ringed where the browser shows focus, after
// a key, so a keyboard shopper sees where they now are; a press of the pointer leaves it unboxed, a theme's `:focus`
// outline included.
test.describe( "The step's heading, given focus by Next", () => {
	test( 'is ringed after Enter on Next, and not after a click on it', async ( {
		page: on,
	}, info ) => {
		test.skip( ! DESKTOPS.includes( info.project.name ), ONE_WIDTH );
		await decks( on );
		await tabTo( on, '.cbuild-card__control' );
		await on.keyboard.press( 'Space' );
		await expect( on.locator( '.cbuild-card--chosen' ) ).toHaveCount( 1 );
		await tabTo( on, '.cbuild-bar__next:not([hidden])' );
		await on.keyboard.press( 'Enter' );
		const heading = on.locator( '.cbuild__heading' );
		await expect( heading ).toContainText( /trucks/i );
		await expect( heading ).toBeFocused();
		const drawn = () =>
			heading.evaluate( ( element ) => {
				const style = getComputedStyle( element );
				return `${ style.outlineStyle } ${ parseFloat(
					style.outlineWidth
				) }`;
			} );
		await expect
			.poll( drawn, { message: 'by the keyboard' } )
			.toBe( 'solid 2' );
		await on.locator( '.cbuild-card' ).first().click();
		await expect( on.locator( '.cbuild-card--chosen' ) ).toHaveCount( 1 );
		await on.locator( '.cbuild-bar__next:not([hidden])' ).click();
		await expect( heading ).toContainText( /wheels/i );
		await expect( heading ).toBeFocused();
		expect( ( await drawn() ).split( ' ' )[ 0 ], 'by the pointer' ).toBe(
			'none'
		);
	} );
} );
