/**
 * Artwork required (#373, Zach's calls of 20 Dec, D-3808): a deck that takes the shopper's graphic, in a kit that offers
 * one, is sold only with the shopper's artwork. Its page offers Add artwork to this board in place of Add to cart and
 * the quantity, which opens the kit's deck step with the deck picked and its upload in view; at the review a build on
 * it with no graphic names Add your artwork, linked to the deck step, and Add to cart is held. With and without the
 * script, and in every language the projects run.
 */
import { builderFixture } from './support/fixture';
import { phpIndexed, php } from './support/php';
import { builderReady, expect, test } from './support/test';

const fixture = builderFixture;

const DECK = 'builder-test-deck-8-0';

/** A variable deck's own kit, as `board()` makes it. */
interface Board {
	product: number;
	variations: Record< string, number >;
	kit: number;
}

/**
 * The PHP that takes away what `board()` made under a name.
 *
 * @param sku The name.
 */
const boardGone = ( sku: string ): string =>
	`foreach ( array( '${ sku }', '${ sku }-8', '${ sku }-8-5' ) as $s ) { $i = wc_get_product_id_by_sku( $s ); if ( $i ) { wc_get_product( $i )->delete( true ); } } $k = get_page_by_path( '${ sku }-kit', OBJECT, 'product' ); if ( $k ) { wp_delete_post( $k->ID, true ); } $t = get_term_by( 'slug', '${ sku }', 'product_cat' ); if ( $t ) { wp_delete_term( $t->term_id, 'product_cat' ); }`;

/**
 * A variable deck in 8″ and 8.5″ that takes a graphic, sold only in a kit of its own, the graphic kit's copy with its
 * decks from the deck's own category, so no other test's kit lists it (each project its own, as they run side by side).
 *
 * @param sku The deck's SKU, and the name of its category and kit.
 */
function board( sku: string ): Board {
	const { graphic } = fixture();
	return JSON.parse(
		phpIndexed(
			`${ boardGone( sku ) } require_once CBUILD_PATH . 'tests/e2e/fixtures/kit.php'; $cat = (int) wp_insert_term( 'Alone board ${ sku }', 'product_cat', array( 'slug' => '${ sku }' ) )['term_id']; $like = wc_get_product( wc_get_product_id_by_sku( '${ DECK }' ) ); $a = new WC_Product_Attribute(); $a->set_name( 'Deck width' ); $a->set_options( array( '8', '8.5' ) ); $a->set_visible( true ); $a->set_variation( true ); $p = new WC_Product_Variable(); $p->set_name( 'Alone board deck' ); $p->set_sku( '${ sku }' ); $p->set_status( 'publish' ); $p->set_attributes( array( $a ) ); $p->set_category_ids( array( $cat ) ); $p->set_image_id( $like->get_image_id() ); $p->update_meta_data( '_cbuild_layer', $like->get_meta( '_cbuild_layer' ) ); $p->update_meta_data( CreativeBranding\\SkateboardBuilder\\Support\\GraphicKeys::DECK, 'yes' ); $p->save(); $ids = array(); foreach ( array( '8' => '8.0000', '8.5' => '8.5000' ) as $o => $w ) { $v = new WC_Product_Variation(); $v->set_parent_id( $p->get_id() ); $v->set_sku( '${ sku }-' . str_replace( '.', '-', $o ) ); $v->set_attributes( array( 'deck-width' => $o ) ); $v->set_regular_price( '60' ); $v->set_stock_status( 'instock' ); $v->update_meta_data( '_cbuild_layer', $like->get_meta( '_cbuild_layer' ) ); $v->update_meta_data( '_cbuild_specs', array( 'deck_width' => $w, 'deck_length' => '32.0000', 'hole_pattern' => 'new_school' ) ); $cbuild_index( $v ); $ids[ $o ] = $v->get_id(); } WC_Product_Variable::sync( $p->get_id() ); $cbuild_index( wc_get_product( $p->get_id() ) ); $docs = array_filter( wc_get_product( ${ graphic.kit } )->documents() ); $docs['_cbuild_slots']['slots'][0]['sources'] = array( 'categories' => array( $cat ) ); $k = cbuild_e2e_kit( '${ sku }-kit', 'Alone board kit ${ sku }', $docs ); echo wp_json_encode( array( 'product' => $p->get_id(), 'variations' => $ids, 'kit' => $k->get_id() ) );`
		)
	) as Board;
}

/**
 * The kit that offers a graphic, a whole build picked on the 8.0 in deck, which takes one, at a step.
 *
 * @param step The step.
 */
const at = ( step: string ): string => {
	const { graphic, parts } = fixture();
	const url = new URL( graphic.page );
	for ( const [ slot, sku ] of Object.entries( {
		deck: DECK,
		trucks: 'builder-test-trucks-139',
		wheels: 'builder-test-wheels-52',
		bearings: 'builder-test-bearings',
		hardware: 'builder-test-bolts-1',
		grip: 'builder-test-grip',
	} ) ) {
		url.searchParams.set( `cbuild[${ slot }]`, String( parts[ sku ] ) );
	}
	url.searchParams.set( 'cbuild[step]', step );
	return url.toString();
};

