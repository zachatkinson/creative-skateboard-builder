/**
 * The builder on the fixture's kit: the steps that appear only when needed, and a picked deck in a new width (#81).
 */
import {
	type VariableDeck,
	deleteVariableDeck,
	idOf,
	makeVariableDeck,
} from './support/builds';
import { test, expect } from './support/test';
import {
	id,
	linkTo,
	heading,
	choose,
	ride,
	moveTo,
	runPhp,
	setSpecs,
	specsCode,
} from './support/builder';

/** A variable deck of two widths of one look, for a picked deck moved to a new width (#81). */
const LOOK_DECK: VariableDeck = {
	sku: 'builder-test-deck-look',
	name: 'Builder test look deck',
	widths: {
		'8.0': {
			deck_width: '8.0000',
			deck_length: '31.5000',
			hole_pattern: 'new_school',
		},
		'8.5': {
			deck_width: '8.5000',
			deck_length: '32.0000',
			hole_pattern: 'new_school',
		},
	},
};

/**
 * The PHP that makes a part of the test kit for one test, in a slot's category, or deletes it with its SKU, for
 * runPhp() to run with the test's other changes in one call (D-3762).
 *
 * @param sku   Its SKU.
 * @param slot  The slot whose category it is in, or '' to delete it.
 * @param price Its price.
 * @param own   Its specs.
 */
function tempPartCode(
	sku: string,
	slot: string,
	price = '5',
	own: Record< string, string > = {}
): string {
	if ( '' === slot ) {
		return `$i = wc_get_product_id_by_sku( '${ sku }' ); if ( $i ) { wc_get_product( $i )->delete( true ); }`;
	}
	return `$p = new WC_Product_Simple( wc_get_product_id_by_sku( '${ sku }' ) ); $p->set_name( '${ sku.replace(
		/-/g,
		' '
	) }' ); $p->set_sku( '${ sku }' ); $p->set_regular_price( '${ price }' ); $p->set_status( 'publish' ); $p->set_category_ids( array( get_term_by( 'slug', 'builder-test-${ slot }', 'product_cat' )->term_id ) ); $p->update_meta_data( '_cbuild_specs', json_decode( '${ JSON.stringify(
		own
	) }', true ) ); $cbuild_index( $p );`;
}

/**
 * Milestone 6, without JavaScript (spec: The builder, Without JavaScript and Ways in): each step is a GET form whose
 * picks travel in the address, the change panel and the review are steps of their own, and Add to cart posts to
 * WooCommerce's own handler. Every way in lands where the spec says. These run in the no-js project; with
 * JavaScript, the store takes each move through the state route without loading the page (D-148), tested after them.
 */

