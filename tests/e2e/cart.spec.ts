import { php, phpValue } from './support/php';
import { deleteOrdersPlaced, placeClassic } from './support/checkout';
import { cartFixture } from './support/fixture';
import { withLook } from './support/look';
import {
	test,
	expect,
	answered,
	builderReady,
	Page,
	type Locator,
} from './support/test';
import { axe } from './support/axe';

/**
 * Milestone 5: a build in the three carts (spec: Cart, checkout and orders, Showing it). The builder that sends a
 * build arrives in milestone 6, so each test adds the fixture's build through the Store API, as the builder will,
 * with the browser's own session.
 */

const fixture = cartFixture;

/**
 * Adds the fixture's build to the browser's cart through the Store API. Its first read of the cart starts the
 * browser's session, which the page opened after shows: no page needs opening before it, as the Mini-Cart's test
 * has always added (D-3775).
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
 * Parts of this test's own, copies of the fixture's part in a slot under other names, so changing one changes no other
 * test's build, made in one call (D-3762). Gives their IDs, in the names' order.
 *
 * @param slot  The slot.
 * @param names Their names.
 */
function ownParts( slot: string, names: string[] ): number[] {
	const from = fixture().picks[ slot ];
	return php(
		`$f = wc_get_product( ${ from } ); foreach ( ${ phpValue(
			names
		) } as $name ) { $p = new WC_Product_Simple(); $p->set_name( $name ); $p->set_regular_price( $f->get_regular_price() ); $p->set_status( 'publish' ); $p->set_category_ids( $f->get_category_ids() ); $p->update_meta_data( '_cbuild_specs', $f->get_meta( '_cbuild_specs' ) ); $p->save(); CreativeBranding\\SkateboardBuilder\\Plugin::container()->get( CreativeBranding\\SkateboardBuilder\\Service\\SpecIndexer::class )->index( $p->get_id() ); echo $p->get_id(), "\\n"; }`
	)
		.split( '\n' )
		.map( Number );
}

/**
 * A part of this test's own, as ownParts() makes them. Gives its ID.
 *
 * @param slot The slot.
 * @param name Its name.
 */
