/**
 * The shopper's graphic editor (spec: Your own graphic (Module A), The editor (A2)): once a graphic is placed, the deck
 * being edited is in view, at 1280 by 900 px and at 390 px, without the shopper scrolling the stage or the page (the
 * M23 walkthrough, W3, D-4041).
 */

import { expect, test } from './support/test';
import { clearUploads, editorHooks, upload } from './support/graphic-editor';

clearUploads();

/** Where the page is as the shopper chooses the file: at its top, as the walkthrough had it, or at the file field. */
const STARTS = [ 'the page at its top', 'the file field in view' ] as const;

test.describe( 'the graphic editor once a graphic is placed', () => {
	editorHooks();

	for ( const start of STARTS ) {
		test( `shows the whole deck being edited, from ${ start }`, async ( {
			page,
			isMobile,
			javaScriptEnabled,
		} ) => {
			test.skip(
				false === javaScriptEnabled,
				'Without the script the plain form reloads the page at the editor.'
			);
			// A phone at 390 px keeps its own height: WebKit's phone sticks the bar at its device's screen, not a taller one.
			const size = isMobile
				? { width: 390, height: page.viewportSize()!.height }
				: { width: 1280, height: 900 };
			await page.setViewportSize( size );
			if ( 'the file field in view' === start ) {
				await page
					.locator( '#cbuild-graphic input[type=file]' )
					.scrollIntoViewIfNeeded();
			}
			await upload( page );
			const deck = page.locator(
				'#cbuild-graphic .cbuild-graphic__deck'
			);
			// Where the shopper sees it: the screen, less the bar where it lies over the deck, and less the stage's foot
			// where the stage scrolls on its own. Before the fix the deck began under the screen's foot from the page's
			// top at both widths (941 px down a 900 px screen, 847 px down an 844 px one), and from the file field it was
			// above the screen.
			const measure = () =>
				deck.evaluate( ( frame ) => {
					const box = frame.getBoundingClientRect();
					const over = document
						.querySelector( '.cbuild-bar' )!
						.getBoundingClientRect();
					const across =
						over.left < box.right &&
						over.right > box.left &&
						over.top > box.top;
					const stage = frame.closest( '.cbuild__stage' )!;
					return {
						top: Math.round( box.top ),
						bottom: Math.round( box.bottom ),
						floor: Math.round(
							Math.min(
								innerHeight,
								across ? over.top : innerHeight,
								stage.getBoundingClientRect().bottom
							)
						),
						scrolled: stage.scrollTop,
					};
				} );
			// Brought into view the frame after the store draws it: one poll over the whole of it, as the deck's top
			// on the screen alone could pass before the scroll had ended (TJS-28).
			await expect
				.poll( async () => {
					const now = await measure();
					return (
						0 === now.scrolled &&
						now.top >= 0 &&
						now.bottom <= now.floor + 1
					);
				} )
				.toBe( true );
			const seen = await measure();
			const said = JSON.stringify( { size, seen } );
			expect(
				seen.scrolled,
				`the stage is not scrolled: ${ said }`
			).toBe( 0 );
			expect(
				seen.top,
				`the deck starts on the screen: ${ said }`
			).toBeGreaterThanOrEqual( 0 );
			expect(
				seen.bottom,
				`the deck ends above the bar and the screen's foot: ${ said }`
			).toBeLessThanOrEqual( seen.floor + 1 );
		} );
	}
} );
