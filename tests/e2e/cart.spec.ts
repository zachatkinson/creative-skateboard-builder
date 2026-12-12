import { readFileSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import {
	test,
	expect,
	answered,
	builderReady,
	Page,
	type Locator,
	SITE,
} from './support/test';
import { axe } from './support/axe';
import { wp } from './support/cli';

/**
 * Milestone 5: a build in the three carts (spec: Cart, checkout and orders, Showing it). The builder that sends a
 * build arrives in milestone 6, so each test adds the fixture's build through the Store API, as the builder will,
 * with the browser's own session.
 */

interface Fixture {
	kit: number;
	picks: Record< string, number >;
}

const fixture = (): Fixture =>
	JSON.parse(
		readFileSync(
			path.join( process.cwd(), 'tmp', 'e2e-cart.json' ),
			'utf8'
		)
	);

/**
 * Adds the fixture's build to the browser's cart through the Store API.
 *
 * @param page     The page, for its session.
 * @param quantity How many of the build.
 */
async function add( page: Page, quantity = 1 ) {
	const { kit, picks } = fixture();
	const cart = await page.request.get( '/wp-json/wc/store/v1/cart' );
	const answer = await page.request.post(
		'/wp-json/wc/store/v1/cart/add-item',
		{
			headers: { Nonce: cart.headers().nonce ?? '' },
			data: { id: kit, quantity, cbuild: { picks } },
		}
	);
	expect( answer.status(), await answer.text() ).toBe( 201 );
}

/**
 * Adds a build to the browser's cart through the Store API with some of its parts swapped for others.
 *
 * @param page  The page, for its session.
 * @param picks The parts in place of the fixture's, by slot.
 */
async function addWith( page: Page, picks: Record< string, number > ) {
	const { kit, picks: fixed } = fixture();
	const cart = await page.request.get( '/wp-json/wc/store/v1/cart' );
	const answer = await page.request.post(
		'/wp-json/wc/store/v1/cart/add-item',
		{
			headers: { Nonce: cart.headers().nonce ?? '' },
			data: {
				id: kit,
				quantity: 1,
				cbuild: { picks: { ...fixed, ...picks } },
			},
		}
	);
	expect( answer.status(), await answer.text() ).toBe( 201 );
}

/**
 * Runs PHP in the browser site, the plugin loaded, and gives what it echoes.
 *
 * @param code The PHP.
 */
function php( code: string ): string {
	// A file per worker: two workers writing one file could each run the other's code.
	const name = `e2e-cart-eval-${ process.pid }.php`;
	writeFileSync(
		path.join( process.cwd(), 'tmp', name ),
		`<?php\n${ code }\n`
	);
	return wp(
		`eval-file wp-content/plugins/creative-skateboard-builder/tmp/${ name }`
	).trim();
}

/**
 * A part of this test's own, a copy of the fixture's part in a slot under another name, so changing it changes no
 * other test's build. Gives its ID.
 *
 * @param slot The slot.
 * @param name Its name.
 */
function ownPart( slot: string, name: string ): number {
	const from = fixture().picks[ slot ];
	return Number(
		php(
			`$f = wc_get_product( ${ from } ); $p = new WC_Product_Simple(); $p->set_name( '${ name }' ); $p->set_regular_price( $f->get_regular_price() ); $p->set_status( 'publish' ); $p->set_category_ids( $f->get_category_ids() ); $p->update_meta_data( '_cbuild_specs', $f->get_meta( '_cbuild_specs' ) ); $p->save(); CreativeBranding\\SkateboardBuilder\\Plugin::container()->get( CreativeBranding\\SkateboardBuilder\\Service\\SpecIndexer::class )->index( $p->get_id() ); echo $p->get_id();`
		)
	);
}

/**
 * Changes a part as the shop would, and indexes it again.
 *
 * @param id   The part.
 * @param code PHP that changes `$p`.
 */
function change( id: number, code: string ): void {
	php(
		`$p = wc_get_product( ${ id } ); ${ code } $p->save(); CreativeBranding\\SkateboardBuilder\\Plugin::container()->get( CreativeBranding\\SkateboardBuilder\\Service\\SpecIndexer::class )->index( $p->get_id() );`
	);
}

const JS_OFF = 'no-js';

/**
 * A kit's line has Edit build, which opens its builder at the review with the build it replaces (D-157); a part's
 * line has none.
 *
 * @param kit  The kit's line.
 * @param part One of its parts' lines.
 */
async function editable( kit: Locator, part: Locator ) {
	const edit = kit.getByRole( 'link', { name: 'Edit build' } );
	await expect( edit ).toHaveCount( 1 );
	const href = new URL( ( await edit.getAttribute( 'href' ) ) ?? '' );
	expect( href.searchParams.get( 'cbuild[step]' ) ).toBe( 'review' );
	expect( href.searchParams.get( 'cbuild[_replace]' ) ).toMatch(
		/^[a-f0-9-]{36}$/
	);
	await expect(
		part.getByRole( 'link', { name: 'Edit build' } )
	).toHaveCount( 0 );
}

test.describe( 'A build in the Cart block', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name === JS_OFF,
			'The Cart block is drawn by its script.'
		);
	} );

	test( 'is grouped under its kit, and its parts are locked', async ( {
		page,
	} ) => {
		await page.goto( '/cart/' );
		await add( page );
		await page.goto( '/cart/' );

		const rows = page.locator( '.wc-block-cart-items__row' );
		await expect( rows ).toHaveCount( 7 );
		const kit = page.locator( '.wc-block-cart-items__row.cbuild-kit' );
		const parts = page.locator( '.wc-block-cart-items__row.cbuild-part' );
		await expect( kit ).toHaveCount( 1 );
		await expect( parts ).toHaveCount( 6 );
		await expect( rows.first() ).toHaveClass( /cbuild-kit/ );

		const trucks = parts.filter( { hasText: 'Cart test trucks' } );
		await expect(
			trucks.locator( '.wc-block-components-product-name' )
		).toHaveText( 'Trucks: Cart test trucks' );
		await expect(
			trucks.locator( '.wc-block-cart-item__remove-link' )
		).toHaveCount( 0 );
		// The Cart block shows a locked line's quantity as a number in a field nobody can change.
		await expect(
			trucks.locator( '.wc-block-components-quantity-selector__input' )
		).not.toBeEditable();
		await expect(
			trucks.locator( '.wc-block-components-quantity-selector__input' )
		).toHaveValue( '2' );
		await expect(
			trucks.locator( '.wc-block-components-quantity-selector__button' )
		).toHaveCount( 0 );
		// The name says the slot, so "Part of" does not say it again (Cowork minor 11).
		await expect( trucks.locator( '.cbuild-part' ) ).toHaveText(
			'Cart test kit',
			{ useInnerText: true }
		);
		// The kit's line says what its amount is, with no bare price beside the board's name, and Edit build has
		// no label before it (Cowork should-fix 3, minor 12).
		await expect( kit.locator( '.cbuild-assembly' ) ).toBeVisible();
		await expect( kit ).toContainText( /Assembly: (free|not added|\$\d)/ );
		await expect(
			kit.locator( '.wc-block-cart-item__total' )
		).toBeHidden();
		await expect(
			kit.locator( '.wc-block-cart-item__prices' )
		).toBeHidden();
		await expect( kit ).not.toContainText( 'Build:' );
		// The part is indented under its kit, on whichever side the language starts.
		const indent = ( row: typeof kit ) =>
			row.locator( '> :first-child' ).evaluate( ( cell ) => {
				const style = getComputedStyle( cell );
				return (
					parseFloat( style.paddingInlineStart ) +
					parseFloat( style.borderInlineStartWidth )
				);
			} );
		expect( await indent( trucks ) ).toBeGreaterThan( await indent( kit ) );
		await editable( kit, trucks );
		await axe( page, 'a build in the Cart block', '.wc-block-cart-items' );

		// The kit's line has the one quantity and the one remove link, and takes the build with it.
		await expect(
			kit.locator( '.wc-block-components-quantity-selector__input' )
		).toBeEditable();
		await kit.locator( '.wc-block-cart-item__remove-link' ).click();
		await expect( rows ).toHaveCount( 0 );
		// Claude in Cowork's recheck, N5: the block said each part was removed, and nothing of the build. One notice
		// now names the kit.
		const notices = page.locator( '.wc-block-components-notice-snackbar' );
		await expect( notices ).toHaveText( [
			'Cart test kit was removed from your cart.',
		] );
		await page.waitForTimeout( 500 );
		await expect( notices, 'and none comes after it' ).toHaveCount( 1 );
	} );

	// Cowork's 1.7.0 review, F2 (#240, D-2007): a build the shop changed after it was carted said only WooCommerce's
	// "Please remove it" of a part's line with no remove button, or only the last of the builder's lines. The block
	// now shows the builder's one notice: the kit, Edit build or remove it, and the part that changed.
	for ( const [ title, slot, label, said, shopChange ] of [
		[
			'a part sold out',
			'wheels',
			'Wheels',
			'is sold out. Choose another part.',
			"$p->set_stock_status( 'outofstock' );",
		],
		[
			'a part that no longer fits',
			'trucks',
			'Trucks',
			'does not fit the rest of the build. Choose another part, or change the parts it does not fit.',
			"$p->update_meta_data( '_cbuild_specs', array( 'deck_min' => '9.0000', 'deck_max' => '9.5000' ) + (array) $p->get_meta( '_cbuild_specs' ) );",
		],
	] as const ) {
		test( `says what to do of a build with ${ title }, in the builder's words`, async ( {
			page,
		} ) => {
			const name = `Cart test ${ slot } ${ process.pid } ${ Date.now() }`;
			const part = ownPart( slot, name );
			try {
				await page.goto( '/cart/' );
				await addWith( page, { [ slot ]: part } );
				change( part, shopChange );
				await page.goto( '/cart/' );

				const notice = page.locator(
					'.wc-block-components-notice-banner.is-error'
				);
				await expect( notice ).toHaveCount( 1 );
				await expect( notice ).toContainText(
					/cannot be bought as it is now\. Use Edit build to change it, or remove it to check out\./
				);
				// Each part is named, sold out or no longer fitting (F1, #239, D-2006).
				await expect( notice ).toContainText(
					`${ label }: ${ name } ${ said }`
				);
				await expect( notice ).not.toContainText( 'Please remove it' );
				// The ways on it names are on the kit's line: Edit build, and remove.
				const kit = page.locator(
					'.wc-block-cart-items__row.cbuild-kit'
				);
				await expect(
					kit.getByRole( 'link', { name: 'Edit build' } )
				).toHaveCount( 1 );
				await expect(
					kit.locator( '.wc-block-cart-item__remove-link' )
				).toBeVisible();
				await axe(
					page,
					`the Cart block's notice of ${ title }`,
					'.wc-block-cart'
				);
			} finally {
				php( `wc_get_product( ${ part } )->delete( true );` );
			}
		} );
	}

	// Cowork's review, blocker 1: on the demo the Cart block drew before the plugin's script had registered its
	// filters, and nothing drew it again, so no build was grouped. Here the script is held back, as a slow or
	// uncached one would be, and the block's first drawing is read once, with no waiting for a later one.
	test( "is grouped on its first drawing under Kadence, the plugin's script before the block's", async ( {
		page,
		context,
		baseURL,
	} ) => {
		await context.addCookies( [
			{
				name: 'cbuild_e2e_theme',
				value: 'kadence',
				url: baseURL || SITE,
			},
		] );
		await page.goto( '/cart/' );
		await add( page );
		await page.route( /\/build\/cart\/lines\.js/, async ( route ) => {
			await new Promise( ( done ) => setTimeout( done, 1500 ) );
			await route.continue();
		} );
		await page.goto( '/cart/' );

		const order = await page.evaluate( () =>
			[ ...document.querySelectorAll( 'script[id]' ) ].map(
				( script ) => script.id
			)
		);
		expect( order ).toContain( 'cbuild-cart-js' );
		expect( order.indexOf( 'cbuild-cart-js' ) ).toBeLessThan(
			order.indexOf( 'wc-cart-block-frontend-js' )
		);

		await expect( page.locator( '.wc-block-cart-items__row' ) ).toHaveCount(
			7
		);
		expect(
			await page.evaluate( () => ( {
				kits: document.querySelectorAll(
					'.wc-block-cart-items__row.cbuild-kit'
				).length,
				parts: document.querySelectorAll(
					'.wc-block-cart-items__row.cbuild-part'
				).length,
				removes: document.querySelectorAll(
					'.wc-block-cart-item__remove-link'
				).length,
			} ) )
		).toEqual( { kits: 1, parts: 6, removes: 1 } );
	} );
} );

