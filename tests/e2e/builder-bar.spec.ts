import { axe } from './support/axe';
import { STREET } from './support/builds';
import { BUILDER_KIT_PAGE } from './support/fixture';
import { withLook } from './support/look';
import { STATE } from './support/state';
import { test, expect, Page, SITE } from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	pickDeck,
	settled,
} from './support/builder';

/**
 * The bar: the phone bar, the bar on a phone at each step, and the bar's and the stage's sizes the page and the
 * graphic editor read. Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

const PHONE = { width: 390, height: 700 };

/**
 * At a phone's width, the first card pressed on a builder whose state route's answers are held until `release()` is
 * called: the request has left when it returns.
 *
 * @param page The page.
 * @return What lets the answers through.
 */
async function pickHeld( page: Page ): Promise< () => void > {
	await page.setViewportSize( PHONE );
	let release = (): void => {};
	const held = new Promise< void >( ( done ) => ( release = done ) );
	await page.route( STATE, async ( route ) => {
		await held;
		// A request the store has given up on, as the one asked ahead for Next once a pick is made, is gone.
		await route.continue().catch( () => undefined );
	} );
	await page.goto( linkTo( { _width: '8in' } ) );
	// Listened for first: a press asks at once (D-308), so the request leaves with the click.
	const asked = page.waitForRequest( STATE );
	await page.locator( '.cbuild-card' ).first().click();
	await asked;
	return release;
}