test.describe( 'Artwork required (#373)', () => {
	test( "the deck's page sells it only with artwork, and its button opens the upload", async ( {
		page,
	} ) => {
		await page.goto( `/?p=${ fixture().parts[ DECK ] }` );
		const start = page.locator( '.cbuild-start__link' );
		await expect( start ).toHaveText( /\S/ );
		expect(
			// The hidden, inert model the button is drawn from is none (#424).
			await page
				.locator(
					'.single_add_to_cart_button:not(.cbuild-start__model *)'
				)
				.count(),
			'no Add to cart'
		).toBe( 0 );
		expect(
			await page.locator( 'input[name="quantity"]' ).count(),
			'no quantity'
		).toBe( 0 );
		const href = new URL( ( await start.getAttribute( 'href' ) ) ?? '' );
		expect( href.searchParams.get( 'cbuild[deck]' ) ).toBe(
			String( fixture().parts[ DECK ] )
		);
		// On the deck step of a kit that offers a graphic: only there is the upload.
		await start.click();
		await expect(
			page.locator( '.cbuild-card__upload:visible' ).first()
		).toBeVisible();
		// The upload open, in view and focused on arrival (#373), with and without the script: the page's autofocus,
		// on an address with no fragment, which a browser would read in its place (D-3813).
		expect( new URL( page.url() ).hash ).toBe( '' );
		const upload = page.locator( '#cbuild-graphic-file' );
		await expect( upload ).toBeFocused();
		await expect( upload ).toBeInViewport();
		expect(
			await upload.evaluate( ( field ) => {
				const box = field.getBoundingClientRect();
				const seen = field.ownerDocument.elementFromPoint(
					box.left + box.width / 2,
					box.top + box.height / 2
				);
				return (
					null !== seen &&
					( seen === field || field.contains( seen ) )
				);
			} ),
			'nothing sticky covers it'
		).toBe( true );
		// Stacked, the stage in the artwork state is the page's first block at its full height (D-3880). In deck-alone
		// mode, whose Next is named for the artwork state's key, it was the band that sticks, its overflow hidden, and the
		// editor cut off at a third of the screen where no one could scroll to it (CI run 51071670521; #399, D-4063).
		expect(
			await page
				.locator( '.cbuild__stage' )
				.evaluate( ( stage ) =>
					'hidden' === getComputedStyle( stage ).overflowY
						? stage.scrollHeight - stage.clientHeight
						: 0
				),
			'nothing of the editor cut off where the stage does not scroll'
		).toBeLessThanOrEqual( 1 );
	} );

	// The M25 walkthrough's W1 (D-4247): on a variable deck's page with no width chosen, the button opened the deck step
	// with no deck, which was the whole complete builder: its rail of seven, Next: Trucks, every width of the kit and
	// after one every deck of it. It stays on the deck it came from: its widths, then its deck at the one chosen, with
	// the editor, in deck-alone mode. With and without the script. From 1.16.0 the step names the deck (#446).
	test( "a variable deck's page with no width chosen opens its own widths, then its deck at the one chosen", async ( {
		page,
	}, info ) => {
		const sku = `alone-board-${ info.project.name }`;
		const made = board( sku );
		try {
			await page.goto( `/?p=${ made.product }` );
			const start = page.locator( '.cbuild-start__link--main' );
			const href = new URL(
				( await start.getAttribute( 'href' ) ) ?? ''
			);
			expect(
				href.searchParams.get( 'cbuild[deck]' ),
				'no width picked for the shopper'
			).toBeNull();
			await start.click();
			await builderReady( page );
			await expect(
				page.locator( '.cbuild-progress__step' ),
				'the deck step alone'
			).toHaveCount( 1 );
			// #446 (D-4292): the step names the deck and asks its width, with none of a complete's start: no step
			// count, no lead of later steps, no ready builds and no guided start.
			await expect( page.locator( '#cbuild-heading' ) ).toHaveText(
				'Choose a width for Alone board deck'
			);
			await expect( page ).toHaveTitle(
				/^Choose a width for Alone board deck - /
			);
			await expect( page.locator( '.cbuild-step__lead' ) ).toBeHidden();
			await expect(
				page.locator( '.cbuild-presets, .cbuild-guide' ),
				'no way in to a complete'
			).toHaveCount( 0 );
			const widths = page.locator( '.cbuild-width__option:visible' );
			await expect( widths ).toHaveCount( 2 );
			expect(
				await widths.evaluateAll( ( shown ) =>
					shown.map( ( width ) => width.getAttribute( 'value' ) )
				),
				'its own widths, and not All widths'
			).toEqual( [ '8in', '8.5in' ] );
			await widths.nth( 1 ).click();
			// Its deck at 8.5″, not another of that width, with the editor, still alone.
			await expect(
				page.locator( '#cbuild-graphic-file' ),
				'its editor'
			).toBeVisible();
			await expect(
				page.locator( 'input.cbuild-card__control:checked' )
			).toHaveValue( String( made.variations[ '8.5' ] ) );
			await expect(
				page.locator( '.cbuild-progress__step' )
			).toHaveCount( 1 );
		} finally {
			php( boardGone( sku ) );
		}
	} );

	test( 'the review names the artwork as missing, linked to the deck step, and holds Add to cart', async ( {
		page,
	} ) => {
		await page.goto( at( 'review' ) );
		const errors = page.locator( '.cbuild-errors' );
		await expect( errors ).toBeVisible();
		const missing = errors.locator( 'a' ).last();
		// Named in the review's words, not only linked (TJS-26).
		await expect( missing ).toHaveText( 'Add your artwork' );
		expect(
			new URL(
				( await missing.getAttribute( 'href' ) ) ?? ''
			).searchParams.get( 'cbuild[step]' )
		).toBe( 'deck' );
		await expect(
			page.locator(
				'.cbuild-review button[type="submit"].cbuild-button--primary'
			)
		).toBeDisabled();
	} );
} );
