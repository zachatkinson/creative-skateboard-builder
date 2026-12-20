/**
 * The board on the builder's stage: the board turned over, at each width and under each theme.
 */
import { withLook } from './support/look';
import { stateAnswered } from './support/state';
import { test, expect, type Locator, WAIT_POLLING } from './support/test';
import { fixture, id, linkTo, heading } from './support/builder';
import { picture, top, topSide, under } from './support/builder-board';

test.describe( 'The board turned over', () => {
	// Cowork's review of 1.0.0, F17 (#102): on a phone the board lay across the stage's whole width, and the button
	// that turns it sat over its tail. The mockup has the button at the stage's foot, under the board. Found by its
	// class, so the French and right-to-left projects, whose words differ, measure it too.
	for ( const [ width, height, at ] of [
		[ 390, 844, 'wheels' ],
		[ 820, 1180, 'wheels' ],
		[ 1280, 900, 'wheels' ],
		// The whole board, as the review's baselines showed the button over its tail.
		[ 390, 844, 'review' ],
		[ 820, 1180, 'review' ],
		[ 1280, 900, 'review' ],
	] as const ) {
		test( `keeps the button that turns the board clear of either side of it at ${ width } by ${ height }, on the ${ at }`, async ( {
			page,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				"The button is the script's: without it there is nothing over the board."
			);
			await page.setViewportSize( { width, height } );
			if ( 'review' === at ) {
				await page.goto( fixture().page );
				// With the script a ready build opens in place, with no page load.
				await page
					.locator( '.cbuild-presets' )
					.getByRole( 'button', { name: 'Start from Street' } )
					.click();
				await expect( heading( page ) ).toHaveText(
					/: Check your build$/
				);
			} else {
				await page.goto(
					linkTo( {
						deck: id( 'builder-test-deck-8-0' ),
						trucks: id( 'builder-test-trucks-139' ),
						step: 'wheels',
					} )
				);
			}
			const turn = picture( page ).locator( '.cbuild-picture__sides' );
			await expect( turn ).toBeVisible();
			/**
			 * The drawn layers of the side shown that the button's box crosses, each with the overlap.
			 *
			 * @param shown The side's board.
			 */
			const covered = ( shown: Locator ) =>
				shown.evaluate( ( board ) => {
					const button = document
						.querySelector(
							'#cbuild-picture .cbuild-picture__sides'
						)
						?.getBoundingClientRect();
					if ( ! button ) {
						return [ 'no button' ];
					}
					return [
						...board.querySelectorAll< HTMLElement >(
							'.cbuild-board__layer'
						),
					]
						.map( ( layer ) => {
							// A turned board's layers measure as the boxes they fill on the screen.
							const box = layer.getBoundingClientRect();
							const across =
								Math.min( box.right, button.right ) -
								Math.max( box.left, button.left );
							const down =
								Math.min( box.bottom, button.bottom ) -
								Math.max( box.top, button.top );
							return box.width > 0 && across > 0.5 && down > 0.5
								? `${ layer.className } by ${ Math.round(
										across
									) } by ${ Math.round( down ) }`
								: '';
						} )
						.filter( Boolean );
				} );
			await expect( under( page ) ).toBeVisible();
			await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
				'aria-busy',
				'false'
			);
			await expect
				.poll( () => covered( under( page ) ), 'the underside' )
				.toEqual( [] );
			const box = ( await turn.boundingBox() )!;
			// Where it is on the stage, not the screen or the page: the click may scroll the page, and on a phone the
			// stage is sticky.
			const onPage = () =>
				turn.evaluate(
					( button ) =>
						button.getBoundingClientRect().top -
						( document
							.querySelector( '#cbuild-picture' )
							?.getBoundingClientRect().top ?? 0 )
				);
			const before = await onPage();
			// Below the board's whole box, not only clear of what is drawn: a longer deck than the fixture's fills it.
			const board = ( await under( page ).boundingBox() )!;
			expect(
				box.y,
				'the button sits under the board'
			).toBeGreaterThanOrEqual( board.y + board.height - 1 );
			expect( box.height ).toBeGreaterThanOrEqual( 44 );
			expect( box.width ).toBeGreaterThanOrEqual( 44 );

			await topSide( page ).click();
			await expect( topSide( page ) ).toHaveAttribute(
				'aria-pressed',
				'true'
			);
			await expect( top( page ) ).toBeVisible();
			// Measured once the turn's motion has settled, where the top rests.
			await page.waitForFunction(
				() =>
					document
						.querySelector( '#cbuild-picture' )
						?.getAnimations( { subtree: true } )
						.every( ( one ) => 'running' !== one.playState ) ??
					true,
				undefined,
				{ polling: WAIT_POLLING }
			);
			await expect
				.poll( () => covered( top( page ) ), 'the top' )
				.toEqual( [] );
			const turned = ( await turn.boundingBox() )!;
			expect( turned.height ).toBeGreaterThanOrEqual( 44 );
			expect(
				Math.abs( ( await onPage() ) - before ),
				'the button stays put on the stage as the board turns'
			).toBeLessThan( 1 );
		} );
	}

	// A phone held sideways: the stage is about 133 px high, too short for the heading, the side line, the board and
	// the button stacked. The button goes up beside the heading, so the board keeps a row of its own, drawn, and
	// clear of the button (M11's walkthrough fix had left it no height at all).
	for ( const theme of [ 'twentytwentyfive', 'kadence', 'storefront' ] ) {
		test( `draws the board clear of the button on a phone held sideways on ${ theme }`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				"The button is the script's: without it there is nothing to turn."
			);
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 844, height: 390 } );
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					step: 'trucks',
				} )
			);
			const turn = picture( page ).locator( '.cbuild-picture__sides' );
			await expect( turn ).toBeVisible();
			await expect
				.poll( () =>
					picture( page ).evaluate( ( figure ) => {
						if (
							figure
								.getAnimations( { subtree: true } )
								.some( ( one ) => 'running' === one.playState )
						) {
							return 'moving';
						}
						const board = figure
							.querySelector(
								'.cbuild-board:not(.cbuild-board--top) .cbuild-board__image'
							)
							?.getBoundingClientRect();
						const button = figure
							.querySelector( '.cbuild-picture__sides' )
							?.getBoundingClientRect();
						if ( ! board || ! button ) {
							return 'missing';
						}
						if ( board.width < 80 || board.height < 20 ) {
							return `the board is ${ Math.round( board.width ) } by ${ Math.round( board.height ) }`;
						}
						const apart =
							board.right <= button.left ||
							button.right <= board.left ||
							board.bottom <= button.top ||
							button.bottom <= board.top;
						return apart ? 'drawn, clear' : 'under the button';
					} )
				)
				.toBe( 'drawn, clear' );
		} );
	}

	// Cowork's 1.1.0 review, F21 (#119): held sideways (750 by 342 on Kadence) the stage was a strip 116 px high, the
	// board 47 by 13 px, and the heading's box 1 px high, so the side line was drawn over it. The board is to be no
	// smaller than on a 320 px phone held upright, 261 by 69 px, and no two of the stage's words may overlap.
	for ( const theme of [ 'twentytwentyfive', 'kadence', 'storefront' ] ) {
		for ( const [ width, height ] of [
			[ 750, 342 ],
			[ 844, 390 ],
		] as const ) {
			test( `draws the board at least 261 by 69 with no words over each other, held sideways at ${ width } by ${ height } on ${ theme }`, async ( {
				page,
				context,
				javaScriptEnabled,
			} ) => {
				await withLook( context, { theme } );
				await page.setViewportSize( { width, height } );
				await page.goto(
					linkTo( {
						deck: id( 'builder-test-deck-8-0' ),
						step: 'trucks',
					} )
				);
				await expect( under( page ) ).toBeVisible();
				/**
				 * What is wrong with the stage as it rests: the board shown smaller than 261 by 69, any of its words
				 * drawn over another or over the board, or any of them past the stage's edge, where it is cut off.
				 *
				 * @param side The board shown, the underside or the top.
				 */
				const wrong = ( side: string ) =>
					picture( page ).evaluate( ( figure, shownSide ) => {
						if (
							figure
								.getAnimations( { subtree: true } )
								.some( ( one ) => 'running' === one.playState )
						) {
							return 'moving';
						}
						const box = figure
							.querySelector( shownSide )
							?.getBoundingClientRect();
						if ( ! box ) {
							return 'no board';
						}
						const long = Math.max( box.width, box.height );
						const short = Math.min( box.width, box.height );
						const said: string[] = [];
						if ( long < 261 - 0.5 || short < 69 - 0.5 ) {
							said.push(
								`the board is ${ Math.round( box.width ) } by ${ Math.round( box.height ) }`
							);
						}
						// The stage's words as they are drawn: the heading's, the side line's and the button's
						// lines, from the text itself, so a heading whose box is 1 px high still shows its words
						// where they are. Each line is as high as its line-height, about its middle: a font's
						// ascent and descent reach past it (Twenty Twenty-Five's heading by 3 px) with no glyph
						// there.
						const words: { name: string; box: DOMRect }[] = [];
						for ( const [ name, selector ] of [
							[ 'the heading', '.cbuild-picture__heading' ],
							[ 'the side line', '.cbuild-picture__side' ],
							[ 'the button', '.cbuild-picture__sides' ],
						] as const ) {
							const shown = figure.querySelector( selector );
							if (
								! shown ||
								0 === shown.getClientRects().length ||
								'hidden' ===
									getComputedStyle( shown ).visibility
							) {
								continue;
							}
							const range = document.createRange();
							range.selectNodeContents( shown );
							const high = parseFloat(
								getComputedStyle( shown ).lineHeight
							);
							for ( const line of range.getClientRects() ) {
								if ( line.width > 0 && line.height > 0 ) {
									const lined =
										high > 0 && high < line.height
											? high
											: line.height;
									words.push( {
										name,
										box: new DOMRect(
											line.left,
											line.top +
												( line.height - lined ) / 2,
											line.width,
											lined
										),
									} );
								}
							}
						}
						words.push( { name: 'the board', box } );
						// The stage cuts off what runs past its edges: each word, the button's whole box and the
						// board inside it.
						const stage = figure
							.closest( '.cbuild__stage' )
							?.getBoundingClientRect();
						const button = figure
							.querySelector( '.cbuild-picture__sides' )
							?.getBoundingClientRect();
						for ( const one of [
							...words,
							...( button && button.height > 0
								? [ { name: 'the button', box: button } ]
								: [] ),
						] ) {
							if (
								stage &&
								( one.box.top < stage.top - 0.5 ||
									one.box.bottom > stage.bottom + 0.5 ||
									one.box.left < stage.left - 0.5 ||
									one.box.right > stage.right + 0.5 )
							) {
								said.push( `${ one.name } past the stage` );
							}
						}
						const meet = ( a: DOMRect, b: DOMRect ) =>
							Math.min( a.right, b.right ) -
								Math.max( a.left, b.left ) >
								0.5 &&
							Math.min( a.bottom, b.bottom ) -
								Math.max( a.top, b.top ) >
								0.5;
						words.forEach( ( one, at ) => {
							for ( const other of words.slice( at + 1 ) ) {
								if (
									one.name !== other.name &&
									meet( one.box, other.box )
								) {
									said.push(
										`${ one.name } over ${ other.name }`
									);
								}
							}
						} );
						return said.length
							? [ ...new Set( said ) ].join( '; ' )
							: 'whole, clear';
					}, side );
				await expect
					.poll( () =>
						wrong( '.cbuild-board:not(.cbuild-board--top)' )
					)
					.toBe( 'whole, clear' );
				// Turned over, the button says "Show the underside", the longer name.
				const turn = picture( page ).locator(
					'.cbuild-picture__sides'
				);
				// With no script the picture has no turn button, and both sides are drawn (ALL-K-7, D-3008). With one
				// it is seen at every size: where the test returned without it, a stylesheet that hid it skipped the
				// top side's check and passed.
				if ( ! javaScriptEnabled ) {
					await expect( turn ).toBeHidden();
					return;
				}
				await expect( turn ).toBeVisible();
				await topSide( page ).click();
				await expect( topSide( page ) ).toHaveAttribute(
					'aria-pressed',
					'true'
				);
				await expect
					.poll( () => wrong( '.cbuild-board--top' ) )
					.toBe( 'whole, clear' );
			} );
		}
	}

	// Milestone 11's walkthrough: on Kadence at 390 px the button lay about 5 px over the board's lower edge, where the
	// theme's taller heading left the board's row shorter. Each side's whole box, on the themes with a heading of their
	// own, held and stacked.
	for ( const theme of [ 'kadence', 'storefront' ] ) {
		for ( const [ width, height ] of [
			[ 390, 844 ],
			[ 820, 1180 ],
		] as const ) {
			test( `keeps the button under either side of the board on ${ theme } at ${ width } by ${ height }`, async ( {
				page,
				context,
			}, info ) => {
				test.skip(
					info.project.name === 'no-js',
					"The button is the script's: without it there is nothing to turn."
				);
				await withLook( context, { theme } );
				await page.setViewportSize( { width, height } );
				await page.goto( fixture().page );
				await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
					'data-ready',
					''
				);
				// The preset's answer waited for as long as it takes, then the review it draws (#227).
				await stateAnswered( page, () =>
					page
						.locator( '.cbuild-presets' )
						.getByRole( 'button', { name: 'Start from Street' } )
						.click()
				);
				await expect( heading( page ) ).toHaveText(
					/: Check your build$/
				);
				await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
					'aria-busy',
					'false'
				);
				const turn = picture( page ).locator(
					'.cbuild-picture__sides'
				);
				await expect( turn ).toBeVisible();
				/**
				 * How far the side's board reaches past the button's top, measured together once its motion has settled.
				 *
				 * @param shown The side's board.
				 */
				const over = ( shown: Locator ) =>
					shown.evaluate( ( board ) => {
						const button = document
							.querySelector(
								'#cbuild-picture .cbuild-picture__sides'
							)
							?.getBoundingClientRect();
						const still =
							document
								.querySelector( '#cbuild-picture' )
								?.getAnimations( { subtree: true } )
								.every(
									( one ) => 'running' !== one.playState
								) ?? true;
						if ( ! button || ! still ) {
							return 'not yet';
						}
						const by =
							board.getBoundingClientRect().bottom - button.top;
						return by > 0.5
							? `over it by ${ by.toFixed( 1 ) }`
							: 'clear';
					} );
				await expect
					.poll( () => over( under( page ) ), 'the underside' )
					.toBe( 'clear' );

				await topSide( page ).click();
				await expect( topSide( page ) ).toHaveAttribute(
					'aria-pressed',
					'true'
				);
				await expect( top( page ) ).toBeVisible();
				await expect
					.poll( () => over( top( page ) ), 'the top' )
					.toBe( 'clear' );
			} );
		}
	}
} );
