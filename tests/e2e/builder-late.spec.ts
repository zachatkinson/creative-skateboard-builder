import { fullBuild } from './support/builds';
import { addedToCart } from './support/cart';
import {
	now as pageNow,
	type Answer,
	holdAnswers,
	painted,
	shiftsSince,
	themeHeader,
	watchShifts,
	fetchHeld,
} from './support/held';
import { withLook } from './support/look';
import { answerDrawn, stateAnswered } from './support/state';
import { test, expect, emojiDone } from './support/test';
import { fixture, id, linkTo, choose, isRoute } from './support/builder';

/**
 * An answer a second late: what a width, a deck, Next, a truck, a pick and the cart move on the page when the store's
 * answer comes late, held to no layout shift. Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

test.describe( 'An answer a second late', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name === 'no-js',
			'Without the store the page loads each answer: nothing comes late.'
		);
	} );

	// Cowork's review of 1.1.0, F20 (#118): on a real host the state route answers 700 to 1,100 ms after a press, past the
	// 500 ms after an input that CLS leaves out, so whatever the answer moves counts. CI's local route answers within
	// 500 ms, so the gate above never saw it. Here every answer is held back a second, the demo's (D-406), under a theme's
	// 129 px header as on the demo, and each press is read for the builder's shifts CLS counts (no recent input): a width
	// under 0.1, as web.dev counts good; the deck, Next and a truck, D-306's moments, none at all.
	test( 'what an answer a second late moves is no layout shift: a width, a deck, Next and a truck', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium reports layout shift (the Layout Instability API).'
		);
		test.setTimeout( 120_000 );
		const builder = page.locator( '.cbuild' );
		await page.goto( fixture().page );
		await expect( builder ).toHaveAttribute( 'data-ready', '' );
		await emojiDone( page );
		await themeHeader( page, 129 );
		await holdAnswers( page );
		await watchShifts( page );
		// Each press, the most it may shift, and what its answer puts in the page's address once it is shown. The deck is
		// picked scrolled to its card. Next is pressed a second after the deck's answer is drawn, as a shopper looks at
		// the board first.
		const presses: [ string, number, () => Promise< void >, string ][] = [
			[
				'a width',
				0.1,
				() =>
					page
						.locator( '.cbuild-width__option', {
							has: page.locator( '.cbuild-chip__text', {
								hasText: /^8″$/,
							} ),
						} )
						.click(),
				'cbuild%5B_width%5D=8in',
			],
			[
				'a deck',
				0,
				// Picked with its card in the middle of the screen, the stage scrolled away, as a phone's shopper picks.
				async () => {
					await page
						.getByRole( 'radio', {
							name: 'Choose Builder test deck 8.0',
						} )
						.evaluate( ( radio ) =>
							radio
								.closest( 'li' )
								?.scrollIntoView( { block: 'center' } )
						);
					await choose( page, 'Builder test deck 8.0' );
				},
				`cbuild%5Bdeck%5D=${ id( 'builder-test-deck-8-0' ) }`,
			],
			[
				'Next',
				0,
				() =>
					builder
						.getByRole( 'button', { name: 'Next: Trucks' } )
						.first()
						.click(),
				'cbuild%5Bstep%5D=trucks',
			],
			[
				'a truck',
				0,
				() => choose( page, 'Builder test trucks 139' ),
				`cbuild%5Btrucks%5D=${ id( 'builder-test-trucks-139' ) }`,
			],
		];
		const measured: string[] = [];
		for ( const [ name, most, press, shown ] of presses ) {
			const from = await pageNow( page );
			await press();
			await expect
				.poll( () => page.url(), { timeout: 10_000 } )
				.toContain( shown );
			await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
			// The answer drawn, its pictures painted and its moves over, past the 500 ms after a press that CLS leaves
			// out (TEST-3, D-3007): a fixed second ended before a slow picture, whose shift went unread.
			await painted( page, from, 600 );
			const { counted, said } = await shiftsSince( page, from );
			measured.push( `${ name }: ${ said }` );
			if ( 0 === most ) {
				expect
					.soft( counted, `${ name }'s layout shift: ${ said }` )
					.toBe( 0 );
			} else {
				expect
					.soft( counted, `${ name }'s layout shift: ${ said }` )
					.toBeLessThan( most );
			}
		}
		info.annotations.push( {
			type: 'layout shift, answers a second late',
			description: measured.join( '\n' ),
		} );
	} );

	// #228: the Motion moments' "cart" measured a shift of 0.013 on a phone under load. The add's answer came past the
	// 500 ms CLS leaves out, and the line that says the build is in the cart came into the review and pushed the
	// theme's footer down. Here the add's answer is held a second, as a real host's takes, and every shift on the page
	// counts, the page's own too: what the builder pushes is the builder's.
	test( 'the cart’s answer a second late shifts nothing on the page', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium reports layout shift (the Layout Instability API).'
		);
		const builder = page.locator( '.cbuild' );
		await page.goto(
			linkTo( {
				...fullBuild( { hardware: 'builder-test-bolts-1' } ),
				step: 'review',
			} )
		);
		await expect( builder ).toHaveAttribute( 'data-ready', '' );
		await emojiDone( page );
		// The page's end in view, as a phone's shopper sees the review's last lines and the theme's footer.
		await page.evaluate( () =>
			window.scrollTo( 0, document.documentElement.scrollHeight )
		);
		await page.route(
			/wc(%2F|\/)store(%2F|\/)v1(%2F|\/)cart(%2F|\/)add-item/,
			async ( route ) => {
				const answer = await fetchHeld( route );
				// Fixed wait: the add-to-cart answer is held a second, as a slow shop gives it; the span is the case.
				await new Promise( ( done ) => setTimeout( done, 1000 ) );
				if ( answer ) {
					await route
						.fulfill( { response: answer } )
						.catch( () => null );
				}
			}
		);
		await watchShifts( page );
		const from = await pageNow( page );
		await addedToCart( page, () =>
			builder
				.getByRole( 'button', { name: 'Add to cart' } )
				.first()
				.click()
		);
		await expect( page.locator( '.cbuild-review__added' ) ).toBeVisible();
		const { counted, outside, said } = await shiftsSince( page, from );
		const all =
			counted + outside.reduce( ( sum, shift ) => sum + shift.value, 0 );
		expect( all, `the cart's layout shift: ${ said }` ).toBe( 0 );
	} );

	// #228 (D-2213): with the state route's answers held a second, as a real host's take, a pick's answer moved the page
	// past the 500 ms CLS leaves out after the press: the wheels and a swap by the picked card's smart swaps' line (0.017
	// and 0.015 on a phone), and No risers, whose answer moves the builder on, by the step's height (0.133). Every shift
	// on the page counts, the page's own too: what the builder pushes is the builder's. On a phone the wheels and a swap
	// move nothing now. Left on #228, each its most here: on a desktop, whose cards keep their words in a column 109 px
	// wide, a swaps line or a price change the answer brings in two lines where the press kept one (0.001); and No
	// risers' next step, whose own lines and the bar's under it are the new step's (0.054 on a phone, 0.006 on a
	// desktop), under the 0.1 web.dev counts good.
	test( 'a pick’s answer a second late moves nothing on the page: the wheels, a swap and No risers', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium reports layout shift (the Layout Instability API).'
		);
		test.setTimeout( 120_000 );
		const builder = page.locator( '.cbuild' );
		const parts = {
			deck: id( 'builder-test-deck-8-0' ),
			trucks: id( 'builder-test-trucks-139' ),
			wheels: id( 'builder-test-wheels-54' ),
			bearings: id( 'builder-test-bearings' ),
			hardware: id( 'builder-test-bolts-1' ),
		};
		const phone = info.project.name.endsWith( '-phone' );
		// The lane audit of D-2616 (D-2781): a card offered a swap down and one up wraps them to two rows, where the line
		// kept one cell for both. The fixture offers no card both, so the answer here gives the picked card a second.
		const both = ( answer: Answer ): void => {
			const step = ( answer.view as { step?: { options?: Answer[] } } )
				.step;
			const card = step?.options?.find( ( option ) => option.hasSwaps );
			const swaps = card?.swaps as Answer[] | undefined;
			if ( swaps?.[ 0 ] ) {
				swaps.push( {
					...swaps[ 0 ],
					id: `${ String( swaps[ 0 ].id ) }-up`,
					text: 'Step up: Builder test wheels 52, $2.00 more',
				} );
			}
		};
		const picks: [
			string,
			Record< string, string | number >,
			string,
			number,
			( ( ( answer: Answer ) => void ) | undefined )?,
			string?,
		][] = [
			// COH-T-2 (D-2814): on a kit that offers the shopper's graphic, the deck's answer gives the picked card
			// the line of its link to the upload (#295), 44 px on a phone, which moved every card under it: 0.137 on
			// a phone. The builder's own cards now move by nothing. #320 (D-3100): the editor comes in under the list
			// with the same answer, and where the list is short enough for the theme's footer to be in view, as this
			// kit's one 8.0 in deck is on a phone or a tablet, it pushed the footer down (0.063 on a phone, 0.131 on a
			// tablet); the press now keeps the editor's room too.
			[
				'a deck that takes a graphic',
				{ _width: '8in', step: 'deck' },
				'Choose Builder test deck 8.0',
				phone ? 0 : 0.005,
				undefined,
				fixture().graphic.page,
			],
			[
				'the wheels',
				{ deck: parts.deck, trucks: parts.trucks, step: 'wheels' },
				'Choose Builder test wheels 54',
				phone ? 0 : 0.005,
			],
			[
				'the wheels, offered both swaps',
				{ deck: parts.deck, trucks: parts.trucks, step: 'wheels' },
				'Choose Builder test wheels 54',
				phone ? 0 : 0.005,
				both,
			],
			[
				'a swap',
				{ ...parts, step: 'wheels' },
				'Choose Builder test wheels 52',
				phone ? 0 : 0.005,
			],
			[
				'No risers',
				{
					...parts,
					risers: id( 'builder-test-risers-1-4' ),
					step: 'risers',
				},
				'No risers',
				0.1,
			],
		];
		const measured: string[] = [];
		for ( const [ name, link, radio, most, edit, kit ] of picks ) {
			await page.goto( linkTo( link, kit ) );
			await expect( builder ).toHaveAttribute( 'data-ready', '' );
			await emojiDone( page );
			await holdAnswers( page, edit ? { edit } : {} );
			// Picked with its card in the middle of the screen, as a phone's shopper picks.
			const picked = builder.getByRole( 'radio', { name: radio } );
			await picked.evaluate( ( input ) =>
				( input.closest( 'li' ) ?? input ).scrollIntoView( {
					block: 'center',
				} )
			);
			await watchShifts( page );
			const from = await pageNow( page );
			await stateAnswered( page, () => picked.check() );
			await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
			// The answer drawn, its pictures painted and its moves over, past the 500 ms after a press that CLS leaves
			// out (TEST-3, D-3007): a fixed second ended before a slow picture, whose shift went unread.
			await painted( page, from, 600 );
			// #375 (D-3804): the picked card is the step's summary, with Choose a different deck in the line its
			// upload link kept from the press, the editor under it.
			if ( kit ) {
				await expect(
					builder.locator( '.cbuild-card__choose:visible' ),
					'Choose a different deck shown, in the upload line'
				).toHaveCount( 1 );
			}
			if ( edit ) {
				await expect(
					builder.locator(
						'.cbuild-card__swaps:not([hidden]) .cbuild-swap'
					),
					'both swaps shown'
				).toHaveCount( 2 );
				// Each in its own row, the second under the first, not over it.
				const [ down, up ] = await builder
					.locator( '.cbuild-card__swaps:not([hidden]) .cbuild-swap' )
					.evaluateAll( ( links ) =>
						links.map( ( swap ) => swap.getBoundingClientRect() )
					);
				expect(
					up!.top,
					'the swap up under the swap down'
				).toBeGreaterThanOrEqual( down!.bottom );
			}
			const { counted, outside, said } = await shiftsSince( page, from );
			const all =
				counted +
				outside.reduce( ( sum, shift ) => sum + shift.value, 0 );
			measured.push( `${ name }: ${ said }` );
			if ( kit ) {
				// The builder's own, held to the case's most; the page's, with the editor's push, to web.dev's good.
				expect
					.soft( counted, `${ name }'s layout shift: ${ said }` )
					.toBeLessThanOrEqual( most );
				expect
					.soft( all, `${ name }'s layout shift: ${ said }` )
					.toBeLessThan( 0.1 );
			} else if ( 0 === most ) {
				expect
					.soft( all, `${ name }'s layout shift: ${ said }` )
					.toBe( 0 );
			} else {
				expect
					.soft( all, `${ name }'s layout shift: ${ said }` )
					.toBeLessThan( most );
			}
			await page.unrouteAll( { behavior: 'ignoreErrors' } );
		}
		info.annotations.push( {
			type: 'layout shift, a pick’s answer a second late',
			description: measured.join( '\n' ),
		} );
	} );

	// N5, the 1.10.0 walkthrough (D-3150): on a tablet, where the stage is a strip on top, a bare stage scrolls with the
	// page at the height of its outline (#82, D-303), and the first pick's answer made it the sticky strip, about 200 px
	// taller. A late answer pushed the panel and the theme's footer down: 0.134 on Kadence, 0.100 on Storefront and
	// 0.129 on Twenty Twenty-Five, on the kit with no graphic and on the one that offers it, wherever the stage was in
	// view. The test above had the stage above the screen on Twenty Twenty-Five, whose scroll anchoring took the growth
	// up. Each theme here, with the stage in view as a tablet's shopper sees it over a short deck list.
	for ( const theme of [ 'kadence', 'storefront', 'twentytwentyfive' ] ) {
		test( `a first deck’s answer a second late moves nothing on ${ theme }, the stage in view`, async ( {
			page,
			context,
		}, info ) => {
			// Only Chromium reports layout shift (the Layout Instability API). The footer's place is read on every
			// engine (the 1.10.0 audit's TEST-12, D-3282).
			const shifts = info.project.name.startsWith( 'chromium' );
			await withLook( context, { theme } );
			const builder = page.locator( '.cbuild' );
			const kits: [ string, string ][] = [
				[ 'the kit with no graphic', fixture().page ],
				[ 'the kit that offers a graphic', fixture().graphic.page ],
			];
			const measured: string[] = [];
			for ( const [ name, kit ] of kits ) {
				await page.goto(
					linkTo( { _width: '8in', step: 'deck' }, kit )
				);
				await expect( builder ).toHaveAttribute( 'data-ready', '' );
				await emojiDone( page );
				await holdAnswers( page );
				const picked = builder.getByRole( 'radio', {
					name: 'Choose Builder test deck 8.0',
				} );
				// The card in the middle of the screen, then, where the stage is above it, the stage's top a little
				// under the screen's, so the stage is in view.
				await picked.evaluate( ( input ) =>
					( input.closest( 'li' ) ?? input ).scrollIntoView( {
						block: 'center',
					} )
				);
				await page.evaluate( () => {
					const stage = document.querySelector( '.cbuild__stage' );
					const top = stage?.getBoundingClientRect().top ?? 0;
					window.scrollBy( 0, Math.min( 0, top - 12 ) );
				} );
				if ( shifts ) {
					await watchShifts( page );
				}
				const from = await pageNow( page );
				// #335 (D-3275): walk3 saw Storefront's footer rise 14 px under the screen as the graphic kit's answer
				// landed, which no layout shift counts. Its place in the page is held from the press to the answer.
				const footer = () =>
					page.evaluate( () => {
						// The theme's own footer, the last outside the builder.
						const found = [
							...document.querySelectorAll( 'footer' ),
						]
							.filter( ( one ) => ! one.closest( '.cbuild' ) )
							.pop();
						return Math.round(
							( found?.getBoundingClientRect().top ?? 0 ) +
								window.scrollY
						);
					} );
				let pressed = 0;
				await answerDrawn( page, () =>
					stateAnswered( page, async () => {
						await picked.check();
						// A frame after the press, its answer still held.
						await page.evaluate(
							() =>
								new Promise( ( done ) =>
									requestAnimationFrame( () =>
										requestAnimationFrame( done )
									)
								)
						);
						pressed = await footer();
					} )
				);
				await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
				// The answer drawn, then on Chromium its pictures painted and its moves over, past the 500 ms CLS leaves
				// out. Firefox on Kadence never settled `painted()`'s wait for a picture, and the footer needs only the
				// answer drawn and a frame.
				if ( shifts ) {
					await painted( page, from, 600 );
				} else {
					await page.evaluate(
						() =>
							new Promise( ( done ) =>
								requestAnimationFrame( () =>
									requestAnimationFrame( done )
								)
							)
					);
				}
				expect
					.soft(
						await footer(),
						`${ name }'s footer on ${ theme }, from the press to the answer`
					)
					.toBe( pressed );
				if ( shifts ) {
					const { counted, outside, said } = await shiftsSince(
						page,
						from
					);
					const all =
						counted +
						outside.reduce(
							( sum, shift ) => sum + shift.value,
							0
						);
					measured.push( `${ name }: ${ said }` );
					expect
						.soft(
							all,
							`${ name }'s layout shift on ${ theme }: ${ said }`
						)
						.toBeLessThanOrEqual( 0.005 );
				}
				await page.unrouteAll( { behavior: 'ignoreErrors' } );
			}
			info.annotations.push( {
				type: `layout shift, a first deck’s answer a second late on ${ theme }`,
				description: measured.join( '\n' ),
			} );
		} );
	}

	// D-406 found the step's moment shifting with the answers held: Next pressed and its answer a second late, whether
	// the press asked for it or took the answer asked ahead (D-355) still on its way, as a shopper who knows what they
	// want presses Next at once. The deck step's width line, which no later step has, stayed until the answer took it,
	// and the cards moved up under the step's heading: 0.021 on a desktop and 0.040 on a phone (D-408). The bar's Back,
	// which comes in beside Next on the second step, moved Next and the total too, 0.001 and 0.004: its place is now
	// kept on the first step once the build has a part (#152, D-512).
	test( 'Next pressed with its answer a second late moves nothing of the step or the bar when the answer comes, asked at the press or ahead', async ( {
		page,
	}, info ) => {
		test.skip(
			! info.project.name.startsWith( 'chromium' ),
			'Only Chromium reports layout shift (the Layout Instability API).'
		);
		test.setTimeout( 60_000 );
		const builder = page.locator( '.cbuild' );
		const deck = id( 'builder-test-deck-8-0' );
		// A request for the trucks' step: the trucks' answer asks ahead for the wheels in its turn.
		const trucks = ( request: { url: () => string } ) => {
			const url = new URL( request.url() );
			return (
				isRoute( url ) &&
				'trucks' === url.searchParams.get( 'cbuild[step]' )
			);
		};
		// The page opened on the deck step with a deck, Next asking at its press; and a deck picked, Next pressed as
		// soon as the deck's answer is drawn, while the answer asked ahead for it is held.
		const ways: [
			string,
			Record< string, string | number >,
			() => Promise< void >,
			number,
		][] = [
			[ 'at the press', { deck, step: 'deck' }, async () => {}, 1 ],
			[
				'asked ahead',
				{ _width: '8in', step: 'deck' },
				// Next pressed as soon as the deck's answer has asked ahead for it. The deck is checked, not chosen:
				// choose() waits for the pick's answer drawn, which the hold keeps a second, and the answer asked
				// ahead was then most of its second through before the press.
				async () => {
					const ahead = page.waitForRequest( trucks );
					await page
						.getByRole( 'radio', {
							name: 'Choose Builder test deck 8.0',
						} )
						.check();
					await ahead;
				},
				0,
			],
		];
		const measured: string[] = [];
		for ( const [ way, link, before, asks ] of ways ) {
			await page.unrouteAll( { behavior: 'ignoreErrors' } );
			const held = await holdAnswers( page );
			await page.goto( linkTo( link ) );
			await expect( builder ).toHaveAttribute( 'data-ready', '' );
			await emojiDone( page );
			await themeHeader( page, 129 );
			await watchShifts( page );
			// The trucks asked for, at the press or ahead of it, and when each answer came.
			const asked: number[] = [];
			const came: number[] = [];
			const ask = ( request: { url: () => string } ) => {
				if ( trucks( request ) ) {
					asked.push( Date.now() );
				}
			};
			const answer = ( request: { url: () => string } ) => {
				if ( trucks( request ) ) {
					came.push( Date.now() );
				}
			};
			page.on( 'request', ask );
			page.on( 'requestfinished', answer );
			await before();
			const from = await pageNow( page );
			const pressed = Date.now();
			await builder
				.getByRole( 'button', { name: 'Next: Trucks' } )
				.first()
				.click();
			await expect
				.poll( () => page.url(), { timeout: 10_000 } )
				.toContain( 'cbuild%5Bstep%5D=trucks' );
			await held.drained();
			await expect( builder ).toHaveAttribute( 'aria-busy', 'false' );
			// The answer drawn, its pictures painted and its moves over, past the 500 ms after a press that CLS leaves
			// out (TEST-3, D-3007): a fixed second ended before a slow picture, whose shift went unread.
			await painted( page, from, 600 );
			page.off( 'request', ask );
			page.off( 'requestfinished', answer );
			expect(
				asked.filter( ( at ) => at >= pressed ).length,
				`${ way }: asked at the press`
			).toBe( asks );
			expect( asked.length, `${ way }: the trucks asked once` ).toBe( 1 );
			// Past the 500 ms after the press that CLS leaves out, or the press measures nothing.
			expect(
				( came[ 0 ] ?? 0 ) - pressed,
				`${ way }: the answer came late`
			).toBeGreaterThan( 500 );
			const { shifts, said } = await shiftsSince( page, from );
			measured.push( `${ way }: ${ said }` );
			// Every shift that moves a node of the builder's, the bar's included: Back's place is kept on the first step
			// (#152, D-512). A theme's footer the taller step moves down in the same frame is the page's own (D-406): a
			// builder node in that frame that kept its place moved nothing.
			const step = shifts
				.filter( ( shift ) =>
					shift.sources.some( ( source ) => {
						const [ name, move ] = source.split( ' ' );
						const [ was, now ] = ( move ?? '' ).split( '→' );
						return (
							( name ?? '' ).startsWith( 'cbuild' ) && was !== now
						);
					} )
				)
				.reduce( ( sum, shift ) => sum + shift.value, 0 );
			expect
				.soft( step, `${ way }: the builder's layout shift: ${ said }` )
				.toBe( 0 );
		}
		info.annotations.push( {
			type: 'layout shift, Next a second late',
			description: measured.join( '\n' ),
		} );
	} );
} );