test.describe( 'A build in the Mini-Cart', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name === JS_OFF,
			'The Mini-Cart is drawn by its script.'
		);
	} );

	test( 'shows after an add, with its first read of the cart held back', async ( {
		page,
	} ) => {
		// As Skatehouse's own test does: the Mini-Cart's first read of the cart after the add takes six seconds.
		let hold = false;
		let held = 0;
		await page.route( /\/wc\/store\/v1\/cart(\?|$)/, async ( route ) => {
			if ( hold && route.request().method() === 'GET' ) {
				hold = false;
				held++;
				await new Promise( ( done ) => setTimeout( done, 6000 ) );
			}
			await route.continue();
		} );
		// A build is already in the cart, as on any page a shopper comes to from the builder: the page is drawn with
		// the styles a build's lines go by. A second is then added without leaving the page.
		await add( page );
		await page.goto( '/cart-test-mini-cart/' );
		const badge = page.locator( 'main .wc-block-mini-cart__badge' );
		await expect( badge ).toHaveText( '1', { timeout: 20_000 } );
		await add( page );
		hold = true;
		// What the builder sends after an add (spec: Compatibility, the Mini-Cart), and the count follows it: one per
		// build (D-009). The page's count is drawn by the server, so it says nothing of whether the Mini-Cart's
		// script has started listening yet: the event is sent until it is heard. In the builder a shopper's own
		// click comes long after. The one read it asks for is held, and the wait inside is longer than the hold.
		await expect( async () => {
			await page.evaluate( () =>
				document.body.dispatchEvent(
					new CustomEvent( 'wc-blocks_added_to_cart', {
						bubbles: true,
						cancelable: true,
					} )
				)
			);
			await expect( badge ).toHaveText( '2', { timeout: 9000 } );
		} ).toPass( { timeout: 40_000 } );
		expect( held, 'the read the event asked for was the one held' ).toBe(
			1
		);
		// Whether the drawer opens by itself on an add is the block's setting, and off by default: the shopper opens it.
		await page.locator( 'main .wc-block-mini-cart__button' ).click();
		const drawer = page.locator( '.wc-block-mini-cart__drawer' );
		const rows = drawer.locator( '.wc-block-cart-items__row' );
		await expect( rows ).toHaveCount( 14 );
		await expect( rows.first() ).toBeVisible();

		// No line filter runs here (D-010): the part's item data carries the class, and the styles indent by it.
		const parts = drawer.locator(
			'.wc-block-cart-items__row:has(.cbuild-part)'
		);
		await expect( parts ).toHaveCount( 12 );
		const trucks = parts.filter( { hasText: 'Cart test trucks' } ).first();
		// No line filter runs here, so the part's name does not say its slot and "Part of" does (Cowork minor 11).
		await expect( trucks.locator( '.cbuild-part' ) ).toHaveText(
			'Cart test kit (Trucks)',
			{ useInnerText: true }
		);
		const kit = rows.filter( { hasText: 'Cart test kit' } ).first();
		// The kit's line says what its amount is, with no bare price beside the board's name (Cowork should-fix 3).
		// The one shown: the line's data also has the entry a classic cart prints, which the blocks hide (D-180).
		await expect(
			kit.locator( '.cbuild-assembly' ).filter( { visible: true } )
		).toHaveCount( 1 );
		await expect(
			kit.locator( '.cbuild-edit' ).filter( { visible: true } )
		).toHaveCount( 1 );
		await expect(
			kit.locator( '.wc-block-cart-item__total' )
		).toBeHidden();
		await expect(
			kit.locator( '.wc-block-cart-item__prices' )
		).toBeHidden();
		const indent = ( row: typeof kit ) =>
			row.locator( '> :first-child' ).evaluate( ( cell ) => {
				const style = getComputedStyle( cell );
				return (
					parseFloat( style.paddingInlineStart ) +
					parseFloat( style.borderInlineStartWidth )
				);
			} );
		expect( await indent( trucks ) ).toBeGreaterThan( await indent( kit ) );
		await editable( kit, trucks );
		// A part's quantity is a number nobody can change: its buttons are hidden and its field is locked
		// (src/Blocks/BlockTypes/MiniCartProductsTableBlock.php:179, :191 and :200).
		await expect(
			trucks.locator( '.wc-block-components-quantity-selector__button' )
		).toHaveCount( 2 );
		for ( const button of await trucks
			.locator( '.wc-block-components-quantity-selector__button' )
			.all() ) {
			await expect( button ).toBeHidden();
		}
		await expect(
			trucks.locator( '.wc-block-components-quantity-selector__input' )
		).not.toBeEditable();

		await axe(
			page,
			'a build in the Mini-Cart',
			'.wc-block-mini-cart__drawer .wc-block-cart-items'
		);

		// A part keeps its remove link here, and removing it removes its build and leaves the other whole.
		await trucks.locator( '.wc-block-cart-item__remove-link' ).click();
		await expect( rows ).toHaveCount( 7 );
		await expect( badge ).toHaveText( '1' );
	} );
} );

