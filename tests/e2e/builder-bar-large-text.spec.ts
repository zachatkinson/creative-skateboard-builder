import { fullBuild } from './support/builds';
import { linkTo } from './support/builder';
import { withLook } from './support/look';
import { test, expect, Page } from './support/test';

/**
 * Large text at 320 px on a theme that breaks words anywhere (#387, D-3840, D-3841). Kadence sets
 * `.entry-content { word-break: break-word }`, which the builder inherited: with the text at 200 %, Next read
 * "Ne / xt: / Ha / rd / wa / re", Add to cart "Ad / d to / car / t" and the review's Change "Ch / an / ge", and the bar
 * took 493 to 544 px of a 640 px screen in English and more than the screen in French, which left no room to pick a
 * part. Each step to the review is read: no word of the bar's buttons or the review's is broken inside its letters,
 * and the bar sticks over the page only while it takes at most a third of the screen.
 */

/** The steps, in the order a shopper goes through them. */
const STEPS = [
	'deck',
	'trucks',
	'wheels',
	'bearings',
	'hardware',
	'grip',
	'review',
] as const;

/** What one step was read as. */
interface Read {
	broken: string[];
	sticks: boolean;
	share: number;
}

/**
 * Read a step at twice the root's text size: each word of the bar's buttons and the review's own laid on more than
 * one line, and the bar's share of the screen and whether it sticks.
 *
 * @param page     The page.
 * @param scripted Whether the script runs.
 */
async function read( page: Page, scripted: boolean ): Promise< Read > {
	await page.evaluate( () => {
		// Kadence 1.6.0.2's rule, as the demo runs it; the lane's Kadence 1.6.0 has none.
		const rule = document.createElement( 'style' );
		rule.textContent = '.entry-content { word-break: break-word; }';
		document.head.append( rule );
		const root = document.documentElement;
		root.style.setProperty(
			'font-size',
			`${ parseFloat( getComputedStyle( root ).fontSize ) * 2 }px`,
			'important'
		);
	} );
	// The sizes the script keeps are written the frame after a change: two frames, and they are in. Without the
	// script the page answers no promise.
	if ( scripted ) {
		await page.evaluate(
			() =>
				new Promise( ( done ) =>
					requestAnimationFrame( () => requestAnimationFrame( done ) )
				)
		);
	}
	return page.evaluate( () => {
		const broken: string[] = [];
		const controls = document.querySelectorAll(
			'.cbuild-bar :is(a, button, summary), .cbuild-review :is(a, button, th, td, dt, dd)'
		);
		for ( const control of controls ) {
			if ( ! control.getClientRects().length ) {
				continue;
			}
			const walker = document.createTreeWalker(
				control,
				NodeFilter.SHOW_TEXT
			);
			for (
				let node = walker.nextNode();
				node;
				node = walker.nextNode()
			) {
				const text = node.textContent ?? '';
				for ( const word of text.matchAll( /\S+/g ) ) {
					const range = document.createRange();
					range.setStart( node, word.index );
					range.setEnd( node, word.index + word[ 0 ].length );
					// A word on one line has one line's box; a word broken inside its letters has a box a line.
					const tops = new Set(
						Array.from( range.getClientRects() )
							.filter( ( box ) => box.width > 0 )
							.map( ( box ) => Math.round( box.top ) )
					);
					if ( tops.size > 1 ) {
						broken.push( word[ 0 ] );
					}
				}
			}
		}
		const bar = document.querySelector( '.cbuild-bar' )!;
		return {
			broken,
			sticks: 'sticky' === getComputedStyle( bar ).position,
			share:
				Math.round(
					( bar.getBoundingClientRect().height / innerHeight ) * 100
				) / 100,
		};
	} );
}

test.describe( 'Large text on a theme that breaks words anywhere (#387)', () => {
	for ( const language of [ 'English', 'French' ] as const ) {
		test( `keeps words whole and the bar off most of the screen at 320 px with the text at 200 %, in ${ language }`, async ( {
			page,
			context,
			javaScriptEnabled,
		} ) => {
			await withLook( context, { theme: 'kadence' } );
			if ( 'French' === language ) {
				await page.setExtraHTTPHeaders( {
					'x-cbuild-e2e-locale': 'fr_CA',
					'x-cbuild-e2e-translated': '1',
				} );
			}
			await page.setViewportSize( { width: 320, height: 640 } );
			const seen: Record< string, Read > = {};
			for ( const step of STEPS ) {
				await page.goto( linkTo( { ...fullBuild(), step } ) );
				if ( javaScriptEnabled ) {
					await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
						'data-ready',
						''
					);
				}
				seen[ step ] = await read( page, javaScriptEnabled );
			}
			const wrong = Object.entries( seen ).flatMap( ( [ step, at ] ) => [
				...at.broken.map( ( word ) => `${ step }: "${ word }" broken` ),
				// The bar's height is the script's to read: without it the bar keeps the stylesheet's place.
				...( javaScriptEnabled && at.sticks && at.share > 1 / 3
					? [
							`${ step }: the bar sticks over ${ at.share } of the screen`,
						]
					: [] ),
			] );
			expect( wrong, JSON.stringify( seen ) ).toEqual( [] );
		} );
	}
} );