test.describe( 'The phone bar', () => {
	// The prototype's footer: the same bar holds the total on a phone and under the panel on a desktop, and the
	// summary's sidebar is gone (D-271).
	test( 'holds the total on a phone and on a desktop, with no summary beside it', async ( {
		page,
	} ) => {
		await page.setViewportSize( PHONE );
		await page.goto( fixture().page );
		const bar = page.locator( '.cbuild-bar' );
		await expect( bar ).toBeVisible();
		await expect( page.locator( '.cbuild-summary' ) ).toHaveCount( 0 );
		// Cowork's review, minor 18: the disclosure says what it does, open and shut.
		const summary = bar.locator( 'summary' );
		await expect( summary ).toHaveText( /Show the parts$/, {
			useInnerText: true,
		} );
		await summary.click();
		await expect( summary ).toHaveText( /Hide the parts$/, {
			useInnerText: true,
		} );
		await summary.click();
		await page.setViewportSize( { width: 1280, height: 800 } );
		await expect( bar ).toBeVisible();
		await expect( bar.locator( '.cbuild-bar__amount' ) ).toBeVisible();
		// Zach's call on the comparison with the prototype: the sum is labelled "Total" above it, as the prototype's is.
		// A screen reader hears the total once, in its own words, so the label is not read.
		const label = bar.locator( '.cbuild-bar__label' );
		await expect( label ).toHaveText( 'Total' );
		await expect( label ).toHaveAttribute( 'aria-hidden', 'true' );
		const above = await label.boundingBox();
		const amount = await bar.locator( '.cbuild-bar__amount' ).boundingBox();
		expect(
			above && amount && above.y + above.height <= amount.y + 1,
			'the label above the sum'
		).toBe( true );
	} );

	// Claude in Cowork's recheck, N6: at 412 pixels under Kadence, "Show the parts" broke over two lines beside the
	// total, and the theme's marker for a disclosure showed beside it. Under the total, whole, it also leaves the bar
	// as high whatever the total is, so Next stays where it was as a pick widens it.
	for ( const theme of [ 'storefront', 'kadence', 'twentytwentyfive' ] ) {
		test( `says "Show the parts" whole under the total on ${ theme }, with no marker, and keeps its height`, async ( {
			page,
			context,
			javaScriptEnabled,
		} ) => {
			await withLook( context, { theme } );
			await page.setViewportSize( { width: 412, height: 900 } );
			await page.goto( fixture().page );
			const bar = page.locator( '.cbuild-bar' );
			const total = bar.locator( 'summary' );
			await expect( total ).toBeVisible();
			const read = () =>
				total.evaluate( ( summary ) => {
					const more = summary.querySelector(
						'.cbuild-bar__more--show'
					)!;
					// The amount's own text, inside the shown part, which holds the estimate's line under it (D-230).
					const sum = summary.querySelector(
						'.cbuild-bar__amount > :first-child'
					)!;
					const estimate = summary.querySelector< HTMLElement >(
						'.cbuild-bar__estimate'
					)!;
					return {
						shown: sum.getClientRects().length,
						estimate: estimate.getBoundingClientRect().height,
						said:
							! estimate.hidden &&
							'visible' ===
								getComputedStyle( estimate ).visibility,
						display: getComputedStyle( summary ).display,
						lines: more.getClientRects().length,
						under:
							more.getBoundingClientRect().top >=
							sum.getBoundingClientRect().bottom - 1,
						height: Math.round(
							summary
								.closest( '.cbuild-bar' )!
								.getBoundingClientRect().height
						),
					};
				} );
			const before = await read();
			expect( before.display, 'no list item, so no marker' ).not.toBe(
				'list-item'
			);
			expect( before.lines, '"Show the parts" on one line' ).toBe( 1 );
			expect( before.under, 'under the total' ).toBe( true );
			// Without JavaScript a pick changes the total with the next page, which draws the bar afresh.
			if ( ! javaScriptEnabled ) {
				return;
			}
			// The auditor's M12 minor 7: axe on the bar of a blank build and of a started one (D-374).
			await axe(
				page,
				`the bar of a blank build on ${ theme }`,
				'.cbuild-bar'
			);
			await pickDeck( page, '8.0' );
			await settled( page );
			await expect( total ).not.toContainText( '$15.00' );
			const after = await read();
			// Beside the board's picture "Total:" broke the line on CI's fonts, and the bar grew under the thumb
			// (D-207): the amount alone is shown.
			expect( after.shown, 'the amount on one line' ).toBe( 1 );
			// The deck brings the estimate, a line of its own under the amount (F2, D-230). A blank build can have none,
			// so it keeps no line for one, which would take a row of decks from the first view (F24; D-374). The deck's
			// press keeps the line, so the estimate an answer brings late moves nothing (F20, #118; D-356): the bar grows
			// by that line alone, and a wider total never grows it.
			expect( before.said, 'no estimate on a blank build' ).toBe( false );
			expect( before.estimate, 'and no line kept for one' ).toBe( 0 );
			expect( after.said, 'the estimate, once a deck is picked' ).toBe(
				true
			);
			expect(
				Math.abs( after.height - before.height - after.estimate ),
				"the bar grows by the estimate's line alone"
			).toBeLessThanOrEqual( 1 );
			await axe(
				page,
				`the bar of a started build on ${ theme }`,
				'.cbuild-bar'
			);
			await total.evaluate( ( summary ) => {
				(
					summary.querySelector(
						'.cbuild-bar__estimate'
					) as HTMLElement
				 ).style.display = 'none';
			} );
			// With its line taken out as well, the bar is the blank build's: a wider total adds nothing.
			expect(
				Math.abs( ( await read() ).height - before.height ),
				'as high with a wider total, the estimate aside'
			).toBeLessThanOrEqual( 1 );
		} );

		test( `keeps its words readable on ${ theme }'s dark colours, and its open parts list too`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				"axe runs as a script in the page; the bar's colours are its stylesheet's, the same with JavaScript."
			);
			// The e2e theme mu-plugin answers these for this request alone (D-162).
			await withLook( context, { theme, scheme: 'dark' } );
			await page.setViewportSize( PHONE );
			await page.goto( fixture().page );
			const bar = page.locator( '.cbuild-bar' );
			await expect( bar ).toBeVisible();
			await axe(
				page,
				`the phone bar on ${ theme }, dark`,
				'.cbuild-bar'
			);
			await bar.locator( 'summary' ).click();
			await axe(
				page,
				`the phone bar's parts list on ${ theme }, dark`,
				'.cbuild-bar'
			);
		} );
	}

	for ( const theme of [ 'storefront', 'kadence', 'twentytwentyfive' ] ) {
		test( `stays at the foot of the screen on ${ theme }, with nothing of the theme's over it`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js' && theme === 'storefront',
				"Storefront's hidden overflow is undone by the builder's script; without it the bar stays at the builder's end (D-163)."
			);
			await withLook( context, { theme } );
			await page.setViewportSize( PHONE );
			await page.goto( fixture().page );
			await expect( page.locator( '.cbuild-bar' ) ).toBeVisible();
			// Halfway down the builder, with the builder above and below the screen.
			await page.locator( '.cbuild' ).evaluate( ( root ) => {
				const box = root.getBoundingClientRect();
				window.scrollTo(
					0,
					window.scrollY + box.top + box.height / 2 - innerHeight / 2
				);
			} );
			await expect
				.poll( () =>
					page.locator( '.cbuild-bar' ).evaluate( ( bar ) => {
						const box = bar.getBoundingClientRect();
						const onScreen =
							box.top >= 0 && box.bottom <= innerHeight + 1;
						const points = [ 0.25, 0.5, 0.75 ].flatMap( ( x ) =>
							[ 0.2, 0.8 ].map( ( y ) =>
								document.elementFromPoint(
									box.left + box.width * x,
									box.top + box.height * y
								)
							)
						);
						return {
							onScreen,
							covered: points.filter(
								( node ) => ! node || ! bar.contains( node )
							).length,
						};
					} )
				)
				.toEqual( { onScreen: true, covered: 0 } );
		} );
	}

	// The auditor's M10 review, 1 (WCAG 2.4.11): on a phone the stage sticks at the top of the screen, and a control
	// that takes focus going back up the step, or the heading Next moves focus to, is never behind it.
	// At a phone's width and a tablet's, where the stage sticks on top too (the spec reviewer's M10 S7).
	for ( const [ width, height ] of [
		[ 390, 700 ],
		[ 820, 1180 ],
	] as const ) {
		test( `keeps the control in focus clear of the stage on top at ${ width } by ${ height }, going back up the step and after Next`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			await page.setViewportSize( { width, height } );
			await page.goto( linkTo( { _width: '8in' } ) );
			await expect(
				page.locator( '.cbuild-card' ).first()
			).toBeVisible();
			const seen = () =>
				page.evaluate( () => {
					const focused = document.body.ownerDocument.activeElement;
					if ( ! ( focused instanceof HTMLElement ) ) {
						return 'nothing in focus';
					}
					const box = focused.getBoundingClientRect();
					const at = document.elementFromPoint(
						box.left + Math.min( box.width / 2, 20 ),
						box.top + Math.min( box.height / 2, 10 )
					);
					if ( at?.closest( '.cbuild__stage' ) ) {
						return 'behind the stage';
					}
					if (
						at?.closest( '.cbuild-bar' ) &&
						! focused.closest( '.cbuild-bar' )
					) {
						return 'under the bar';
					}
					return 'clear';
				} );
			await page.evaluate( () =>
				window.scrollTo( 0, document.documentElement.scrollHeight )
			);
			await page
				.locator( '.cbuild-cards input[type="radio"]' )
				.last()
				.focus();
			for ( let back = 0; back < 6; back++ ) {
				await page.keyboard.press( 'Shift+Tab' );
				expect( await seen(), `after ${ back + 1 } Shift+Tab` ).toBe(
					'clear'
				);
			}
			if ( ! javaScriptEnabled ) {
				return;
			}
			await page.locator( '.cbuild-card' ).first().click();
			await settled( page );
			await page.evaluate( () =>
				window.scrollTo( 0, document.documentElement.scrollHeight )
			);
			await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
			await expect( heading( page ) ).toBeFocused();
			expect( await seen(), "the next step's heading" ).toBe( 'clear' );
		} );
	}

	// COH-D-8 (the 1.9.0 release audit; D-2355): without the script, a theme's taller stage, set on the builder as
	// HOOKS.md says, keeps focus clear of it too. The page's root can't read what is set on the builder, so each control
	// keeps its own margin from the stage (WCAG 2.4.11).
	test( "keeps the control in focus clear of a theme's taller stage without the script", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			false !== javaScriptEnabled,
			'With the script the stage is measured where it is drawn.'
		);
		await page.setViewportSize( { width: 390, height: 700 } );
		// A deck picked, so the stage holds a picture and sticks on top (a bare stage scrolls with the page).
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				step: 'trucks',
				_width: '8in',
			} )
		);
		// Added by hand: addStyleTag waits for a load event that a page without JavaScript never sends.
		await page.evaluate( () => {
			const style = document.createElement( 'style' );
			style.textContent = '.cbuild { --cbuild-stage-height: 55svh; }';
			document.head.append( style );
		} );
		await expect( page.locator( '.cbuild-card' ).first() ).toBeVisible();
		await expect( page.locator( '.cbuild__stage' ) ).toHaveCSS(
			'position',
			'sticky'
		);
		await page.evaluate( () =>
			window.scrollTo( 0, document.documentElement.scrollHeight )
		);
		await page
			.locator( '.cbuild-cards input[type="radio"]' )
			.last()
			.focus();
		for ( let back = 0; back < 6; back++ ) {
			await page.keyboard.press( 'Shift+Tab' );
			const behind = await page.evaluate( () => {
				const focused = document.body.ownerDocument.activeElement;
				if ( ! ( focused instanceof HTMLElement ) ) {
					return 'nothing in focus';
				}
				if ( focused.closest( '.cbuild__stage' ) ) {
					return 'clear';
				}
				const box = focused.getBoundingClientRect();
				const at = document.elementFromPoint(
					box.left + Math.min( box.width / 2, 20 ),
					box.top + Math.min( box.height / 2, 10 )
				);
				return at?.closest( '.cbuild__stage' )
					? 'behind the stage'
					: 'clear';
			} );
			expect( behind, `after ${ back + 1 } Shift+Tab` ).toBe( 'clear' );
		}
	} );

	test( 'opens the parts list above itself, and its button moves the build on', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.setViewportSize( PHONE );
		await page.goto( linkTo( { _width: '8in' } ) );
		const bar = page.locator( '.cbuild-bar' );
		await page.locator( '.cbuild-card' ).first().click();
		// The shopper opens the list on the page the pick's answer drew, as `settled()` says: a tap pressed as the
		// answer scrolled the page under the bar was lost in WebKit (CI run 43554697648). The two tests after this
		// one hold the list open across the answer.
		if ( javaScriptEnabled ) {
			await settled( page );
		}
		await bar.locator( 'summary' ).click();
		const lines = bar.locator( '.cbuild-bar__lines' );
		await expect( lines ).toBeVisible();
		const [ list, own ] = await Promise.all( [
			lines.boundingBox(),
			bar.boundingBox(),
		] );
		// Compared in sixtieths of a pixel, the unit Firefox lays out in: with the estimate the bar's top falls on a
		// fraction, and Firefox gave the sum 599.8333740 against 599.8333129 for one and the same line (CI run
		// 44264444652, D-234).
		const sixtieths = ( px: number ) => Math.round( px * 60 );
		expect( sixtieths( list!.y + list!.height ) ).toBeLessThanOrEqual(
			sixtieths( own!.y + 1 )
		);
		// With JavaScript the store moves the step without a page load, and without it the form is sent.
		await bar.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
	} );

	test( 'keeps the parts list open when a pick is answered after it opens', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'Without JavaScript a pick is answered by a page load.'
		);
		const release = await pickHeld( page );
		const bar = page.locator( '.cbuild-bar' );
		await bar.locator( 'summary' ).click();
		const lines = bar.locator( '.cbuild-bar__lines' );
		await expect( lines ).toBeVisible();
		const reply = page.waitForResponse( STATE );
		release();
		await reply;
		await settled( page );
		await expect( lines ).toBeVisible();
	} );

	test( 'opens the parts list on a press held while a pick is answered', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		test.skip(
			! javaScriptEnabled,
			'Without JavaScript a pick is answered by a page load.'
		);
		const release = await pickHeld( page );
		const total = await page.locator( '.cbuild-bar summary' ).boundingBox();
		await page.mouse.move(
			( total?.x ?? 0 ) + ( total?.width ?? 0 ) / 2,
			( total?.y ?? 0 ) + ( total?.height ?? 0 ) / 2
		);
		await page.mouse.down();
		const reply = page.waitForResponse( STATE );
		release();
		await reply;
		await settled( page );
		await page.mouse.up();
		await expect( page.locator( '.cbuild-bar__lines' ) ).toBeVisible();
	} );

	for ( const [ name, kind ] of [
		[ 'a blank build', 'blank' ],
		// Cowork's 0.8.0 review, F2 (D-230): with the estimate the bar is taller.
		[ 'the bar giving the estimate', 'estimate' ],
		// M11 audit, finding 7 (WCAG 2.4.11): what a press of the dimmed Next says sits over the bar, and covers what is
		// under it as the bar does.
		[ 'with what the dimmed Next says shown over the bar', 'missing' ],
	] as const ) {
		test( `never covers the control in focus, ${ name }`, async ( {
			page,
			javaScriptEnabled,
		} ) => {
			test.skip(
				'missing' === kind && ! javaScriptEnabled,
				'Without JavaScript Next is never dimmed: the form is sent.'
			);
			await page.setViewportSize( PHONE );
			const at = new URL( fixture().page );
			if ( 'estimate' === kind ) {
				at.searchParams.set(
					'cbuild[deck]',
					String( fixture().parts[ 'builder-test-deck-8-25' ] )
				);
				at.searchParams.set( 'cbuild[step]', 'trucks' );
			}
			if ( 'missing' === kind ) {
				// The decks listed, none picked, so the cards run down under the bar.
				at.searchParams.set( 'cbuild[_width]', '8in' );
			}
			await page.goto( at.toString() );
			if ( 'estimate' === kind ) {
				await expect(
					page.locator( '.cbuild-bar__estimate' )
				).toBeVisible();
			}
			const bar = page.locator( '.cbuild-bar' );
			const missing = bar.locator( '.cbuild-bar__missing' );
			if ( 'missing' === kind ) {
				await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
					'data-ready',
					''
				);
				// From the keyboard: Playwright will not click a control that says it is disabled.
				await bar.locator( '.cbuild-bar__next:visible' ).focus();
				await page.keyboard.press( 'Enter' );
				await expect( missing ).not.toBeEmpty();
			}
			await page.locator( '.cbuild__heading' ).focus();
			const covered: string[] = [];
			for ( let stop = 0; stop < 40; stop++ ) {
				await page.keyboard.press( 'Tab' );
				const seen = await page.evaluate( () => {
					const own = document.querySelector( '.cbuild-bar' );
					const focused = own?.ownerDocument
						.activeElement as HTMLElement | null;
					if (
						! focused?.closest( '.cbuild' ) ||
						! own ||
						own.contains( focused )
					) {
						return null;
					}
					const box = focused.getBoundingClientRect();
					// The bar's top, or the top of what it says over itself while it says something.
					const said = own
						.querySelector( '.cbuild-bar__missing' )
						?.getBoundingClientRect();
					const top = Math.min(
						own.getBoundingClientRect().top,
						said && said.height > 0 ? said.top : Infinity
					);
					return box.bottom > top + 1
						? `${ focused.className || focused.tagName } ${ box.bottom } > ${ top }`
						: '';
				} );
				if ( null === seen ) {
					continue;
				}
				if ( '' !== seen ) {
					covered.push( seen );
				}
			}
			expect( covered ).toEqual( [] );
			await expect( bar ).toBeVisible();
			if ( 'missing' === kind ) {
				await expect( missing, 'still said' ).not.toBeEmpty();
			}
		} );
	}

	test( "stops where the builder ends, and never covers the theme's footer", async ( {
		page,
	} ) => {
		await page.setViewportSize( PHONE );
		await page.goto( fixture().page );
		await page.evaluate( () =>
			window.scrollTo( 0, document.documentElement.scrollHeight )
		);
		const [ bar, root ] = await Promise.all( [
			page.locator( '.cbuild-bar' ).boundingBox(),
			page.locator( '.cbuild' ).boundingBox(),
		] );
		expect( bar!.y + bar!.height ).toBeLessThanOrEqual(
			root!.y + root!.height + 1
		);
	} );
} );

