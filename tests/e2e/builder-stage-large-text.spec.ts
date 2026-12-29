/**
 * The stage at 320 by 640 with the text at 200 % (W3 of the M24 walkthrough, D-4108).
 */
import { fullBuild } from './support/builds';
import { test, expect } from './support/test';
import { linkTo } from './support/builder';
import { twoFrames } from './support/shifts';

/**
 * What the stage shows, measured in the page: the board's height in view, the words in it that its box cuts, and
 * whether it sticks, once the page is scrolled `scrolled` of the way from the stage's top to the page's end.
 *
 * @param scrolled How far down the page, as a share of what scrolls.
 */
function stageSeen( scrolled: number ) {
	const root = document.documentElement;
	const stage = document.querySelector( '.cbuild__stage' )!;
	// From where the stage's top meets the screen's, `scrolled` of the rest of the page further down.
	const top = stage.getBoundingClientRect().top + window.scrollY;
	window.scrollTo(
		0,
		top + scrolled * ( root.scrollHeight - root.clientHeight - top )
	);
	const box = stage.getBoundingClientRect();
	const shown = ( el: Element ) => {
		const r = el.getBoundingClientRect();
		return (
			r.width > 0 &&
			r.height > 0 &&
			'hidden' !== getComputedStyle( el ).visibility
		);
	};
	const board = [ ...stage.querySelectorAll( '.cbuild-board' ) ].find(
		shown
	);
	const b = board?.getBoundingClientRect();
	// The part of the board inside both the stage's box and the screen.
	const boardInView = b
		? Math.max(
				0,
				Math.min( b.bottom, box.bottom, root.clientHeight ) -
					Math.max( b.top, box.top, 0 )
			)
		: 0;
	const cut = [
		...stage.querySelectorAll(
			'.cbuild-picture__heading, .cbuild-picture__side, .cbuild-picture__sides button, .cbuild-picture__label'
		),
	]
		.filter( shown )
		.filter( ( el ) => {
			const r = el.getBoundingClientRect();
			return r.top < box.top - 0.5 || r.bottom > box.bottom + 0.5;
		} )
		.map( ( el ) => ( el.textContent ?? '' ).trim() );
	return {
		// Still at the screen's top once the page has scrolled on past it.
		stuck: 0 < scrolled && Math.abs( box.top ) < 1,
		stageHeight: Math.round( box.height ),
		boardHeight: Math.round( b?.height ?? 0 ),
		boardInView: Math.round( boardInView ),
		cut,
	};
}

// W3 of the M24 walkthrough: at 320 by 640 with the text at 200 %, the stage stuck at the top in its fixed 34svh box
// (218 px), its words filled it, the board was 24 px tall, and Underside and Top were cut in half at its foot once the
// page was scrolled (WCAG 1.4.4, 1.4.10). Wherever the page is, the stage's words are whole and the board shows.
test.describe( 'The stage at 320 by 640 with the text at 200 % (W3, D-4108)', () => {
	for ( const [ step, french ] of [
		[ 'review', false ],
		[ 'wheels', false ],
		[ 'review', true ],
	] as const ) {
		test( `keeps its words whole and the board in view on the ${ step } step${
			french ? ', in French' : ''
		}`, async ( { page, javaScriptEnabled } ) => {
			test.skip(
				! javaScriptEnabled,
				'The text is doubled by a script; the styles are the same without one.'
			);
			if ( french ) {
				await page.setExtraHTTPHeaders( {
					'x-cbuild-e2e-locale': 'fr_CA',
					'x-cbuild-e2e-translated': '1',
				} );
			}
			await page.setViewportSize( { width: 320, height: 640 } );
			await page.goto( linkTo( { ...fullBuild(), step } ) );
			await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount(
				1
			);
			await page.evaluate( () => document.fonts.ready );
			await page.addStyleTag( {
				content: `html { font-size: ${
					2 *
					parseFloat(
						await page.evaluate(
							() =>
								getComputedStyle( document.documentElement )
									.fontSize
						)
					)
				}px !important; }`,
			} );
			// The sizes the script keeps are written the frame after a change: two frames, and they are in.
			await twoFrames( page );
			for ( const scrolled of [ 0, 0.5 ] ) {
				const seen = await page.evaluate( stageSeen, scrolled );
				expect(
					seen.cut,
					`the stage's words cut by its box, scrolled ${ scrolled }`
				).toEqual( [] );
				// Where the stage is on the screen, the board is drawn whole in it: as tall as the screen's width lets it be,
				// not squeezed (it was 24 px), and not cut by the stage's box.
				if ( seen.stuck || 0 === scrolled ) {
					expect(
						seen.boardHeight,
						`the board's height, scrolled ${ scrolled }`
					).toBeGreaterThanOrEqual( 48 );
					expect(
						seen.boardInView,
						`the board in view, scrolled ${ scrolled }`
					).toBe( seen.boardHeight );
				}
			}
		} );
	}
} );

// At the text as set the stage still sticks, upright and held sideways, where the strip keeps the words beside the
// board (D-369): only text too large for the strip lets it go (D-4108).
test( 'still sticks at the text as set, upright and held sideways (D-4108)', async ( {
	page,
	javaScriptEnabled,
} ) => {
	for ( const size of [
		{ width: 320, height: 640 },
		{ width: 844, height: 390 },
	] ) {
		await page.setViewportSize( size );
		await page.goto( linkTo( { ...fullBuild(), step: 'review' } ) );
		// Measured as the test above measures, once the script has written its sizes and the fonts are in, not straight
		// after the page opens (TJS-11). Without the script nothing writes a size, and a page that runs none runs no
		// animation frame, so two frames are waited for only where it runs.
		await page.evaluate( () => document.fonts.ready );
		if ( false !== javaScriptEnabled ) {
			await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount(
				1
			);
			await twoFrames( page );
		}
		const seen = await page.evaluate( stageSeen, 0.5 );
		expect(
			seen.stuck,
			`stuck at ${ size.width } by ${ size.height }`
		).toBe( true );
		expect(
			seen.cut,
			`cut at ${ size.width } by ${ size.height }`
		).toEqual( [] );
	}
} );
