/**
 * The builder under a theme: the full-width builder.
 */
import { BUILDER_KIT_PAGE } from './support/fixture';
import { now as pageNow } from './support/held';
import { withLook } from './support/look';
import {
	measuresShifts,
	shiftsOf,
	recordShifts,
	shiftTotal,
	twoFrames,
} from './support/shifts';
import { clockTaken, holdState, pastLimit } from './support/state';
import { test, expect, Page } from './support/test';
import { fixture, id, linkTo, isRoute } from './support/builder';

/**
 * The builder at full width, on the page that holds the kit's Builder block (M12's walkthrough), on each theme at a
 * phone's 390 by 844.
 */
test.describe( 'The full-width builder on a theme', () => {
	const PHONE = { width: 390, height: 844 };

	/**
	 * The page on a theme, at a phone's size unless another is given, on the trucks step with a deck and trucks picked.
	 *
	 * @param page          The page.
	 * @param context       The browser context.
	 * @param theme         The theme's slug.
	 * @param baseURL       The site.
	 * @param screen        The window's size.
	 * @param screen.width  Its width.
	 * @param screen.height Its height.
	 */
	async function opened(
		page: Page,
		context: import( '@playwright/test' ).BrowserContext,
		theme: string,
		baseURL: string | undefined,
		screen: { width: number; height: number } = PHONE
	): Promise< void > {
		await withLook( context, { theme } );
		await page.setViewportSize( screen );
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'trucks',
			} )
		);
		await page.evaluate( async () => {
			await document.fonts.ready;
		} );
	}

	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		// Kadence and Storefront: the bar stood 804 to 903 px on the 844 px screen. Sticky inside the panel, it could rise
		// no higher than the panel's top, which the page's title, the stage and the rail put near the screen's foot.
		test( `shows the whole bar in the first view on ${ theme }, a part picked`, async ( {
			page,
			context,
			baseURL,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled && 'storefront' === theme,
				"Storefront's overflow: hidden stops a sticky box without the script (D-163)."
			);
			await opened( page, context, theme, baseURL );
			const bar = page.locator( '.cbuild-bar' );
			await expect( bar ).toBeVisible();
			await expect
				.poll(
					() =>
						bar.evaluate( ( element ) => {
							const box = element.getBoundingClientRect();
							return box.top >= 0 &&
								box.bottom <= window.innerHeight + 0.5
								? 'whole'
								: `${ Math.round( box.top ) } to ${ Math.round(
										box.bottom
									) } on ${ window.innerHeight } px`;
						} ),
					{ message: 'the bar, whole on the screen' }
				)
				.toBe( 'whole' );
		} );
	}

	// The limit's line (D-364) was drawn at the builder's top: 110 px above the screen on a phone scrolled to the card
	// pressed, and at full width with no gutter, its rule at 0 px and its words at 11. It is drawn over the bar, in the
	// panel's column, and moves nothing as it comes.
	for ( const [ size, screen ] of [
		[ 'phone', PHONE ],
		[ 'desktop', { width: 1440, height: 900 } ],
	] as const ) {
		test( `says the limit in view at the card pressed, in the panel's column, on a ${ size } (D-364)`, async ( {
			page,
			context,
			javaScriptEnabled,
		} ) => {
			test.skip( ! javaScriptEnabled, "The limit is the store's." );
			await withLook( context, { theme: 'kadence' } );
			await page.setViewportSize( screen );
			await page.goto( linkTo( { _width: '8in' } ) );
			await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount(
				1
			);
			const deck = page.getByRole( 'radio', {
				name: 'Choose Builder test deck 8.0',
			} );
			// Where a shopper presses it: the card in the middle of the screen.
			await deck.evaluate( ( radio ) =>
				( radio.closest( 'li' ) ?? radio ).scrollIntoView( {
					block: 'center',
				} )
			);
			// The shifts with no recent input from here (support/shifts.ts, D-3434).
			await page.evaluate( recordShifts, [ '.cbuild' ] );
			const since = await pageNow( page );
			const release = await holdState( page );
			const asked = await clockTaken( page );
			await deck.check();
			const late =
				'The shop did not answer in time. Try again in a moment.';
			const line = page.locator( '.cbuild__limited' );
			await pastLimit( page, asked );
			await expect( line ).toHaveText( late );
			await expect( page.locator( '.cbuild__status' ) ).toHaveText(
				late
			);
			// The line measured once it stays where it is drawn from one frame to the next, as the bar's clearance moves
			// what it covers a frame after its size is heard (clearance.ts); what it moved is then read by shiftsOf(),
			// with the shifts not yet reported (T-8, D-3592).
			await expect
				.poll(
					async () => {
						const box = await line.boundingBox();
						await twoFrames( page );
						return (
							JSON.stringify( box ) ===
							JSON.stringify( await line.boundingBox() )
						);
					},
					{ message: 'the line stays where it is drawn' }
				)
				.toBe( true );
			const seen = await line.evaluate( ( element ) => {
				const box = element.getBoundingClientRect();
				const words = document
					.querySelector( '.cbuild__heading' )!
					.getBoundingClientRect();
				// A press passes through it, so it is found by the point only while it takes presses.
				( element as HTMLElement ).style.pointerEvents = 'auto';
				const at = document.elementFromPoint(
					box.left + box.width / 2,
					box.top + box.height / 2
				);
				( element as HTMLElement ).style.pointerEvents = '';
				return {
					top: Math.round( box.top ),
					bottom: Math.round( box.bottom ),
					left: Math.round( box.left ),
					right: Math.round( box.right ),
					from: Math.round( words.left ),
					to: Math.round( words.right ),
					screen: window.innerHeight,
					drawn: !! at && element.contains( at ),
				};
			} );
			const shift = shiftTotal( await shiftsOf( page, { since } ) );
			const measured = await measuresShifts( page );
			release();
			await page.unroute( isRoute );
			expect(
				seen.top >= 0 && seen.bottom <= seen.screen,
				`on the screen: ${ seen.top } to ${ seen.bottom } on ${ seen.screen } px`
			).toBe( true );
			expect( seen.drawn, 'drawn over what is under it' ).toBe( true );
			expect(
				seen.left >= seen.from - 1 && seen.right <= seen.to + 1,
				`in the panel's column, ${ seen.from } to ${ seen.to } px: ${ seen.left } to ${ seen.right } px`
			).toBe( true );
			// Only Chromium reports layout shifts; elsewhere the line is said to be left out, not passed on nothing
			// measured (TJS-7).
			if ( ! measured ) {
				test.info().annotations.push( {
					type: 'not measured',
					description:
						'Only Chromium reports layout shifts: "nothing moved as it came" is not read here.',
				} );
			}
			expect( measured ? shift : 0, 'nothing moved as it came' ).toBe(
				0
			);
		} );
	}

	// The auditor's third pass on M12: the line comes 10 s after the press, over the bar's top edge, where a deck the
	// shopper picked with Space just above the bar keeps focus. It covered the card, and nothing scrolled it clear: on a
	// phone the page's scroll padding grew, and on a desktop the panel, which scrolls inside itself, had none (D-383).
	for ( const [ size, screen, long ] of [
		[ 'phone', PHONE, false ],
		[ 'desktop', { width: 1440, height: 900 }, false ],
		// The shelf kit's 46 decks: the panel scrolls inside itself, under its own scroll padding.
		[ 'desktop, the panel scrolled', { width: 1440, height: 900 }, true ],
	] as const ) {
		test( `keeps the card in focus clear of the limit's line on a ${ size } (D-383)`, async ( {
			page,
			context,
			javaScriptEnabled,
		} ) => {
			test.skip( ! javaScriptEnabled, "The limit is the store's." );
			await withLook( context, { theme: 'kadence' } );
			await page.setViewportSize( screen );
			if ( long ) {
				const at = new URL( fixture().shelf.page );
				at.searchParams.set( 'cbuild[_width]', '8.25in' );
				await page.goto( at.toString() );
			} else {
				await page.goto( linkTo( { _width: '8in' } ) );
			}
			await expect( page.locator( '.cbuild[data-ready]' ) ).toHaveCount(
				1
			);
			// The step's last deck, placed with its foot 4 px above the bar, and focused there.
			const value = await page
				.locator(
					'.cbuild-step .cbuild-cards:not(.cbuild-cards--sold-out) .cbuild-card__control:not([disabled]):not(:checked)'
				)
				.last()
				.getAttribute( 'value' );
			const card = page.locator(
				`.cbuild-step .cbuild-card__control[value="${ value }"]`
			);
			const placed = await card.evaluate( ( input, panel ) => {
				const bar = document.querySelector( '.cbuild-bar' )!;
				// On a desktop the bar is under the panel: the page brought to it first, and with the long step to its
				// foot, so the page can scroll no further and only the panel can move the card.
				bar.scrollIntoView( { block: 'nearest' } );
				if ( panel ) {
					window.scrollTo( 0, document.documentElement.scrollHeight );
				}
				const body = input.closest< HTMLElement >( '.cbuild__body' );
				const by =
					input.getBoundingClientRect().bottom -
					( bar.getBoundingClientRect().top - 4 );
				if (
					body &&
					'auto' === window.getComputedStyle( body ).overflowY &&
					body.scrollHeight > body.clientHeight
				) {
					body.scrollTop += by;
				} else {
					window.scrollBy( 0, by );
				}
				( input as HTMLElement ).focus( { preventScroll: true } );
				return Math.round(
					bar.getBoundingClientRect().top -
						input.getBoundingClientRect().bottom
				);
			}, long );
			if ( long ) {
				expect(
					await page
						.locator( '.cbuild__body' )
						.evaluate( ( body ) => body.scrollTop ),
					'the panel scrolled inside itself'
				).toBeGreaterThan( 0 );
			}
			expect( placed, 'the card just above the bar' ).toBeGreaterThan(
				0
			);
			expect( placed, 'the card just above the bar' ).toBeLessThan( 12 );
			const release = await holdState( page );
			const asked = await clockTaken( page );
			await page.keyboard.press( 'Space' );
			await expect( card ).toBeChecked();
			const line = page.locator( '.cbuild__limited' );
			await pastLimit( page, asked );
			await expect( line ).not.toBeEmpty();
			await expect
				.poll(
					() =>
						page.evaluate( () => {
							const own =
								document.querySelector( '.cbuild__limited' )!;
							const focused = own.ownerDocument.activeElement!;
							const said = own.getBoundingClientRect();
							const box = focused.getBoundingClientRect();
							return said.height > 0 &&
								box.bottom <= said.top + 1 &&
								box.top >= 0 &&
								box.bottom <= window.innerHeight
								? 'clear'
								: `${ focused.className }: ${ Math.round(
										box.top
									) } to ${ Math.round(
										box.bottom
									) }, the line from ${ Math.round( said.top ) }`;
						} ),
					{ message: 'the card in focus, clear of the line' }
				)
				.toBe( 'clear' );
			await expect( card, 'focus kept' ).toBeFocused();
			release();
			await page.unroute( isRoute );
		} );
	}

	// At full width the builder spans what the theme gives a full-width block, the screen on Kadence and Twenty
	// Twenty-Five. Stacked, its words, picture and buttons keep the page's gutter: on a phone "Your board" and the
	// picture were 7 px from the edge on Kadence, and 10 px on Twenty Twenty-Five, beside a heading at 16 and 30. Beside
	// the stage, the frame's panes keep the builder's gap, and nothing is under 16 px from the edge (D-384).
	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		for ( const [ size, screen ] of [
			[ 'phone', PHONE ],
			[ 'desktop', { width: 1440, height: 900 } ],
		] as const ) {
			test( `keeps the page's gutter on ${ theme } on a ${ size }`, async ( {
				page,
				context,
				baseURL,
			} ) => {
				await opened( page, context, theme, baseURL, screen );
				await expect( page.locator( '.cbuild-bar' ) ).toBeVisible();
				const near = await page.evaluate( ( stacked ) => {
					// The page's gutter, as the stacked builder reads it: the theme's root padding, never under 16 px.
					const probe = document.createElement( 'div' );
					probe.style.paddingLeft = stacked
						? 'max(1rem, var(--wp--style--root--padding-left, 0px))'
						: '1rem';
					probe.style.paddingRight = stacked
						? 'max(1rem, var(--wp--style--root--padding-right, 0px))'
						: '1rem';
					document.body.append( probe );
					const gutter = {
						left: parseFloat(
							getComputedStyle( probe ).paddingLeft
						),
						right: parseFloat(
							getComputedStyle( probe ).paddingRight
						),
					};
					probe.remove();
					const width = document.documentElement.clientWidth;
					return [
						'.cbuild-picture__heading',
						'.cbuild-picture',
						'.cbuild__heading',
						'.cbuild-bar__total',
						'.cbuild-bar__next:not([hidden])',
					].flatMap( ( selector ) => {
						const box = document
							.querySelector( selector )!
							.getBoundingClientRect();
						return box.left < gutter.left - 0.5 ||
							width - box.right < gutter.right - 0.5
							? [
									`${ selector }: ${ Math.round(
										box.left
									) } to ${ Math.round(
										box.right
									) } px of ${ width }, the gutter ${
										gutter.left
									} and ${ gutter.right }`,
								]
							: [];
					} );
				}, 'phone' === size );
				expect(
					near,
					'nothing nearer the edge than the gutter'
				).toEqual( [] );
			} );
		}
	}

	// S10-11: a theme's root padding is physical, left and right in either direction, so right to left the builder's
	// start takes the right padding. A theme whose two differ kept them on the wrong sides in the rtl project.
	test( 'keeps a theme’s left and right padding on their own sides, in either direction', async ( {
		page,
	} ) => {
		await page.setViewportSize( PHONE );
		await page.goto( BUILDER_KIT_PAGE );
		await expect(
			page.locator( '.cbuild[class~="alignfull"]' )
		).toHaveCount( 1 );
		// Set where the builder reads them, over the theme's own on the page's body.
		await page.locator( '.cbuild' ).evaluate( ( builder: HTMLElement ) => {
			builder.style.setProperty(
				'--wp--style--root--padding-left',
				'20px'
			);
			builder.style.setProperty(
				'--wp--style--root--padding-right',
				'48px'
			);
		} );
		const sides = await page.evaluate( () =>
			[ '.cbuild__body', '.cbuild__stage', '.cbuild-bar' ].map(
				( selector ) => {
					const style = getComputedStyle(
						document.querySelector( selector )!
					);
					return `${ selector }: ${ style.paddingLeft } ${ style.paddingRight }`;
				}
			)
		);
		expect( sides ).toEqual( [
			'.cbuild__body: 20px 48px',
			'.cbuild__stage: 20px 48px',
			'.cbuild-bar: 20px 48px',
		] );
	} );
} );