// #153 (D-510): on a phone, in the theme's content width, the bar's buttons took a row of their own under the total:
// on the trucks step in English on Twenty Twenty-Five and Storefront, and at the review in French on every theme, up to
// 199 px of bar. Next's and Add to cart's words now break inside the button, so the row stays beside the total: the
// stated limit is the buttons beside the total at 390 px, in English and French, on the three themes, with each
// button at least the 44 px target and no word cut.
test.describe( 'The bar on a phone (#153)', () => {
	const builds = {
		step: {
			deck: 'builder-test-deck-8-0',
			step: 'trucks',
		},
		review: { ...STREET, step: 'review' },
	};
	const places: [ string, keyof typeof builds, boolean ][] = [
		[ 'the trucks step', 'step', false ],
		[ 'the review', 'review', false ],
		[ 'the review with its delivery lines', 'review', true ],
	];
	for ( const theme of [ 'twentytwentyfive', 'kadence', 'storefront' ] ) {
		for ( const french of [ false, true ] ) {
			const language = french ? 'French' : 'English';
			test( `keeps Back and Next beside the total at 390 px on ${ theme } in ${ language }`, async ( {
				page,
				context,
				baseURL,
			} ) => {
				const url = baseURL || SITE;
				if ( french ) {
					await page.setExtraHTTPHeaders( {
						'x-cbuild-e2e-locale': 'fr_CA',
						'x-cbuild-e2e-translated': '1',
					} );
				}
				await page.setViewportSize( { width: 390, height: 844 } );
				for ( const [ name, where, delivery ] of places ) {
					await context.clearCookies();
					await withLook( context, {
						theme,
						...( delivery ? { delivery: '1' } : {} ),
					} );
					// On the kit's own page, in the theme's content width.
					const kit = new URL( BUILDER_KIT_PAGE, url );
					for ( const [ key, value ] of Object.entries(
						builds[ where ]
					) ) {
						kit.searchParams.set(
							`cbuild[${ key }]`,
							'step' === key ? value : String( id( value ) )
						);
					}
					await page.goto( kit.toString() );
					const bar = page.locator( '.cbuild-bar' );
					await expect( bar.locator( 'summary' ) ).toBeVisible();
					if ( delivery ) {
						await expect(
							bar.locator( '.cbuild-bar__ships' )
						).toBeVisible();
					}
					const measured = await bar.evaluate( ( shown ) => {
						const total = shown
							.querySelector( '.cbuild-bar__parts' )!
							.getBoundingClientRect();
						const buttons = [
							...shown.querySelectorAll< HTMLElement >(
								'.cbuild-bar__actions .cbuild-button'
							),
						].filter( ( button ) => button.checkVisibility() );
						// The total's own words, by their text, not their boxes: an unbroken line wider than the total's
						// column runs out of it.
						const words = [
							'.cbuild-bar__label',
							'.cbuild-bar__amount > :first-child',
							'.cbuild-bar__estimate',
							'.cbuild-bar__more--show',
						].flatMap( ( selector ) => {
							const element =
								shown.querySelector< HTMLElement >( selector );
							if ( ! element?.checkVisibility() ) {
								return [];
							}
							const range = document.createRange();
							range.selectNodeContents( element );
							return [ range.getBoundingClientRect() ];
						} );
						return {
							height: Math.round(
								shown.getBoundingClientRect().height
							),
							buttons: buttons.map( ( button ) => {
								const box = button.getBoundingClientRect();
								return {
									name: button.textContent?.trim() ?? '',
									over: words.some(
										( word ) =>
											word.left < box.right - 1 &&
											word.right > box.left + 1 &&
											word.top < box.bottom - 1 &&
											word.bottom > box.top + 1
									),
									beside:
										box.top < total.bottom - 1 &&
										box.bottom > total.top + 1 &&
										( box.left >= total.right - 1 ||
											box.right <= total.left + 1 ),
									width: box.width,
									height: box.height,
									cut:
										button.scrollWidth >
											button.clientWidth + 1 ||
										button.scrollHeight >
											button.clientHeight + 1,
									inside: box.right <= 390 && box.left >= 0,
								};
							} ),
						};
					} );
					expect(
						measured.buttons.length,
						`Back and Next on ${ name }`
					).toBe( 2 );
					for ( const button of measured.buttons ) {
						const said = `${ button.name } on ${ name }, in a bar ${ measured.height } px high`;
						expect(
							button.beside,
							`${ said }: beside the total`
						).toBe( true );
						expect( button.cut, `${ said }: no word cut` ).toBe(
							false
						);
						expect(
							button.over,
							`${ said }: clear of the total's words`
						).toBe( false );
						expect(
							button.inside,
							`${ said }: on the screen`
						).toBe( true );
						expect(
							Math.min( button.width, button.height ),
							`${ said }: the 44 px target`
						).toBeGreaterThanOrEqual( 44 );
					}
				}
			} );
		}
	}
} );