test.describe( 'A build in a classic cart and checkout', () => {
	test.beforeEach( async ( { context, baseURL } ) => {
		await context.addCookies( [
			{
				name: 'cbuild_e2e_classic',
				value: '1',
				url: baseURL || SITE,
			},
		] );
	} );

	test( 'is grouped and locked, and is placed as an order with an offline method', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto( '/cart-test-classic-cart/' );
		await add( page );
		await page.goto( '/cart-test-classic-cart/' );

		const rows = page.locator( 'tr.woocommerce-cart-form__cart-item' );
		await expect( rows ).toHaveCount( 7 );
		await expect( rows.first() ).toHaveClass( /cbuild-kit/ );
		const parts = page.locator(
			'tr.woocommerce-cart-form__cart-item.cbuild-part'
		);
		await expect( parts ).toHaveCount( 6 );
		const trucks = parts.filter( { hasText: 'Cart test trucks' } );
		await expect( trucks.locator( 'td.product-name a' ) ).toHaveText(
			'Cart test trucks'
		);
		await expect( trucks.locator( 'td.product-name' ) ).toContainText(
			'Trucks: Cart test trucks'
		);
		await expect( trucks.locator( 'a.remove' ) ).toHaveCount( 0 );
		await expect( trucks.locator( 'input.qty' ) ).toHaveCount( 0 );
		await expect( trucks.locator( '.cbuild-quantity' ) ).toHaveText( '2' );
		// The part is indented under its kit, here and in the checkout's table.
		const indent = ( cell: ReturnType< Page[ 'locator' ] > ) =>
			cell.evaluate( ( td ) => {
				const style = getComputedStyle( td );
				return (
					parseFloat( style.paddingInlineStart ) +
					parseFloat( style.borderInlineStartWidth )
				);
			} );
		expect(
			await indent( trucks.locator( 'td.product-name' ) )
		).toBeGreaterThan(
			await indent( rows.first().locator( 'td.product-name' ) )
		);
		await expect( rows.first().locator( 'a.remove' ) ).toHaveCount( 1 );
		await expect( rows.first().locator( 'input.qty' ) ).toHaveCount( 1 );
		await editable( rows.first(), trucks );
		// The server draws the same table with scripts off; axe is a script, so it reads it where one runs.
		if ( javaScriptEnabled ) {
			await axe(
				page,
				'a build in a classic cart',
				'.woocommerce-cart-form'
			);
		}

		// With its script on, the checkout draws its table again once it has asked the server for the totals. Heard
		// from before the page is asked for, so the answer cannot come first (issue #35).
		const redrawn = javaScriptEnabled
			? page.waitForResponse( /wc-ajax=update_order_review/ )
			: Promise.resolve( null );
		await page.goto( '/cart-test-classic-checkout/' );
		await redrawn;
		// And WooCommerce lifts the cover it laid over the table once the new one is in place.
		await expect(
			page.locator( '.woocommerce-checkout .blockUI' )
		).toHaveCount( 0 );
		await expect(
			page.locator(
				'.woocommerce-checkout-review-order-table tr.cbuild-part'
			)
		).toHaveCount( 6 );
		const review = page.locator(
			'.woocommerce-checkout-review-order-table tbody tr'
		);
		expect(
			await indent(
				review
					.filter( { hasText: 'Cart test trucks' } )
					.locator( 'td.product-name' )
			)
		).toBeGreaterThan(
			await indent( review.first().locator( 'td.product-name' ) )
		);
		// The server draws the same table with scripts off; axe is a script, so it reads it where one runs.
		if ( javaScriptEnabled ) {
			await axe(
				page,
				'a build in the classic checkout',
				'.woocommerce-checkout-review-order-table'
			);
		}
		for ( const [ field, value ] of Object.entries( {
			billing_first_name: 'Sam',
			billing_last_name: 'Shopper',
			billing_address_1: '1 Test Street',
			billing_city: 'Testville',
			billing_postcode: '90210',
			billing_phone: '5550100',
			billing_email: 'shopper+1@example.com',
		} ) ) {
			await page.locator( `#${ field }` ).fill( value );
		}
		await page.locator( '#payment_method_cheque' ).check( { force: true } );
		await page.locator( '#place_order' ).click();

		await page.waitForURL( /order-received/ );
		const order = page.locator( '.woocommerce-table--order-details' );
		await expect( order ).toContainText( 'Trucks: Cart test trucks' );
		// Claude in Cowork's recheck, N2 and N4: the kit's line says its assembly once, in its total, and does not
		// list its parts again above their own lines.
		const kit = order
			.locator( 'tr' )
			.filter( { hasText: 'Cart test kit' } )
			.first();
		await expect( kit ).toContainText( /Assembly: (free|not added|\$)/ );
		expect( ( await kit.innerText() ).match( /Assembly/g ) ).toHaveLength(
			1
		);
		await expect( order ).not.toContainText( 'Cart test deck × 1, Trucks' );
	} );

	test( "Edit build reopens the builder at the review, and its add takes the build's place", async ( {
		page,
		javaScriptEnabled,
	} ) => {
		await page.goto( '/cart-test-classic-cart/' );
		await add( page );
		await page.goto( '/cart-test-classic-cart/' );
		// The build in the cart, by the identifier Edit build's link asks to replace (ALL-M-1, D-3004).
		const held = async () =>
			new URL(
				( await page
					.locator( 'tr.cbuild-kit' )
					.getByRole( 'link', { name: 'Edit build' } )
					.getAttribute( 'href' ) ) ?? ''
			).searchParams.get( 'cbuild[_replace]' );
		const before = await held();
		expect( before ).toMatch( /^[a-f0-9-]{36}$/ );
		await page
			.locator( 'tr.cbuild-kit' )
			.getByRole( 'link', { name: 'Edit build' } )
			.click();
		await expect( page.locator( 'h2.cbuild__heading' ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		// The heading is the server's: Save changes waits for the store, as a shopper sees the page settle (D-296).
		await builderReady( page );
		const review = page.locator( '.cbuild-review' );
		await expect(
			review.locator( 'input[name="cbuild[replace]"]' )
		).toHaveCount( 1 );
		await expect(
			review.getByLabel( 'Link to this build' )
		).not.toHaveValue( /_replace/ );
		// It says the build in the cart is replaced, and its button saves (Cowork should-fix 7).
		await expect( review ).toContainText(
			'Saving replaces the build in your cart.'
		);
		// The review's own, or the phone bar's where the review's is hidden (P11).
		const save = () =>
			page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Save changes' } )
				.click();
		if ( javaScriptEnabled ) {
			await save();
			await expect(
				page.locator( '.cbuild-review__added' )
			).toBeFocused();
			await expect(
				page.locator( '.cbuild-review__added' )
			).toContainText( 'Your cart has the changed build.' );
		} else {
			// The plain post's own answer: `waitForLoadState( 'load' )` was already true of the review, so the cart
			// was opened with the post still on its way, or cancelled by it.
			await answered( page, save );
		}
		await page.goto( '/cart-test-classic-cart/' );
		await expect( page.locator( 'tr.cbuild-kit' ) ).toHaveCount( 1 );
		await expect(
			page.locator( 'tr.woocommerce-cart-form__cart-item' )
		).toHaveCount( 7 );
		// One build of seven lines was true of the cart before the press too. The build there now is another: the one
		// the save added, with the one it replaced gone (D-157).
		const after = await held();
		expect( after ).toMatch( /^[a-f0-9-]{36}$/ );
		expect( after, 'the build in the cart is the one saved' ).not.toBe(
			before
		);
	} );
} );
