import { billing, deleteOrdersPlaced, orderReceived } from './support/checkout';
import { tab } from './support/keys';
import { withLook } from './support/look';
import { answerDrawn, movesFrom } from './support/state';
import { test, expect, Page, type Locator } from './support/test';
import {
	fixture,
	linkTo,
	heading,
	choose,
	ride,
	settled,
} from './support/builder';

/**
 * The builder before and while its store hydrates: the store before its regions, a press held or begun before the
 * script, the panel's own scroll, a tap while a step crosses over, and every control's name and the keyboard alone.
 * Split from builder.spec.ts by job (the 1.11.0 audit's ALL-J-12, D-3439).
 */

/**
 * What Firefox reports in about one page load in a thousand (#93): a `domContentLoadedEventStart` of 1 ms, not 0,
 * before DOMContentLoaded. The Interactivity runtime reads it to decide whether the event has been dispatched
 * (`onDOMReady`), so it hydrates as soon as the first module that imports it runs. Here the navigation entry says so on
 * every load, until the event comes.
 */
function earlyTiming() {
	const read = performance.getEntriesByType.bind( performance );
	let dispatched = false;
	document.addEventListener( 'DOMContentLoaded', () => {
		dispatched = true;
	} );
	performance.getEntriesByType = ( type: string ) => {
		const entries = read( type );
		return 'navigation' !== type || dispatched
			? entries
			: entries.map(
					( entry ) =>
						new Proxy( entry, {
							get: ( target, key ) =>
								'domContentLoadedEventStart' === key
									? 1
									: Reflect.get( target, key ),
						} )
				);
	};
}

/**
 * A mouse press held across hydration let go once the builder is ready, and the page closed once the press has gone
 * through: a page load or the store's answer.
 *
 * @param page  The page.
 * @param moves What counts the page's loads and answers since the press.
 */
async function upOnceReady(
	page: Page,
	moves: ReturnType< typeof movesFrom >
) {
	await page.locator( '.cbuild[data-ready]' ).waitFor( {
		state: 'attached',
		timeout: 15000,
	} );
	await page.mouse.up();
	await expect
		.poll( moves.count, {
			message: "a page load or the store's answer",
			timeout: 5000,
		} )
		.toBeGreaterThan( 0 );
	await page.close();
}

test.describe( "The builder's store, before its regions are hydrated (#93)", () => {
	for ( const theme of [ 'twentytwentyfive', 'storefront' ] ) {
		test( `is ready on ${ theme } when the runtime hydrates before DOMContentLoaded and the builder's script comes late`, async ( {
			page,
			context,
		}, info ) => {
			test.skip(
				info.project.name === 'no-js',
				"The ready mark is the builder's script's."
			);
			await withLook( context, { theme } );
			await page.addInitScript( earlyTiming );
			// The builder's script a little after the theme's and WooCommerce's modules, as a slow request has it.
			await page.route( /\/build\/builder\/view\.js/, async ( route ) => {
				const response = await route.fetch( {
					headers: {
						...route.request().headers(),
						'x-creative-test': '1',
					},
				} );
				// Fixed wait: the builder's script is held 300 ms, as a slow site gives it; the span is the case.
				await new Promise( ( done ) => setTimeout( done, 300 ) );
				await route.fulfill( { response } );
			} );
			// goto() waits for the ready mark, which the bar's `data-wp-init` sets (D-296).
			await page.goto( fixture().page );
			// The store's own start ran too: it sets state.live, which hides the shelf search's Go.
			await expect( page.locator( '.cbuild-search__go' ) ).toBeHidden();
		} );
	}
} );