// Spec: The steps that appear only when needed (D-246), and the roadmap's "the bearings step skipped" and "the
// risers step and the bolts following, on the test kit's 54 mm and 56 mm wheels, with bolts long enough for a ½″
// riser and without". The spec reviewer's M10 finding B2.
test.describe( 'The steps that appear only when needed', () => {
	test.afterAll( () => {
		runPhp(
			[
				specsCode( 'builder-test-wheels-54', {
					bearings_included: null,
				} ),
				specsCode( 'builder-test-trucks-139', {
					max_wheel: '56.0000',
				} ),
				`$p = wc_get_product( ${ id(
					'builder-test-wheels-56'
				) } ); $p->set_stock_status( 'outofstock' ); $cbuild_index( $p );`,
				tempPartCode( 'builder-test-risers-1-2', '' ),
				tempPartCode( 'builder-test-bolts-1-5', '' ),
			].join( ' ' )
		);
	} );

	test( 'wheels sold with their bearings skip the bearings step, and the review says so', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		setSpecs( 'builder-test-wheels-54', { bearings_included: '1' } );
		await page.goto(
			linkTo( {
				deck: id( 'builder-test-deck-8-0' ),
				trucks: id( 'builder-test-trucks-139' ),
				step: 'wheels',
			} )
		);
		await choose( page, 'Builder test wheels 54' );
		// Without JavaScript the button names the step after the wheels as the page had it, before the wheels were
		// sent; the server then skips the bearings. With it, the store names the hardware once the wheels are picked.
		await moveTo(
			page,
			javaScriptEnabled
				? 'Next: Hardware'
				: /^Next: (Bearings|Hardware)$/,
			/^Step \d+ of 6: Choose your hardware$/
		);
		await expect(
			page.locator( '.cbuild-progress' ).getByText( 'Bearings' )
		).toHaveCount( 0 );
		await choose( page, 'Builder test bolts 1.25' );
		await moveTo( page, 'Next: Grip tape', /: Choose your grip tape$/ );
		await choose( page, 'Builder test grip' );
		await moveTo( page, 'Next: Review', /: Check your build$/ );
		await expect(
			page
				.locator( '.cbuild-review' )
				.getByText( 'Included with your wheels' )
		).toBeVisible();
		setSpecs( 'builder-test-wheels-54', { bearings_included: null } );
	} );

	test( 'wheels over the trucks are hidden when no bolt is long enough for the riser they need, and offered when one is', async ( {
		page,
		javaScriptEnabled,
	} ) => {
		// The trucks take 52 mm: 54 mm wheels are 2 mm over and need ¼″ risers, 56 mm wheels 4 mm over and ½″
		// (R3's table). A ½″ riser needs a bolt of 1⅜″ (R4), longer than the kit's 1¼″.
		runPhp(
			[
				specsCode( 'builder-test-trucks-139', {
					max_wheel: '52.0000',
				} ),
				`$p = wc_get_product( ${ id(
					'builder-test-wheels-56'
				) } ); $p->set_stock_status( 'instock' ); $cbuild_index( $p );`,
				tempPartCode( 'builder-test-risers-1-2', 'risers', '7', {
					riser_thickness: '0.5000',
					set_size: '2',
				} ),
			].join( ' ' )
		);
		const wheels = linkTo( {
			deck: id( 'builder-test-deck-8-0' ),
			trucks: id( 'builder-test-trucks-139' ),
			step: 'wheels',
		} );

		// Without: the 56 mm wheels are hidden with R4's reason; the 54 mm say what they need.
		await page.goto( wheels );
		await expect(
			page.getByRole( 'radio', { name: 'Choose Builder test wheels 56' } )
		).toHaveCount( 0 );
		const hidden = page.locator( '.cbuild-hidden' );
		await hidden.locator( 'summary' ).click();
		await expect(
			hidden
				.locator( 'li' )
				.filter( { hasText: 'Builder test wheels 56' } )
				.getByText(
					'Needs ½″ risers, and no bolts here are long enough for them.'
				)
		).toBeVisible();
		await expect(
			page
				.locator( '.cbuild-card' )
				.filter( { hasText: 'Builder test wheels 54' } )
				.getByText( 'Needs ¼″ risers with your trucks' )
		).toBeVisible();

		// With a 1½″ bolt: the 56 mm wheels are offered, the risers step opens on the ½″ riser, and the bolts follow.
		runPhp(
			tempPartCode( 'builder-test-bolts-1-5', 'hardware', '6', {
				bolt_length: '1.5000',
				set_size: '8',
			} )
		);
		await page.goto( wheels );
		await expect(
			page
				.locator( '.cbuild-card' )
				.filter( { hasText: 'Builder test wheels 56' } )
				.getByText( 'Needs ½″ risers with your trucks' )
		).toBeVisible();
		await choose( page, 'Builder test wheels 56' );
		// Without JavaScript the button names the step after the wheels as the page had it; the server then opens the
		// risers. With it, the store names the risers once the route answers: Next is lit at the pick (#100), and a
		// press of "Next: Bearings" raced the answer, which on WebKit came first about one run in ten.
		await moveTo(
			page,
			javaScriptEnabled ? 'Next: Risers' : 'Next: Bearings',
			/: Choose your risers$/
		);
		await expect(
			page.getByText(
				'Your 56 mm wheels need ½″ risers with these trucks'
			)
		).toBeVisible();
		await expect(
			page.getByRole( 'radio', { name: 'No risers' } ),
			'Never added silently.'
		).toBeChecked();
		await choose( page, 'builder test risers 1 2' );
		await moveTo( page, 'Next: Bearings', /: Choose your bearings$/ );
		await choose( page, 'Builder test bearings' );
		await moveTo( page, 'Next: Hardware', /: Choose your hardware$/ );
		await expect(
			page.getByRole( 'radio', { name: 'Choose builder test bolts 1 5' } )
		).toBeVisible();
		await expect(
			page.getByRole( 'radio', {
				name: 'Choose Builder test bolts 1.25',
			} ),
			'too short for the riser'
		).toHaveCount( 0 );
	} );
} );

