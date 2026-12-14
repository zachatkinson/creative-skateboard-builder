<?php
/**
 * Parts' looks.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WooPartCards;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Port\PartLooks;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use WC_Product_Attribute;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * `Adapter\WooPartLooks`: what groups a step's parts into looks and orders them (D-240, D-243), read from the products
 * and kept with each part.
 */
final class WooPartLooksTest extends IntegrationTestCase {

	/**
	 * When something that fires none of WooCommerce's hooks saves the part: a fixed time later than any run's own
	 * save, where `time() + 60` read the wall clock (the 1.11.0 audit's ALL-L4-5).
	 */
	private const string SAVED_SINCE = '2036-01-01 00:00:00';

	private function looks(): PartLooks {
		return $this->service( PartLooks::class );
	}

	/**
	 * A global attribute with these terms, by name; the slugs back.
	 *
	 * @param string $slug  The attribute's slug, without `pa_`.
	 * @param string ...$names The terms' names.
	 * @return list<int> The terms' IDs.
	 */
	private static function attribute( string $slug, string ...$names ): array {
		$taxonomy = 'pa_' . $slug;
		// The attribute's row is rolled back after each test; the taxonomy registered in this process is not.
		if ( 0 === wc_attribute_taxonomy_id_by_name( $taxonomy ) ) {
			unregister_taxonomy( $taxonomy );
			self::assertIsInt( wc_create_attribute( array( 'name' => ucfirst( $slug ), 'slug' => $slug ) ) );
		}
		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy( $taxonomy, array( 'product' ) );
		}
		$ids = array();
		foreach ( $names as $name ) {
			$term  = term_exists( $name, $taxonomy ) ?: wp_insert_term( $name, $taxonomy );
			$ids[] = (int) $term['term_id'];
		}
		return $ids;
	}

	/**
	 * A product attribute on the taxonomy.
	 *
	 * @param list<int> $terms The terms.
	 */
	private static function held( string $taxonomy, array $terms, bool $variation ): WC_Product_Attribute {
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
		$attribute->set_name( $taxonomy );
		$attribute->set_options( $terms );
		$attribute->set_visible( true );
		$attribute->set_variation( $variation );
		return $attribute;
	}

	public function test_a_product_is_its_own_look_with_its_photo_layer_attributes_and_what_orders_it(): void {
		$terms = self::attribute( 'hardness', '99A', '101A' );
		$photo = LayerFiles::photo();
		$layer = LayerFiles::photo();
		$wheel = new WC_Product_Simple();
		$wheel->set_name( 'Formula Four &amp; Classic' );
		$wheel->set_regular_price( '60' );
		$wheel->set_image_id( $photo );
		$wheel->set_featured( true );
		$wheel->set_total_sales( 41 );
		$wheel->set_date_created( '2026-03-04T05:06:07+00:00' );
		$wheel->set_attributes( array( self::held( 'pa_hardness', array( $terms[0] ), false ) ) );
		$wheel->update_meta_data( Options::META_LAYER, $layer );
		$id = $wheel->save();

		$looks = $this->looks()->looks( array( $id, 999999 ) );
		self::assertSame( array( $id ), array_keys( $looks ), 'an ID that is no product has none' );
		self::assertEquals(
			new LookFact( $id, $photo, $layer, 'Formula Four & Classic', array( 'pa_hardness' => array( '99a' ) ), array( 'pa_hardness' => array( '99a' => '99A' ) ), true, 41, 1772600767 ),
			$looks[ $id ]
		);
	}

	public function test_a_variation_is_of_its_parent_with_its_own_photo_and_layer_or_its_parents(): void {
		$colours  = self::attribute( 'colour', 'Mint', 'Black' );
		$sizes    = self::attribute( 'diameter', '52', '54' );
		$hardness = self::attribute( 'hardness', '99A' );
		$photo    = LayerFiles::photo();
		$own      = LayerFiles::photo();
		$layer    = LayerFiles::photo();

		$parent = new WC_Product_Variable();
		$parent->set_name( 'Retna Cruiser' );
		$parent->set_image_id( $photo );
		$parent->update_meta_data( Options::META_LAYER, $layer );
		$parent->set_attributes(
			array(
				self::held( 'pa_colour', $colours, true ),
				self::held( 'pa_diameter', $sizes, true ),
				self::held( 'pa_hardness', $hardness, false ),
			)
		);
		$parent->save();
		$made = array();
		foreach ( array( array( 'mint', '52', $own ), array( 'black', '54', 0 ) ) as list( $colour, $size, $image ) ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $parent->get_id() );
			$variation->set_attributes(
				array(
					'pa_colour'   => $colour,
					'pa_diameter' => $size,
				)
			);
			$variation->set_regular_price( '50' );
			$variation->set_image_id( $image );
			$made[] = $variation->save();
		}

		$looks = $this->looks()->looks( $made );
		self::assertSame( $made, array_keys( $looks ), 'in the order asked' );
		self::assertSame( array( $parent->get_id(), $parent->get_id() ), array_column( $looks, 'product' ) );
		self::assertSame( array( $own, $photo ), array_column( $looks, 'photo' ), 'its own photo, or its parent\'s' );
		self::assertSame( array( $layer, $layer ), array_column( $looks, 'layer' ), 'its parent\'s layer image' );
		self::assertSame( 'Retna Cruiser', $looks[ $made[0] ]->name, 'the product\'s name, not the variation\'s' );
		self::assertSame(
			array(
				'pa_colour'   => array( 'mint' ),
				'pa_diameter' => array( '52' ),
				'pa_hardness' => array( '99a' ),
			),
			$looks[ $made[0] ]->attributes,
			'its own values, then the parent\'s it does not vary'
		);
		self::assertSame( 'Mint', $looks[ $made[0] ]->labels['pa_colour']['mint'] );
		self::assertFalse( $looks[ $made[0] ]->featured );
	}

	public function test_an_attributes_name_is_the_shops(): void {
		self::attribute( 'finish', 'Gloss' );
		self::assertSame( array( 'pa_finish' => 'Finish' ), $this->looks()->attributes( array( 'pa_nothing', 'pa_finish', 'brand' ) ) );
		self::assertSame( array(), $this->looks()->attributes( array() ) );
	}

	// ALL-E2 (D-2392): the chip group's name goes through woocommerce_attribute_label, as WooCommerce's own do, so a
	// translation plugin's name for the attribute reaches the builder.
	public function test_an_attributes_name_goes_through_woocommerces_label_filter(): void {
		self::attribute( 'finish', 'Gloss' );
		$named = static fn( string $label, string $name ): string => 'pa_finish' === $name ? 'Fini' : $label;
		add_filter( 'woocommerce_attribute_label', $named, 10, 2 );
		try {
			self::assertSame( array( 'pa_finish' => 'Fini' ), $this->looks()->attributes( array( 'pa_nothing', 'pa_finish', 'brand' ) ) );
		} finally {
			remove_filter( 'woocommerce_attribute_label', $named, 10 );
		}
	}

	public function test_a_look_is_kept_and_read_again_when_its_part_or_parent_is_saved(): void {
		$wheel = new WC_Product_Simple();
		$wheel->set_name( 'Before' );
		$id = $wheel->save();
		self::assertSame( 'Before', $this->looks()->looks( array( $id ) )[ $id ]->name );

		$queries = $this->queries( fn() => $this->looks()->looks( array( $id ) ) );
		self::assertLessThanOrEqual( 2, $queries, 'kept: the post and nothing more' );

		global $wpdb;
		// Renamed and saved a minute later by something that fires none of WooCommerce's hooks.
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_title'        => 'After',
				'post_modified_gmt' => self::SAVED_SINCE,
			),
			array( 'ID' => $id )
		);
		clean_post_cache( $id );
		self::assertSame( 'After', $this->looks()->looks( array( $id ) )[ $id ]->name, 'the stamp moved' );

		// Renamed again within the same minute: what forgets its card forgets its look.
		$wpdb->update( $wpdb->posts, array( 'post_title' => 'Again' ), array( 'ID' => $id ) );
		clean_post_cache( $id );
		self::assertSame( 'After', $this->looks()->looks( array( $id ) )[ $id ]->name, 'kept while the stamp holds' );
		$cards = $this->service( PartCards::class );
		$cards->forget( $id );
		self::assertInstanceOf( WooPartCards::class, $cards );
		$cards->settle();
		self::assertSame( 'Again', $this->looks()->looks( array( $id ) )[ $id ]->name );
	}

	// The 1.6.0 audit's S4-6 (D-1119): a look is kept as a card is, one for each price context in the part's entry, so a
	// look named in one language is not shown in another.
	public function test_a_looks_entry_holds_one_look_for_each_price_context_as_a_cards_does(): void {
		$wheel = new WC_Product_Simple();
		$wheel->set_name( 'In two currencies' );
		$id    = $wheel->save();
		$shops = get_option( 'woocommerce_currency' );
		$this->looks()->looks( array( $id ) );
		update_option( 'woocommerce_currency', 'EUR' );
		$this->looks()->looks( array( $id ) );
		update_option( 'woocommerce_currency', $shops );
		$entry = wp_cache_get( 'look_' . $id, Options::CACHE_GROUP );
		self::assertIsArray( $entry );
		self::assertCount( 2, $entry['looks'] ?? array(), 'a look for each context' );
		self::assertSame( 'In two currencies', $this->looks()->looks( array( $id ) )[ $id ]->name );
	}

	// The options audit's B1 (D-661): the product's menu order, a variation's parent's, read from the post each time.
	// WooCommerce's Sorting writes it straight to the posts table and cleans the post's cache, with no save, so the
	// look's stamp holds (woocommerce/src/Internal/Products/ProductsOrderingMoveService.php, `apply()`).
	public function test_the_menu_order_is_the_products_and_follows_the_products_screens_sorting_at_once(): void {
		$wheel = new WC_Product_Simple();
		$wheel->set_name( 'Sorted' );
		$wheel->set_menu_order( 4 );
		$id     = $wheel->save();
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Sorted too' );
		$parent->set_menu_order( 9 );
		$parent->save();
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_menu_order( 1 );
		$variation->set_regular_price( '50' );
		$child = $variation->save();

		$looks = $this->looks()->looks( array( $id, $child ) );
		self::assertSame( array( 4, 9 ), array( $looks[ $id ]->menuOrder, $looks[ $child ]->menuOrder ), 'a variation has its parent\'s' );

		global $wpdb;
		foreach ( array( $id => 2, $parent->get_id() => 3 ) as $post => $order ) {
			$wpdb->update( $wpdb->posts, array( 'menu_order' => $order ), array( 'ID' => $post ) );
			clean_post_cache( $post );
		}
		$looks = $this->looks()->looks( array( $id, $child ) );
		self::assertSame( array( 2, 3 ), array( $looks[ $id ]->menuOrder, $looks[ $child ]->menuOrder ), 'Sorting\'s order, though the look is kept' );
		self::assertSame( 'Sorted', $looks[ $id ]->name );
	}

	/**
	 * How many queries a piece of work runs.
	 *
	 * @param callable(): mixed $work The work.
	 */
	private function queries( callable $work ): int {
		global $wpdb;
		$before = $wpdb->num_queries;
		$work();
		return $wpdb->num_queries - $before;
	}
}