test.describe( 'The keyboard alone', () => {
	test.afterEach( () => deleteOrdersPlaced() );

	test.beforeEach( async ( { context } ) => {
		// The shop's cart and checkout pages are the classic ones, a form a page the keyboard walks without a script.
		await withLook( context, { classic: '1' } );
	} );

	// Spec (configurator): Accessibility, keyboard order. A skip link first, to the step, and the first deck reached in at
	// most eight presses from it once a width is picked.
	test( 'a skip link goes to the step, and the first deck is at most eight presses after it', async ( {
		page,
	} ) => {
		await page.goto( linkTo( { _width: '8in' } ) );
		const skip = page.getByRole( 'link', { name: 'Skip to the step' } );
		await expect( skip ).toHaveCount( 1 );
		// It is the builder's first stop.
		await expect(
			page.locator( '.cbuild a, .cbuild button, .cbuild input' ).first()
		).toHaveText( 'Skip to the step' );
		await skip.focus();
		await expect( skip, 'seen once focused' ).toBeInViewport();
		// The 1.14.0 rotation's ROT-F-501: the link's entry fires popstate, which asked the state route for the build
		// shown. Nothing is asked from the press to the deck card.
		const asked: string[] = [];
		page.on( 'request', ( request ) => {
			if ( /\/cbuild\/v1\/kits\/\d+\/state/.test( request.url() ) ) {
				asked.push( request.url() );
			}
		} );
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( '#cbuild-heading' ) ).toBeFocused();
		let presses = 0;
		while ( presses < 8 ) {
			await tab( page );
			presses++;
			const at =
				( await page
					.locator( 'input[type="radio"][name="cbuild[deck]"]:focus' )
					.count() ) > 0;
			if ( at ) {
				break;
			}
		}
		await expect(
			page.locator( 'input[type="radio"][name="cbuild[deck]"]:focus' ),
			`a deck card within eight presses (took ${ presses })`
		).toHaveCount( 1 );
		expect( asked, 'the skip link asks the state route nothing' ).toEqual(
			[]
		);
	} );

	test( 'builds a board from a blank page and places its order (Accessibility: a keyboard-only build)', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		const reach = async ( target: Locator, limit = 300 ) => {
			for ( let i = 0; i < limit; i++ ) {
				// A form sent without a script loads the next page; Tab waits for it, as a shopper would.
				await page.waitForLoadState( 'load' );
				const there = await target
					.evaluateAll( ( found ) =>
						found.some(
							( element ) =>
								element === element.ownerDocument.activeElement
						)
					)
					.catch( () => false );
				if ( there ) {
					return;
				}
				await tab( page );
			}
			throw new Error( `Tab never reached ${ String( target ) }.` );
		};
		const press = async ( target: Locator, key = 'Enter' ) => {
			await reach( target );
			await page.keyboard.press( key );
		};

		await page.goto( fixture().page );
		await expect( heading( page ) ).toHaveText(
			'Step 1 of 7: Choose your deck'
		);
		// The width first (D-241), as a button of the step's form.
		const width = page.locator( '.cbuild-width__option' ).first();
		await press( width );
		await expect(
			page.locator( '.cbuild-width__option' ).first()
		).toHaveAttribute( 'aria-pressed', 'true' );
		// The question folds at the press (D-356); the decks are drawn once its answer is in and the mark is gone.
		await expect( page.locator( '.cbuild[data-folded]' ) ).toHaveCount( 0 );
		const decks = page.getByRole( 'radio', {
			name: /^Choose Builder test deck/,
		} );
		await press( decks, 'Space' );
		await expect( decks.and( page.locator( ':checked' ) ) ).toHaveCount(
			1
		);

		const builder = page.locator( '.cbuild' );
		if ( javaScriptEnabled ) {
			// After a pick, the status says the build and its total, once (spec: Keyboard and screen readers).
			await expect( builder.locator( '.cbuild__status' ) ).toHaveText(
				/^The build so far: Deck: Builder test deck.*\. Total: .+\.$/
			);
		}
		for ( let step = 0; step < 12; step++ ) {
			const now = ( await heading( page ).textContent() ) ?? '';
			if ( now.endsWith( 'Check your build' ) ) {
				break;
			}
			// Nothing is picked for the shopper (D-213): a step with no pick gets one, by Tab into its group and
			// Space on the card that takes focus. An optional slot starts on its "No" choice, which counts.
			const choices = builder.locator(
				'form.cbuild-step input[type="radio"]:not([disabled])'
			);
			if (
				( await choices.count() ) > 0 &&
				( await choices.and( page.locator( ':checked' ) ).count() ) ===
					0
			) {
				// With the script, the pick's answer drawn, by the builder's word: `aria-busy` read at once was still
				// the watch's "false" from before the press (TEST-3, D-3201).
				if ( javaScriptEnabled ) {
					await answerDrawn( page, () => press( choices, 'Space' ) );
				} else {
					await press( choices, 'Space' );
				}
				await expect(
					choices.and( page.locator( ':checked' ) )
				).toHaveCount( 1 );
			}
			await press( builder.getByRole( 'button', { name: /^Next: / } ) );
			await expect( heading( page ) ).not.toHaveText( now );
			// With JavaScript the builder moves focus to the new step's heading once it has drawn it (D-149). Tab
			// before that starts from the Next just pressed, which the phone bar keeps, and Enter then lands on the
			// heading as focus moves (CI run 43549190222, webkit-phone).
			if ( javaScriptEnabled ) {
				await expect( heading( page ) ).toBeFocused();
			}
			// Spec, The picture: "a written description of the build", after every change (spec review of milestone
			// 7, should-fix, owed from milestone 6): the deck chosen first is in it at every step. A step is read from
			// its heading, so the status says nothing then (D-149); it spoke after the pick, above.
			await expect(
				builder.locator( '.cbuild-picture__description' )
			).toHaveText( /^The build so far: Deck: Builder test deck.*\.$/ );
		}
		await expect( heading( page ) ).toHaveText( /: Check your build$/ );

		await press( builder.getByRole( 'button', { name: 'Add to cart' } ) );
		if ( test.info().project.name !== 'no-js' ) {
			// A shopper waits for the confirmation before moving on; the add's notice then has focus, so the next Tab
			// reaches its link. Tabbing on during the request walks focus out of the builder, where the add leaves it.
			await expect(
				builder.locator( '.cbuild-review__added' )
			).toBeFocused();
			// Then straight on to View cart, as a shopper would: the add keeps the cart before it answers, so the cart page
			// holds the build however soon it is asked for (#51, #108).
		}
		await press(
			// The builder's own link with a script; without one, WooCommerce's notice over the page has it.
			page.getByRole( 'link', { name: /^View cart/ } )
		);
		await expect( page ).toHaveURL( /cart-test-classic-cart/ );
		// By its class: its words are WooCommerce's, in the shop's language.
		await press( page.locator( 'a.checkout-button' ) );
		await expect( page ).toHaveURL( /cart-test-classic-checkout/ );

		for ( const [ field, value ] of Object.entries( billing( 2 ) ) ) {
			// WooCommerce covers the form while it works the totals out again; a shopper waits for it.
			await expect(
				page.locator( '.woocommerce-checkout .blockUI' )
			).toHaveCount( 0 );
			const input = page.locator( `#${ field }` );
			await reach( input );
			await expect( input ).toBeFocused();
			// At a person's pace: selectWoo opens the country's list a moment after Tab passes it, and at machine speed
			// the keys land in its search instead.
			await page.keyboard.type( value, { delay: 30 } );
			await expect( input ).toHaveValue( value );
		}
		await expect(
			page.locator( '.woocommerce-checkout .blockUI' )
		).toHaveCount( 0 );
		const cheque = page.locator( '#payment_method_cheque' );
		if ( ! ( await cheque.isChecked() ) ) {
			await press( cheque, 'Space' );
		}
		await press( page.locator( '#place_order' ) );

		await orderReceived( page );
		await expect(
			page.locator( '.woocommerce-table--order-details' )
		).toContainText( 'Builder test kit' );
	} );
} );