// #81 (D-301): a deck picked at one width, whose look is made in another, moves to that look when the shopper asks for
// the other width; the status says so, and the cart gets the other width's variation (M11 audit, finding 10). One
// variable deck, two widths of one look, made for the test and taken away after it.
test.describe( 'A picked deck in a new width (#81)', () => {
	test.beforeEach( ( {}, info ) => {
		test.skip(
			! [ 'chromium-desktop', 'webkit-phone' ].includes(
				info.project.name
			),
			"One desktop and one phone engine: the move is the server's, the same in each."
		);
	} );

	test.beforeAll( () => {
		makeVariableDeck( LOOK_DECK );
	} );

	test.afterAll( () => {
		deleteVariableDeck( LOOK_DECK );
	} );

	test( 'moves the deck to its look in the width asked, says so, and the cart gets that width', async ( {
		page,
	} ) => {
		const narrow = idOf( 'builder-test-deck-look-8.0' );
		const wide = idOf( 'builder-test-deck-look-8.5' );
		expect( narrow ).toBeGreaterThan( 0 );
		expect( wide ).toBeGreaterThan( 0 );
		await page.goto( linkTo( { deck: narrow, step: 'deck' } ) );
		await expect( page.locator( '.cbuild' ) ).toHaveAttribute(
			'data-ready',
			''
		);
		await ride( page, '8.5″' );
		await expect( page.locator( '.cbuild__status' ) ).toContainText(
			'Builder test look deck is now 8.5″.'
		);
		await expect
			.poll( () =>
				new URL( page.url() ).searchParams.get( 'cbuild[deck]' )
			)
			.toBe( String( wide ) );

		// The rest of the build at the review, from the address the move left, and Add to cart.
		const review = new URL( page.url() );
		for ( const [ slot, sku ] of [
			[ 'trucks', 'builder-test-trucks-149' ],
			[ 'wheels', 'builder-test-wheels-54' ],
			[ 'bearings', 'builder-test-bearings' ],
			[ 'hardware', 'builder-test-bolts-1' ],
			[ 'grip', 'builder-test-grip' ],
		] as const ) {
			review.searchParams.set( `cbuild[${ slot }]`, String( id( sku ) ) );
		}
		review.searchParams.set( 'cbuild[step]', 'review' );
		review.searchParams.delete( 'cbuild[_width]' );
		await page.goto( review.toString() );
		await expect( heading( page ) ).toHaveText(
			'Step 7 of 7: Check your build'
		);
		await page
			.locator( '.cbuild' )
			.getByRole( 'button', { name: 'Add to cart' } )
			.first()
			.click();
		await expect( page.locator( '.cbuild-review__added' ) ).toBeVisible();
		const cart = ( await (
			await page.request.get( '/wp-json/wc/store/v1/cart' )
		).json() ) as {
			items: { id: number; variation: { value: string }[] }[];
		};
		const deck = cart.items.find( ( item ) =>
			[ narrow, wide ].includes( item.id )
		);
		expect( deck?.id, "the cart's deck line" ).toBe( wide );
		expect( deck?.variation.map( ( one ) => one.value ) ).toEqual( [
			'8.5',
		] );
	} );
} );