function ownPart( slot: string, name: string ): number {
	return ownParts( slot, [ name ] )[ 0 ] ?? 0;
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

/**
 * A part's line under its kit's: the kit's line shows no price of its own, the part is indented under it on whichever
 * side the language starts, and only the kit's line edits the build.
 *
 * @param kit  The kit's line.
 * @param part One of its parts' lines.
 */
async function groupedUnder( kit: Locator, part: Locator ) {
	await expect( kit.locator( '.wc-block-cart-item__total' ) ).toBeHidden();
	await expect( kit.locator( '.wc-block-cart-item__prices' ) ).toBeHidden();
	const indent = ( row: Locator ) =>
		row.locator( '> :first-child' ).evaluate( ( cell ) => {
			const style = getComputedStyle( cell );
			return (
				parseFloat( style.paddingInlineStart ) +
				parseFloat( style.borderInlineStartWidth )
			);
		} );
	expect( await indent( part ) ).toBeGreaterThan( await indent( kit ) );
	await editable( kit, part );
}

/**
 * Two builds of one kit, each kit line's Edit build and remove named by its place among them, as the cart's notices
 * name them (#412, D-3845), so a screen reader's list of links tells them apart. Neither is named alone.
 *
 * @param kits   The two kit lines, in the cart's order.
 * @param remove The selector of a line's remove control.
 */
async function toldApart( kits: Locator, remove: string ) {
	await expect( kits ).toHaveCount( 2 );
	for ( const at of [ 1, 2 ] ) {
		const kit = kits.nth( at - 1 );
		const named = `Cart test kit (${ at } of 2)`;
		await expect( kit.locator( 'a.cbuild-edit' ) ).toHaveAccessibleName(
			`Edit build: ${ named }`
		);
		await expect( kit.locator( remove ) ).toHaveAccessibleName(
			`Remove ${ named } from cart`
		);
	}
}

test.describe( 'A build in the Cart block', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			info.project.name === JS_OFF,
			'The Cart block is drawn by its script.'
		);
	} );

	// #412: two builds of one kit, each kit line's links named apart.
	test( 'names each of two builds of one kit apart, in Edit build and remove', async ( {
		page,
	} ) => {
		await add( page );
		await add( page );
		await page.goto( '/cart/' );
		await toldApart(
			page.locator( '.wc-block-cart-items__row.cbuild-kit' ),
			'.wc-block-cart-item__remove-link'
		);
	} );

	test( 'is grouped under its kit, and its parts are locked', async ( {
		page,
	} ) => {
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
		await groupedUnder( kit, trucks );
		await expect( kit ).not.toContainText( 'Build:' );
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
		// Fixed wait: that no second notice comes is a span with none in it; the block's own answer is in by now.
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

	// Cowork's 1.11.0 review, #362 (D-3701): Edit build fixed a build the cart refused, a part sold out, and Save
	// changes put the fixed build in the cart, yet the builder then showed the old build's refusal. Another refused
	// build in the cart is still said there.
	test( 'Save changes of a build the cart refused says the changed build is in, and no refusal of the old (#362)', async ( {
		page,
	} ) => {
		const name = `Cart test wheels ${ process.pid } ${ Date.now() }`;
		const otherName = `Other test wheels ${ process.pid } ${ Date.now() }`;
		const [ part = 0, other = 0 ] = ownParts( 'wheels', [
			name,
			otherName,
		] );
		const soldOut =
			'$p->set_manage_stock( true ); $p->set_stock_quantity( 0 );';
		try {
			await addWith( page, { wheels: part } );
			change( part, soldOut );
			await page.goto( '/cart/' );
			const kit = page.locator( '.wc-block-cart-items__row.cbuild-kit' );
			await expect(
				page.locator( '.wc-block-components-notice-banner.is-error' )
			).toContainText( `Wheels: ${ name } is sold out.` );
			const edit = new URL(
				( await kit
					.getByRole( 'link', { name: 'Edit build' } )
					.getAttribute( 'href' ) ) ?? ''
			);
			// A second build the cart refuses, which the page that edits the first goes on saying.
			await addWith( page, { wheels: other } );
			change( other, soldOut );
			// The shopper picks other wheels: the fixture's own, in stock.
			edit.searchParams.set(
				'cbuild[wheels]',
				String( fixture().picks.wheels )
			);
			await page.goto( edit.toString() );
			await builderReady( page );
			const review = page.locator( '.cbuild-review' );
			await expect( review ).toContainText(
				'Saving replaces the build in your cart.'
			);
			await page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Save changes' } )
				.click();
			// The note is on the page, hidden, before the click: text alone matches it before the add has answered.
			const added = page.locator( '.cbuild-review__added' );
			await expect( added ).toBeVisible();
			await expect( added ).toContainText(
				'Your cart has the changed build.'
			);
			await expect(
				page.getByText( `Wheels: ${ name } is sold out.` ),
				"the old build's refusal"
			).toHaveCount( 0 );
			// Shown: the text alone also matches the Mini-Cart's, drawn hidden on the page.
			await expect(
				page
					.getByText( `Wheels: ${ otherName } is sold out.` )
					.filter( { visible: true } )
					.first(),
				"the other build's refusal, still said"
			).toBeVisible();
			// Nor on the next page, opened at once: no refusal of the old build waits in the session (#368).
			await page.goto( '/cart/' );
			await expect(
				page.locator( '.wc-block-components-notice-banner.is-error' )
			).toContainText( `Wheels: ${ otherName } is sold out.` );
			await expect(
				page.getByText( `Wheels: ${ name } is sold out.` ),
				"the old build's refusal, on the next page"
			).toHaveCount( 0 );
		} finally {
			php(
				`wc_get_product( ${ part } )->delete( true ); wc_get_product( ${ other } )->delete( true );`
			);
		}
	} );

	// #368: a cart page opened the moment Save changes' request answers holds the changed build. WooCommerce saves
	// the session as the request shuts down, after a route's answer is written; the plugin keeps the cart before the
	// answer (D-3697), so nothing is waited for.
	test( 'a cart page opened the moment Save changes answers shows the changed build (#368)', async ( {
		page,
	} ) => {
		const name = `Race test wheels ${ process.pid } ${ Date.now() }`;
		const part = ownPart( 'wheels', name );
		try {
			await addWith( page, { wheels: part } );
			await page.goto( '/cart/' );
			const edit = new URL(
				( await page
					.locator( '.wc-block-cart-items__row.cbuild-kit' )
					.getByRole( 'link', { name: 'Edit build' } )
					.getAttribute( 'href' ) ) ?? ''
			);
			edit.searchParams.set(
				'cbuild[wheels]',
				String( fixture().picks.wheels )
			);
			await page.goto( edit.toString() );
			await builderReady( page );
			const saved = page.waitForResponse(
				( response ) =>
					response.url().includes( '/cart/add-item' ) &&
					response.request().method() === 'POST'
			);
			await page
				.locator( '.cbuild' )
				.getByRole( 'button', { name: 'Save changes' } )
				.click();
			await saved;
			await page.goto( '/cart/' );
			await expect(
				page.locator( '.wc-block-cart-items__row.cbuild-kit' )
			).toHaveCount( 1 );
			await expect( page.locator( '.wc-block-cart' ) ).not.toContainText(
				name
			);
		} finally {
			php( `wc_get_product( ${ part } )->delete( true );` );
		}
	} );

	// Cowork's review, blocker 1: on the demo the Cart block drew before the plugin's script had registered its
	// filters, and nothing drew it again, so no build was grouped. Here the script is held back, as a slow or
	// uncached one would be, and the block's first drawing is read once, with no waiting for a later one.
	test( "is grouped on its first drawing under Kadence, the plugin's script before the block's", async ( {
		page,
		context,
	} ) => {
		await withLook( context, { theme: 'kadence' } );
		await add( page );
		await page.route( /\/build\/cart\/lines\.js/, async ( route ) => {
			// Fixed wait: the lines script is held 1.5 s so the page is drawn without it; the span is the case.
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
				// Fixed wait: the cart read is held 6 s, past the block's own wait; the span is the case.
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
		await groupedUnder( kit, trucks );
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
	test.afterEach( () => deleteOrdersPlaced() );

	test.beforeEach( async ( { context } ) => {
		await withLook( context, { classic: '1' } );
	} );

	// #412: two builds of one kit, each kit line's links named apart, with the script and without it.
	test( 'names each of two builds of one kit apart, in Edit build and remove', async ( {
		page,
	} ) => {
		await add( page );
		await add( page );
		await page.goto( '/cart-test-classic-cart/' );
		await toldApart( page.locator( 'tr.cbuild-kit' ), 'a.remove' );
	} );

	test( 'is grouped and locked, and is placed as an order with an offline method', async ( {
		page,
		javaScriptEnabled,
	} ) => {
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
		await placeClassic( page );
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