test.describe( 'Every control a name of its own (P11)', () => {
	for ( const [ width, height ] of [
		[ 390, 700 ],
		[ 1280, 800 ],
	] as const ) {
		test( `at ${ width } pixels, on a step and at the review`, async ( {
			page,
		} ) => {
			await page.setViewportSize( { width, height } );
			await page.goto( fixture().page );
			const names = () =>
				page
					.locator( '.cbuild' )
					.getByRole( 'button' )
					.evaluateAll( ( buttons ) =>
						buttons
							.filter(
								( button ) =>
									( button as HTMLElement ).getClientRects()
										.length > 0
							)
							.map( ( button ) =>
								(
									button.getAttribute( 'aria-label' ) ??
									button.textContent ??
									''
								).trim()
							)
					);
			const twice = ( list: string[] ) =>
				list.filter( ( name, at ) => list.indexOf( name ) !== at );
			expect( twice( await names() ) ).toEqual( [] );
			await page
				.locator( '.cbuild-presets' )
				.getByRole( 'button', { name: 'Start from Street' } )
				.click();
			await expect( heading( page ) ).toHaveText(
				'Step 7 of 7: Check your build'
			);
			expect( twice( await names() ) ).toEqual( [] );
			await expect(
				page.getByRole( 'button', { name: 'Add to cart' } )
			).toHaveCount( 1 );
		} );
	}
} );

/**
 * #80 (Cowork's 1.0.0 F1): a mouse press that goes down while the builder hydrates and comes up after. Hydration takes
 * the pressed control out of the page and puts it back, and a browser drops the click of a press whose element left the
 * page between down and up. Each yield of the runtime is slowed here, so hydration is still under way when the press
 * goes down, as it is for some 100 ms on a real page in WebKit (D-296).
 */