// #253 (D-3684): the bar's first frame, drawn before the theme's font has painted any words, lays Back and Next out as
// the bar does once they are drawn. D-2811's narrow row was drawn at the bar's 16.25rem, which is Twenty Twenty-Five's
// bar at 320 px exactly, so a frame a quarter of a pixel wider put the buttons beside the total and the words then
// broke the row (CI run 49609582760, rtl: 0.0266). Each theme's bar at the widths a phone gives it, in English and
// French, and a quarter of a pixel either side.
test.describe( "The bar's first frame (#253)", () => {
	for ( const french of [ false, true ] ) {
		const language = french ? 'French' : 'English';
		test( `lays Back and Next out before their words are drawn as after, on every theme in ${ language }`, async ( {
			context,
			page,
			baseURL,
			javaScriptEnabled,
		} ) => {
			test.skip(
				! javaScriptEnabled,
				'The bar is the same without the script; once is enough.'
			);
			if ( french ) {
				await page.setExtraHTTPHeaders( {
					'x-cbuild-e2e-locale': 'fr_CA',
					'x-cbuild-e2e-translated': '1',
				} );
			}
			const kit = new URL( BUILDER_KIT_PAGE, baseURL || SITE );
			kit.searchParams.set(
				'cbuild[deck]',
				String( id( 'builder-test-deck-8-0' ) )
			);
			kit.searchParams.set( 'cbuild[step]', 'trucks' );
			const differ: string[] = [];
			for ( const theme of [
				'twentytwentyfive',
				'kadence',
				'storefront',
			] ) {
				await context.clearCookies();
				await withLook( context, { theme } );
				for ( const width of [ 320, 340, 360, 375, 390 ] ) {
					await page.setViewportSize( { width, height: 700 } );
					await page.goto( kit.toString() );
					await expect(
						page.locator( '.cbuild[data-ready]' )
					).toHaveCount( 1 );
					await page.evaluate( () => document.fonts.ready );
					const rows = await page
						.locator( '.cbuild-bar' )
						.evaluate( ( bar ) => {
							const style = getComputedStyle( bar );
							const pad =
								parseFloat( style.paddingInlineStart ) +
								parseFloat( style.paddingInlineEnd );
							const content =
								bar.getBoundingClientRect().width - pad;
							const sheet = document.createElement( 'style' );
							const own = (): boolean =>
								bar
									.querySelector( '.cbuild-bar__actions' )!
									.getBoundingClientRect().top >=
								bar
									.querySelector( '.cbuild-bar__parts' )!
									.getBoundingClientRect().bottom -
									1;
							const read: Record< string, boolean > = {};
							for ( const nudge of [ -0.25, 0, 0.25 ] ) {
								bar.style.boxSizing = 'border-box';
								bar.style.inlineSize = `${ content + nudge + pad }px`;
								sheet.textContent = '';
								document.head.append( sheet );
								read[ `${ nudge } words` ] = own();
								// No words drawn, as before the theme's font arrives: the buttons at their narrowest.
								sheet.textContent =
									'.cbuild-bar__actions, .cbuild-bar__actions * { font-size: 0 !important; }';
								read[ `${ nudge } none` ] = own();
							}
							sheet.remove();
							bar.style.inlineSize = '';
							bar.style.boxSizing = '';
							return { content, read };
						} );
					for ( const nudge of [ -0.25, 0, 0.25 ] ) {
						if (
							rows.read[ `${ nudge } words` ] !==
							rows.read[ `${ nudge } none` ]
						) {
							differ.push(
								`${ theme } at ${ width } px, the bar ${ rows.content + nudge } px: ${
									rows.read[ `${ nudge } words` ]
										? 'a row of their own'
										: 'beside the total'
								} with words, ${ rows.read[ `${ nudge } none` ] ? 'a row of their own' : 'beside the total' } before them`
							);
						}
					}
				}
			}
			expect(
				differ,
				'the first frame against the bar with its words'
			).toEqual( [] );
		} );
	}
} );

