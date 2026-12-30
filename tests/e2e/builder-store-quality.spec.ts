/**
 * The builder's store held to the quality bar: its speed, its privacy and axe on every state.
 */
import { axe } from './support/axe';
import { uncovered } from './support/covers';
import * as runnerSpeed from './support/runner-speed';
import { answerDrawn } from './support/state';
import { test, expect, emojiDone, inLocale } from './support/test';
import {
	fixture,
	id,
	linkTo,
	heading,
	ride,
	pickDeck,
	isRoute,
	startFromStreet,
} from './support/builder';
import { beforeEachStoreTest, pickDeckHeld } from './support/builder-store';

test.describe( 'The builder with JavaScript', () => {
	beforeEachStoreTest();

	// @quiet: timed with the runner to itself, no other worker's test running beside it (support/quiet.ts, D-3788).
	test(
		'paints a pick within 100 ms on a CPU slowed four times (Quality bar)',
		{ tag: '@quiet' },
		async ( { page }, info ) => {
			test.skip(
				! info.project.name.startsWith( 'chromium' ),
				'Only Chromium can slow its CPU (DevTools protocol).'
			);
			// With the motion on, as a shopper who has not asked for less has it (milestone 11).
			await page.emulateMedia( { reducedMotion: 'no-preference' } );
			// Parts that share a list: the wheels on an 8″ deck and its trucks (D-241 lists one width of deck at a time).
			await page.goto(
				linkTo( {
					deck: id( 'builder-test-deck-8-0' ),
					trucks: id( 'builder-test-trucks-139' ),
					step: 'wheels',
				} )
			);
			// The pick is timed, not core's emoji polyfill reading the page after its load (#49).
			await emojiDone( page );
			// The 100 ms is scaled by how much slower than the Mac this machine's browser does a fixed piece of work of the
			// pick's kind, timed here before the CPU is slowed, at most 1.5 times: a shared runner, and this Mac while other
			// lanes load it (D-2489, D-3692; as D-171 for the server's benchmarks).
			const runner = runnerSpeed.held(
				100,
				await runnerSpeed.timeRunner( page )
			);
			// The pointer in the page before the picks, as a shopper's is: the page's first pointer input held Chromium's
			// next frame some 35 to 44 ms with nothing on the page's thread, at any CPU rate, and that frame was the first
			// pick's paint (#437, D-4236). It rests at the page's corner, outside the builder, so the pointer still enters
			// the builder and its card with the press, and their hover is timed with the pick.
			await page.mouse.move( 1, 1 );
			await page.evaluate(
				() =>
					new Promise( ( done ) =>
						requestAnimationFrame( () =>
							requestAnimationFrame( done )
						)
					)
			);
			const devtools = await page.context().newCDPSession( page );
			await devtools.send( 'Emulation.setCPUThrottlingRate', {
				rate: 4,
			} );
			// From the input to the next paint, as the browser measures an interaction (Event Timing): the handlers, the
			// store's pick and the chosen card painted. An interaction under 16 ms is not reported at all. A click's
			// pointerdown, pointerup and click each carry the interaction's ID and its duration, so each interaction is read
			// once, by its ID, at the longest of its entries (#437).
			await page.evaluate( () => {
				const seen = window as unknown as {
					interactions: Map< number, number >;
				};
				seen.interactions = new Map();
				new PerformanceObserver( ( list ) => {
					for ( const entry of list.getEntries() as PerformanceEventTiming[] ) {
						if ( entry.interactionId ) {
							seen.interactions.set(
								entry.interactionId,
								Math.max(
									entry.duration,
									seen.interactions.get(
										entry.interactionId
									) ?? 0
								)
							);
						}
					}
				} ).observe( {
					type: 'event',
					durationThreshold: 16,
					buffered: true,
				} as PerformanceObserverInit );
			} );
			for ( const name of [
				'Choose Builder test wheels 52',
				'Choose Builder test wheels 54',
				'Choose Builder test wheels 52',
			] ) {
				// Each pick's answer drawn before the next pick: read at once, aria-busy said "false" before the answer had
				// begun, and under load an answer drew inside the next pick's interaction and was timed as its paint (136 ms
				// where the pick took 80, #334, D-3204).
				await answerDrawn( page, () =>
					page.getByRole( 'radio', { name } ).click()
				);
				await expect(
					page.getByRole( 'radio', { name } )
				).toBeChecked();
			}
			// The observer reports on the frame after; give it two.
			await page.evaluate(
				() =>
					new Promise( ( done ) =>
						requestAnimationFrame( () =>
							requestAnimationFrame( done )
						)
					)
			);
			const durations = await page.evaluate( () => [
				...(
					window as unknown as {
						interactions: Map< number, number >;
					}
				 ).interactions.values(),
			] );
			await devtools.send( 'Emulation.setCPUThrottlingRate', {
				rate: 1,
			} );
			test.info().annotations.push(
				{ type: 'runner', description: runner.line },
				{
					type: 'interactions (ms)',
					description: durations.join( ', ' ) || 'all under 16',
				}
			);
			// Event Timing rounds each duration to 8 ms, so a reading is over the limit only when its rounding leaves it
			// over (runnerSpeed.over(), D-3692).
			expect(
				durations.filter( ( took ) =>
					runnerSpeed.over( took, runner.limit )
				)
			).toEqual( [] );
		}
	);

	// Audit, spec review S5. The Quality bar's Privacy: "no cookie of the plugin's own; no request to another host",
	// held by the browser suite as well as the integration suite.
	test( 'asks no other host and sets no cookie of its own, from a blank page to the cart (Privacy)', async ( {
		page,
		context,
	} ) => {
		await context.clearCookies();
		const origin = new URL( fixture().page ).origin;
		const hosts = new Set< string >();
		page.on( 'request', ( request ) => {
			const url = new URL( request.url() );
			if ( url.protocol.startsWith( 'http' ) ) {
				hosts.add( url.origin );
			}
		} );
		await page.goto( fixture().page );
		await page.waitForLoadState( 'load' );
		// The hosts are what this test reads, so the pick's answer is drawn before Next (#319, D-3206).
		await ride( page, '8″' );
		await pickDeck( page, '8.0' );
		await page.getByRole( 'button', { name: 'Next: Trucks' } ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 2 of 7: Choose your trucks'
		);
		await page.goto( fixture().page );
		await startFromStreet( page ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.click();
		await expect( page.locator( '.cbuild-review__added' ) ).toContainText(
			'The build is in your cart.'
		);

		expect( [ ...hosts ] ).toEqual( [ origin ] );
		// WordPress's and WooCommerce's own, which the cart needs; none is the plugin's.
		const theirs =
			/^(wp_woocommerce_session_|woocommerce_items_in_cart$|woocommerce_cart_hash$|wordpress_test_cookie$|sbjs_)/;
		const names = ( await context.cookies() ).map(
			( cookie ) => cookie.name
		);
		expect(
			names.filter( ( name ) => ! theirs.test( name ) ),
			names.join( ', ' )
		).toEqual( [] );
		expect(
			names.filter( ( name ) => /cbuild|skateboard/i.test( name ) )
		).toEqual( [] );
		// Nor anything in the browser's storage (the spec reviewer's M10 minor M6): WooCommerce's cart fragments and
		// WordPress's emoji check are theirs, and nothing else is kept.
		const stored = await page.evaluate( () =>
			[ localStorage, sessionStorage ].flatMap( ( storage ) =>
				Array.from( { length: storage.length }, ( _, at ) =>
					String( storage.key( at ) )
				)
			)
		);
		expect(
			stored.filter(
				( key ) =>
					! /^(wc_(fragments|cart_hash|cart_created)|wpEmojiSettingsSupports$)/.test(
						key
					)
			),
			stored.join( ', ' )
		).toEqual( [] );
	} );

	test( 'keeps its store private', async ( { page } ) => {
		const read = await page.evaluate( async () => {
			const name = '@wordpress/interactivity';
			const api = ( await import( /* @vite-ignore */ name ) ) as {
				store: ( namespace: string ) => unknown;
			};
			try {
				api.store( 'creative-skateboard-builder' );
				return 'read';
			} catch ( error ) {
				return String( error );
			}
		} );
		expect( read ).toMatch( /private store|lock/i );
	} );

	test( 'passes axe on every state it shows (Accessibility: axe on every state)', async ( {
		page,
	}, info ) => {
		// Axe on a dozen states: over the 60 s a test has on a slow WebKit runner (CI run 43461092467).
		test.slow();
		const region = '.cbuild';
		// Stacked, the bar sticks at the window's foot and the stage at its top, so wherever the page happens to stand a
		// control can be cut by one's edge, and axe counts a target it covers in part as too small: "Not sure of your
		// width?" on a tablet (D-288, and at the blank start since D-519's shorter header, D-527). Before each state, a
		// control cut by either edge is brought into view as a shopper scrolls to it, clear of both by the page's scroll
		// padding, until none is. One that stays cut, as one the bar covers wherever the page stands would, still fails.
		const check = async ( state: string ) => {
			await uncovered( page );
			await axe( page, `${ info.project.name }: ${ state }`, region );
		};

		// Stacked, the bar sticks over the screen's foot from the builder's top (D-382), so on a short phone
		// (webkit-phone, 390 by 664) a page's first screen ends with "Back to the shop" partly under it, and axe counts a
		// target it covers as too small wherever the page happens to stand (D-288, D-380). On a page just loaded, the
		// panel's head is brought into view as a shopper scrolls to it, clear of the bar by the page's scroll padding
		// (D-388).
		const toHead = () =>
			page
				.locator( '.cbuild__head' )
				.evaluate( ( head ) =>
					head.scrollIntoView( { block: 'nearest' } )
				);

		// The blank start: presets and the deck step's width question.
		await toHead();
		await check( 'the blank start' );

		// A width pressed: the deck step lists its decks.
		await page
			.locator( '.cbuild-width' )
			.getByRole( 'button', {
				name: inLocale( info.project.name, '8.25″, 1' ),
			} )
			.click();
		await expect(
			page.getByRole( 'radio', { name: /^Choose Builder test deck/ } )
		).toHaveCount( 1 );
		// Where the layout is stacked, the bar covers the foot of the window, and axe counts a target it covers as too
		// small wherever the page happens to stand: on a tablet, "Not sure? Help me pick a width" (D-288). The width question
		// is brought into view as a shopper scrolls it, clear of the bar by the page's scroll padding.
		await page
			.locator( '.cbuild-width' )
			.evaluate( ( width ) =>
				width.scrollIntoView( { block: 'nearest' } )
			);
		await check( 'a width pressed' );

		// Next pressed with no pick: dimmed, and what is missing said beside it (#100).
		// A dimmed Next is aria-disabled, which Playwright's click() waits on as disabled; a shopper can press it, so the click is forced (#100).
		await page.goto( fixture().page );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Next: Trucks' } )
			.filter( { visible: true } )
			.click( { force: true } );
		await expect( page.locator( '.cbuild-bar__missing' ) ).toHaveText(
			'Choose your deck first.'
		);
		await check( 'Next pressed with no pick' );

		// The error summary, asked past an empty step by a link: with the script, Next no longer asks for it (#100).
		await page.goto( linkTo( { step: 'trucks' } ) );
		await expect( page.locator( '.cbuild-errors' ) ).toBeVisible();
		// Served, in every engine. Firefox's crash was in axe over the summary the store drew after Next (#36, D-167),
		// which Next no longer asks for (#100).
		await toHead();
		// Since Help me choose's link sits above the width question (#134), a tablet's first screen ends on "Not sure of
		// your width?" under the bar's top, as in "a width pressed" above (D-288): the question is brought into view as a
		// shopper scrolls to it.
		await page
			.locator( '.cbuild-width' )
			.evaluate( ( width ) =>
				width.scrollIntoView( { block: 'nearest' } )
			);
		await check( 'the error summary' );

		// A later step, with the parts that do not fit under their disclosure, open.
		await page.goto( linkTo( { deck: id( 'builder-test-deck-8-5' ) } ) );
		const hidden = page.locator( '.cbuild-hidden' );
		await hidden.locator( 'summary' ).click();
		await expect( hidden.getByRole( 'link' ).first() ).toBeVisible();
		await check( 'a step with picks and its hidden parts open' );

		// The change panel.
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'deck',
			} )
		);
		// The store running before the pick, and one Next button named, as the change panel's own test does: on a slow
		// runner the first found was the bar's, which the footer covered and the store then hid (CI run 43417214571,
		// webkit-phone).
		await page.waitForLoadState( 'load' );
		// The pick's own answer opens the panel and hides the bar's Next (D-152): held, as the change panel's own test
		// holds it, Next overtakes it (CI run 43520699158, webkit-phone).
		const picking = ( url: URL ) =>
			isRoute( url ) && url.searchParams.get( 'cbuild[step]' ) === 'deck';
		await page.route( picking, () => undefined );
		await pickDeckHeld( page, '8.5' );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Next: Trucks' } )
			.click();
		await expect(
			page.locator( '.cbuild-changes' ).getByRole( 'heading', {
				name: 'This change affects parts you chose',
			} )
		).toBeVisible();
		await page.unroute( picking );
		await check( 'the change panel' );

		// The review, from a preset, and the build added.
		await page.goto( fixture().page );
		await startFromStreet( page ).click();
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		await check( 'the review' );
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.first()
			.click();
		await expect( page.locator( '.cbuild-review__added' ) ).toBeVisible();
		await check( 'the build added' );
	} );
} );