test.describe( 'A mouse press held while the builder hydrates', () => {
	const cases: Array< [ string, string, string ] > = [
		[ 'a width', '', '.cbuild-width__option' ],
		[
			'a deck card',
			'?cbuild%5B_width%5D=8in&cbuild%5B_on%5D=deck',
			'.cbuild-card:not(.cbuild-card--sold-out) label.cbuild-card__body[for]',
		],
		[ 'a ready build', '', '.cbuild-presets button' ],
	];
	for ( const [ name, query, selector ] of cases ) {
		test( `goes through on ${ name }`, async ( { context }, info ) => {
			test.skip(
				! info.project.name.endsWith( '-desktop' ),
				"A mouse on a desktop: a finger's tap is not affected, and a phone's layout settles under the press."
			);
			// A page of the context's own: the fixture's page waits for the ready mark after each load, and this press
			// must go down before it.
			const page = await context.newPage();
			// Every control in view unscrolled, so the press lands where the test measured it.
			await page.setViewportSize( { width: 1440, height: 1800 } );
			await page.addInitScript( () => {
				Object.defineProperty( window, 'scheduler', {
					value: {
						yield: () =>
							// Fixed wait: a scheduler.yield that gives its turn back after 150 ms, as a busy main thread does; the span is the case.
							new Promise( ( done ) => setTimeout( done, 150 ) ),
					},
				} );
			} );
			const moves = movesFrom( page );
			await page.goto( fixture().page + query, {
				waitUntil: 'domcontentloaded',
			} );
			const control = page.locator( selector ).first();
			await control.waitFor();
			const box = await control.boundingBox();
			expect( box ).not.toBeNull();
			expect(
				await page.locator( '.cbuild[data-ready]' ).count(),
				'pressed before the builder is hydrated'
			).toBe( 0 );
			await page.mouse.move(
				( box?.x ?? 0 ) + ( box?.width ?? 0 ) / 2,
				( box?.y ?? 0 ) + ( box?.height ?? 0 ) / 2
			);
			moves.start();
			await page.mouse.down();
			await upOnceReady( page, moves );
		} );
	}
} );

/**
 * #120 (Cowork's 1.1.0 F22): a mouse press that goes down before the store's script has run, so before its press
 * listener, and comes up after the ready mark. The script is held back 500 ms, and until the press, so the press lands
 * while the page is the server's alone; hydration then takes the pressed control out and puts it back, as in #80.
 */
test.describe( "A mouse press that starts before the builder's script runs", () => {
	test( 'goes through on a width', async ( { context }, info ) => {
		test.skip(
			! info.project.name.endsWith( '-desktop' ),
			"A mouse on a desktop: a finger's tap is not affected, and a phone's layout settles under the press."
		);
		// A page of the context's own: the fixture's page waits for the ready mark after each load.
		const page = await context.newPage();
		await page.setViewportSize( { width: 1440, height: 1800 } );
		let down: () => void = () => undefined;
		const pressing = new Promise< void >( ( done ) => {
			down = done;
		} );
		let served = false;
		await page.route( /\/build\/builder\/view\.js/, async ( route ) => {
			await Promise.all( [
				pressing,
				// Fixed wait: the view script is held 500 ms unless the press comes first; the span is the case.
				new Promise( ( done ) => setTimeout( done, 500 ) ),
			] );
			served = true;
			await route.continue();
		} );
		const moves = movesFrom( page );
		await page.goto( fixture().page, { waitUntil: 'commit' } );
		const control = page.locator( '.cbuild-width__option' ).first();
		await control.waitFor();
		const box = await control.boundingBox();
		expect( box ).not.toBeNull();
		await page.mouse.move(
			( box?.x ?? 0 ) + ( box?.width ?? 0 ) / 2,
			( box?.y ?? 0 ) + ( box?.height ?? 0 ) / 2
		);
		moves.start();
		await page.mouse.down();
		expect( served, "pressed before the store's script came" ).toBe(
			false
		);
		down();
		await upOnceReady( page, moves );
	} );
} );