// A theme's rules that outrank the builder's own (Cowork's review of 1.2.0, F32 and F33, D-416): the hostile theme
// fixture (tests/e2e/mu-plugins/cbuild-e2e-hostile.php) prints, after every stylesheet, a row's link colour, a
// paragraph's and a heading's margins at a class and an element, and every button in its own padding and colours.
// #338 (D-3173, D-3221): the bar's and the stage's sizes are registered not to inherit, so the script's write after a
// press restyles the page's root alone, not every element under it. A theme reads them on the root; the graphic
// editor, whose room reads both, is given them where it reads them.
test.describe( "The bar's and the stage's sizes (#338)", () => {
	test( "are kept on the page's root and the graphic editor, and inherited by nothing under them", async ( {
		page,
	}, info ) => {
		test.skip(
			'no-js' === info.project.name,
			'The script keeps the sizes.'
		);
		await page.setViewportSize( { width: 390, height: 844 } );
		// The kit that offers the shopper's own graphic, so the editor is on the page to read (ALL-J2-5): on the
		// builder test kit, which offers none, the editor's half was never checked.
		await page.goto(
			linkTo(
				{ deck: id( 'builder-test-deck-8-0' ), step: 'trucks' },
				fixture().graphic.page
			)
		);
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		const read = () =>
			page.evaluate( () => {
				const sizes = ( element: Element | null ): string[] =>
					element
						? [ '--cbuild-bar-size', '--cbuild-stage-size' ].map(
								( name ) =>
									getComputedStyle( element )
										.getPropertyValue( name )
										.trim()
							)
						: [];
				return {
					root: sizes( document.documentElement ),
					body: sizes( document.body ),
					builder: sizes( document.querySelector( '.cbuild' ) ),
					editor: sizes(
						document.querySelector( '.cbuild-graphic__editor' )
					),
					panel: sizes( document.querySelector( '.cbuild__body' ) ),
					step: sizes( document.querySelector( '.cbuild__heading' ) ),
				};
			} );
		// On a phone the bar sticks at the foot and the stage at the top, so both have a size on the root.
		await expect
			.poll( async () =>
				( await read() ).root.map( ( one ) => parseFloat( one ) > 0 )
			)
			.toEqual( [ true, true ] );
		const kept = await read();
		expect( kept.body, 'the body' ).toEqual( [ '0px', '0px' ] );
		expect( kept.builder, 'the builder' ).toEqual( [ '0px', '0px' ] );
		expect( kept.editor, 'the graphic editor' ).toEqual( kept.root );
		// The panel keeps the room the bar takes from its end alone (#382, D-3793): on a phone the bar follows it in the
		// page and says nothing over it here, so none.
		expect( kept.panel, 'the panel' ).toEqual( [ '0px', '0px' ] );
		expect( kept.step, 'the step under the panel' ).toEqual( [
			'0px',
			'0px',
		] );
	} );
} );