test.describe( "The panel's own scroll while the builder hydrates (#94)", () => {
	test( 'stays where the shopper put it', async ( { context }, info ) => {
		test.skip(
			! info.project.name.endsWith( '-desktop' ),
			'The panel scrolls inside itself on a desktop; on a tablet or a phone the page scrolls.'
		);
		// A page of the context's own: the fixture's page waits for the ready mark after each load, and this scroll
		// must come before it.
		const page = await context.newPage();
		// A window short enough that the panel scrolls.
		await page.setViewportSize( { width: 1280, height: 720 } );
		await page.addInitScript( () => {
			Object.defineProperty( window, 'scheduler', {
				value: {
					yield: () =>
						// Fixed wait: a scheduler.yield that gives its turn back after 150 ms, as a busy main thread does; the span is the case.
						new Promise( ( done ) => setTimeout( done, 150 ) ),
				},
			} );
		} );
		await page.goto( fixture().page, { waitUntil: 'domcontentloaded' } );
		const body = page.locator( '.cbuild__body' );
		await body.waitFor();
		const scrolled = await body.evaluate( ( element ) => {
			element.scrollTop = element.scrollHeight;
			return element.scrollTop;
		} );
		expect(
			await page.locator( '.cbuild[data-ready]' ).count(),
			'scrolled before the builder is hydrated'
		).toBe( 0 );
		expect( scrolled, 'the panel scrolls' ).toBeGreaterThan( 100 );
		await page.locator( '.cbuild[data-ready]' ).waitFor( {
			state: 'attached',
			timeout: 15000,
		} );
		expect(
			await body.evaluate( ( element ) => element.scrollTop ),
			"the panel's scroll after hydration"
		).toBe( scrolled );
		await page.close();
	} );
} );

/**
 * #178: a tap while a step still crosses over. For the view transition's life the browser hit-tests its pictures, not
 * the page: the press lands on the page's root (Chromium, WebKit) or the builder's box (Firefox), and its click goes
 * to the ancestor its press and its release share, so no control had it and the tap was lost in every engine. The
 * crossing is slowed to 3 s, so the tap lands during it however fast the runner is.
 */
test.describe( 'A tap while a step crosses over (#178)', () => {
	test.beforeEach( async ( { page }, info ) => {
		test.skip(
			'no-js' === info.project.name,
			'Without JavaScript a step is a page of its own, and nothing crosses over.'
		);
		await page.goto( fixture().page );
		await ride( page, '8.25″' );
		await choose( page, 'Builder test deck 8.25' );
		await settled( page );
		await expect( page.locator( 'html.cbuild-crossing' ) ).toHaveCount( 0 );
		await page.evaluate( () =>
			document.documentElement.style.setProperty(
				'--cbuild-duration',
				'3000ms'
			)
		);
		await page
			.getByRole( 'button', { name: 'Next: Trucks', exact: true } )
			.click();
		await expect( heading( page ) ).toHaveText( /^Step 2 of 7:/ );
		await expect( page.locator( 'html.cbuild-crossing' ) ).toHaveCount( 1 );
		// The heading is drawn as the transition calls its update, before the new picture is taken: focus comes to it
		// on the frame that takes it, and scrolls the page there. Measured before then, a control is where the scroll
		// moves it from, and the tap misses it (D-760).
		await expect( heading( page ) ).toBeFocused();
	} );

	/**
	 * Taps the middle of an element, with a finger where the project has one, and says the crossing was on then.
	 *
	 * @param page    The page.
	 * @param target  What is tapped.
	 * @param fingers Whether the project has a touch screen.
	 */
	async function tap( page: Page, target: Locator, fingers: boolean ) {
		const box = await target.boundingBox();
		expect( box ).not.toBeNull();
		const x = ( box?.x ?? 0 ) + ( box?.width ?? 0 ) / 2;
		const y = ( box?.y ?? 0 ) + ( box?.height ?? 0 ) / 2;
		expect(
			await page.locator( 'html.cbuild-crossing' ).count(),
			'tapped while the step crosses over'
		).toBe( 1 );
		await ( fingers
			? page.touchscreen.tap( x, y )
			: page.mouse.click( x, y ) );
	}

	test( 'takes Back', async ( { page }, info ) => {
		await tap(
			page,
			page.locator( '.cbuild-bar__back' ).filter( { visible: true } ),
			true === info.project.use.hasTouch
		);
		await expect( heading( page ) ).toHaveText( /^Step 1 of 7:/ );
	} );

	test( "takes a card's pick", async ( { page }, info ) => {
		const card = page
			.locator(
				'.cbuild-card:not(.cbuild-card--sold-out) label.cbuild-card__body[for]'
			)
			.first();
		const radio = await card.getAttribute( 'for' );
		await tap( page, card, true === info.project.use.hasTouch );
		await expect( page.locator( `[id="${ radio }"]` ) ).toBeChecked();
	} );
} );
