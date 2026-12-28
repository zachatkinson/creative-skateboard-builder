<?php
/**
 * Parts' cards.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KeptByStamp;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartCards;
use CreativeBranding\SkateboardBuilder\Hooks\CardHooks;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * `Adapter\WooPartCards`: what a card shows of a part (spec: Vocabulary, Option), kept per part and read again when
 * the part changes (milestone 4's plan, card data).
 */
final class WooPartCardsTest extends IntegrationTestCase {

	/**
	 * When something that fires none of WooCommerce's hooks saves the part: a fixed time later than any run's own
	 * save, where `time() + 60` read the wall clock (the 1.11.0 audit's ALL-L4-5).
	 */
	private const string SAVED_SINCE = '2036-01-01 00:00:00';

	/**
	 * What a whole-cache cold read of a step's cards asks, however many parts the step has (ALL-L4-4, D-3500).
	 */
	private const int COLD_QUERIES = 8;

	public function tear_down(): void {
		foreach ( array( 'woocommerce_stock_format', 'woocommerce_calc_taxes', 'woocommerce_tax_display_shop', 'woocommerce_prices_include_tax' ) as $option ) {
			delete_option( $option );
		}
		parent::tear_down();
	}

	private function cards(): PartCards {
		return $this->service( PartCards::class );
	}

	/**
	 * A product at 50.00, with any setters called.
	 *
	 * @param array<string, mixed> $set Setter to value.
	 */
	private static function product( string $name, array $set = array() ): int {
		$product = new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( '50' );
		foreach ( $set as $setter => $value ) {
			$product->$setter( $value );
		}
		return $product->save();
	}

	/**
	 * An amount as the shop writes it, in plain text.
	 */
	private static function price( float $amount ): string {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Change a price behind WooCommerce's back, as nothing in a shop should: no hook fires, and no post is saved.
	 */
	private static function quietly( int $id, string $price ): void {
		update_post_meta( $id, '_price', $price );
		update_post_meta( $id, '_regular_price', $price );
	}

	public function test_a_card_is_the_parts_name_page_price_stock_and_photo_as_the_shop_shows_them(): void {
		update_option( 'woocommerce_stock_format', '' );
		$photo = LayerFiles::photo();
		$deck  = self::product(
			'Rascals "8.25" & deck',
			array(
				'set_sale_price'     => '44.50',
				'set_manage_stock'   => true,
				'set_stock_quantity' => 3,
				'set_image_id'       => $photo,
			)
		);
		$plain = self::product( 'Plain' );
		$gone  = self::product( 'Gone', array( 'set_stock_status' => 'outofstock' ) );

		$cards = $this->cards()->cards( array( $gone, $deck, 0, -4, 999999, $plain, $deck ) );
		self::assertSame( array( $gone, $deck, $plain ), array_keys( $cards ), 'in the order asked, each once, and nothing for what is no part' );

		$card = $cards[ $deck ];
		self::assertSame( array( 'name', 'url', 'price', 'stock', 'stock_class', 'image', 'photo', 'large', 'rating' ), array_keys( $card ) );
		self::assertNull( $card['rating'], 'no reviews (#137)' );
		self::assertTrue( $card['photo'] );
		// #82: the photo uncropped, at the shop's single-product size, for the picture's deck with no layer image.
		self::assertSame( wp_get_attachment_image_src( $photo, 'woocommerce_single' )[0], $card['large']['src'] ?? null );
		self::assertSame( array( 'src', 'width', 'height', 'srcset', 'sizes' ), array_keys( $card['large'] ?? array() ) );
		// D-461: a ready build's own picture, uncropped too, so its tile shows it whole.
		self::assertSame( wp_get_attachment_image_src( $photo, 'woocommerce_single' )[0], $this->cards()->photo( $photo )['src'] ?? null, 'a tile\'s picture whole, not the shop\'s square thumbnail' );
		self::assertSame( 'Rascals "8.25" & deck', $card['name'], 'plain text, where WordPress stores &amp;: the edge escapes it once' );
		self::assertSame( get_permalink( $deck ), $card['url'] );
		self::assertSame( self::price( 44.5 ), $card['price'], 'the price of one as the shop shows it' );
		self::assertSame( '$44.50', $card['price'], 'plain text: no markup, and the symbol itself' );
		self::assertSame( '3 in stock', $card['stock'] );
		self::assertSame( 'in-stock', $card['stock_class'] );
		self::assertNotNull( $card['image'] );
		self::assertSame( wp_get_attachment_image_src( $photo, 'woocommerce_thumbnail' )[0], $card['image']['src'] );
		self::assertGreaterThan( 0, $card['image']['width'] );
		self::assertGreaterThan( 0, $card['image']['height'] );
		self::assertSame( array( 'src', 'width', 'height', 'srcset', 'sizes' ), array_keys( $card['image'] ), 'no words of its own: the name stands beside it' );
		self::assertIsString( $card['image']['srcset'] );
		self::assertIsString( $card['image']['sizes'] );

		self::assertNull( $cards[ $plain ]['image'], 'a part with no photo' );
		self::assertSame( '', $cards[ $plain ]['stock'], 'the shop says nothing of a part it does not count' );
		self::assertSame( self::price( 50 ), $cards[ $plain ]['price'] );
		self::assertSame( 'Out of stock', $cards[ $gone ]['stock'] );
		self::assertSame( 'out-of-stock', $cards[ $gone ]['stock_class'] );

		self::assertSame( array(), $this->cards()->cards( array() ) );
		self::assertSame( array(), $this->cards()->cards( array( self::factory()->post->create() ) ), 'a post that is no product' );
	}

	public function test_stock_is_said_in_the_shops_own_display_format(): void {
		$deck = self::product( 'Counted', array( 'set_manage_stock' => true, 'set_stock_quantity' => 2 ) );
		update_option( 'woocommerce_stock_format', 'no_amount' );
		self::assertSame( 'In stock', $this->cards()->cards( array( $deck ) )[ $deck ]['stock'], 'a shop that hides its counts' );
		self::assertStringNotContainsString( '2', $this->cards()->cards( array( $deck ) )[ $deck ]['stock'] );
	}

	public function test_a_variation_has_its_own_name_and_price_and_its_parents_photo_where_it_has_none(): void {
		$photo  = LayerFiles::photo();
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Team deck' );
		$parent->set_image_id( $photo );
		$parent->save();
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_attributes( array( 'width' => '8.25' ) );
		$variation->set_regular_price( '61' );
		$id = $variation->save();

		$card = $this->cards()->cards( array( $id ) )[ $id ];
		self::assertStringStartsWith( 'Team deck', $card['name'] );
		self::assertSame( self::price( 61 ), $card['price'] );
		self::assertSame( wp_get_attachment_image_src( $photo, 'woocommerce_thumbnail' )[0], $card['image']['src'] ?? null, 'its parent\'s photo' );

		// The parent is renamed: its variation's card is read again, by the hook and by the parent's last change.
		$this->service( CardHooks::class )->register();
		$parent->set_name( 'Pro deck' );
		$parent->save();
		self::assertStringStartsWith( 'Pro deck', $this->cards()->cards( array( $id ) )[ $id ]['name'] );
	}

	/**
	 * Spec (configurator): "The card shows the photo large". A part with no photo of its own, nor its parent's, has its
	 * layer image on its card instead, as the prototype's cards show the deck's art (D-282): a shop whose parts have
	 * layer images and no photos does not get blank cards.
	 */
	public function test_a_part_with_no_photo_has_its_layer_image_on_its_card(): void {
		$layer = LayerFiles::attachment( 420, 1626 );
		$deck  = self::product( 'Cut-out only' );
		update_post_meta( $deck, Options::META_LAYER, $layer );
		self::assertFalse( $this->cards()->cards( array( $deck ) )[ $deck ]['photo'], 'its layer image, not a photo: a share card wants the photo' );
		self::assertNull( $this->cards()->cards( array( $deck ) )[ $deck ]['large'] ?? null, 'no photo, so nothing large: the board draws the layer itself' );
		$card = $this->cards()->cards( array( $deck ) )[ $deck ]['image'] ?? null;
		self::assertSame( wp_get_attachment_image_src( $layer, 'medium' )[0], $card['src'] ?? null, 'uncropped: the shop\'s thumbnail size may be a square crop, which showed a deck\'s middle alone' );
		self::assertGreaterThan( $card['width'] ?? 0, $card['height'] ?? 0, 'the whole deck, upright' );

		$photo = LayerFiles::photo();
		$both  = self::product( 'Both', array( 'set_image_id' => $photo ) );
		update_post_meta( $both, Options::META_LAYER, $layer );
		self::assertSame( wp_get_attachment_image_src( $photo, 'woocommerce_thumbnail' )[0], $this->cards()->cards( array( $both ) )[ $both ]['image']['src'] ?? null, 'a photo comes first' );

		// A variation: its own layer image, else its parent's, as the picture reads them.
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Team deck' );
		$parent->update_meta_data( Options::META_LAYER, $layer );
		$parent->save();
		$own   = LayerFiles::attachment( 420, 1626 );
		$first = new WC_Product_Variation();
		$first->set_parent_id( $parent->get_id() );
		$first->set_attributes( array( 'width' => '8.25' ) );
		$first->update_meta_data( Options::META_LAYER, $own );
		$first = $first->save();
		$second = new WC_Product_Variation();
		$second->set_parent_id( $parent->get_id() );
		$second->set_attributes( array( 'width' => '8.5' ) );
		$second = $second->save();
		$cards  = $this->cards()->cards( array( $first, $second ) );
		self::assertSame( wp_get_attachment_image_src( $own, 'medium' )[0], $cards[ $first ]['image']['src'] ?? null, 'its own' );
		self::assertSame( wp_get_attachment_image_src( $layer, 'medium' )[0], $cards[ $second ]['image']['src'] ?? null, "its parent's" );
	}

	public function test_a_card_is_kept_and_read_again_when_its_part_is_forgotten(): void {
		$deck = self::product( 'Kept' );
		self::assertSame( self::price( 50 ), $this->cards()->cards( array( $deck ) )[ $deck ]['price'] );

		self::quietly( $deck, '75' );
		self::assertSame( self::price( 50 ), $this->cards()->cards( array( $deck ) )[ $deck ]['price'], 'kept: the product is not read a second time' );
		$entry = wp_cache_get( 'card_' . $deck, Options::CACHE_GROUP );
		self::assertIsArray( $entry );
		self::assertSame( array( 'stamp', 'cards' ), array_keys( $entry ) );
		self::assertCount( 1, $entry['cards'] );

		// A card kept before 1.1.0 has no `large`, and is read again with it.
		$context = array_key_first( $entry['cards'] );
		unset( $entry['cards'][ $context ]['large'] );
		wp_cache_set( 'card_' . $deck, $entry, Options::CACHE_GROUP );
		self::assertSame( self::price( 75 ), $this->cards()->cards( array( $deck ) )[ $deck ]['price'], 'read again: the product as it is now' );
		$entry = wp_cache_get( 'card_' . $deck, Options::CACHE_GROUP );
		self::assertIsArray( $entry );
		self::assertSame( wp_json_encode( $entry ), wp_json_encode( json_decode( (string) wp_json_encode( $entry ), true ) ), 'scalars and arrays of them alone' );

		// A card kept before 1.3.0 has no `rating`, and is read again with it (#137).
		self::quietly( $deck, '80' );
		unset( $entry['cards'][ $context ]['rating'] );
		wp_cache_set( 'card_' . $deck, $entry, Options::CACHE_GROUP );
		self::assertSame( self::price( 80 ), $this->cards()->cards( array( $deck ) )[ $deck ]['price'], 'read again, for its rating' );

		// The price moved where no hook tells of it: the card is kept until forget() is told, and read again after,
		// so the 85 below is forget()'s doing (the 1.11.0 audit's ALL-L4-3). The ids that are no part's are passed over.
		self::quietly( $deck, '85' );
		self::assertSame( self::price( 80 ), $this->cards()->cards( array( $deck ) )[ $deck ]['price'], 'kept while nothing says it moved' );
		$this->cards()->forget( $deck, 0, -1 );
		self::assertSame( self::price( 85 ), $this->cards()->cards( array( $deck ) )[ $deck ]['price'], 'forgotten, and read again' );
		$this->cards()->forget();
	}

	public function test_a_part_saved_since_is_read_again_whatever_fired(): void {
		global $wpdb;
		$deck = self::product( 'Saved since' );
		$this->cards()->cards( array( $deck ) );
		self::quietly( $deck, '75' );
		// Saved a minute later by something that fires none of WooCommerce's hooks.
		$wpdb->update( $wpdb->posts, array( 'post_modified_gmt' => self::SAVED_SINCE ), array( 'ID' => $deck ) );
		clean_post_cache( $deck );
		self::assertSame( self::price( 75 ), $this->cards()->cards( array( $deck ) )[ $deck ]['price'] );
	}

	public function test_each_thing_that_moves_a_price_or_stock_forgets_the_card(): void {
		$this->service( CardHooks::class )->register();
		$deck  = self::product( 'Moves', array( 'set_manage_stock' => true, 'set_stock_quantity' => 5 ) );
		$price = fn(): string => $this->cards()->cards( array( $deck ) )[ $deck ]['price'];
		$stock = fn(): string => $this->cards()->cards( array( $deck ) )[ $deck ]['stock'];
		update_option( 'woocommerce_stock_format', '' );
		self::assertSame( '5 in stock', $stock() );

		// An order takes two: WooCommerce writes the count without saving the product.
		wc_update_product_stock( $deck, 2, 'decrease' );
		self::assertSame( '3 in stock', $stock(), 'woocommerce_product_set_stock' );

		// The product is saved with a new price.
		$product = wc_get_product( $deck );
		$product->set_regular_price( '60' );
		$product->save();
		self::assertSame( self::price( 60 ), $price(), 'woocommerce_update_product' );

		// A sale starts and ends on schedule: each is told with the IDs, after the prices are written.
		foreach ( array( 'wc_after_products_starting_sales' => '40', 'wc_after_products_ending_sales' => '60' ) as $hook => $now ) {
			$price();
			self::quietly( $deck, $now );
			self::assertNotSame( self::price( (float) $now ), $price(), 'kept until the hook' );
			do_action( $hook, array( $deck ) );
			self::assertSame( self::price( (float) $now ), $price(), $hook );
		}

		// The stock status alone.
		$stock();
		update_post_meta( $deck, '_stock_status', 'outofstock' );
		do_action( 'woocommerce_product_set_stock_status', $deck, 'outofstock', wc_get_product( $deck ) );
		self::assertSame( 'out-of-stock', $this->cards()->cards( array( $deck ) )[ $deck ]['stock_class'], 'woocommerce_product_set_stock_status' );

		// Deleted: nothing is kept of it.
		wp_delete_post( $deck, true );
		self::assertSame( array(), $this->cards()->cards( array( $deck ) ) );
		self::assertFalse( wp_cache_get( 'card_' . $deck, Options::CACHE_GROUP ) );
	}

	public function test_the_hooks_are_the_ones_woocommerce_fires(): void {
		$deck = self::product( 'Kept through junk' );
		$this->cards()->cards( array( $deck ) );
		$hooks = $this->service( CardHooks::class );
		$hooks->register();
		foreach ( array( 'woocommerce_update_product', 'woocommerce_update_product_variation', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status', 'wc_after_products_starting_sales', 'wc_after_products_ending_sales' ) as $hook ) {
			self::assertSame( 10, has_action( $hook, array( $hooks, 'moved' ) ), $hook );
		}
		self::assertSame( 10, has_action( 'deleted_post', array( $hooks, 'deleted' ) ) );
		// What a hook hands over that names no product forgets nothing and fails nothing.
		$hooks->moved( null );
		$hooks->moved( 'draft' );
		$hooks->moved( array() );
		$cards = $this->cards();
		self::assertInstanceOf( WooPartCards::class, $cards );
		$cards->settle();
		self::assertIsArray( wp_cache_get( 'card_' . $deck, Options::CACHE_GROUP ), 'the card is still kept' );
	}

	public function test_a_price_context_has_a_card_of_its_own_and_an_entry_holds_a_few(): void {
		$deck  = self::product( 'In two currencies' );
		$price = fn(): string => $this->cards()->cards( array( $deck ) )[ $deck ]['price'];
		$shops = get_option( 'woocommerce_currency' );
		$cad   = $price();
		update_option( 'woocommerce_currency', 'EUR' );
		$eur = $price();
		self::assertNotSame( $cad, $eur, 'the same number with another currency\'s sign' );
		self::assertCount( 2, wp_cache_get( 'card_' . $deck, Options::CACHE_GROUP )['cards'] );

		// Both are kept: neither is read again.
		self::quietly( $deck, '75' );
		self::assertSame( $eur, $price() );
		update_option( 'woocommerce_currency', $shops );
		self::assertSame( $cad, $price() );

		// A fifth context pushes the oldest out.
		foreach ( array( 'GBP', 'JPY', 'AUD', 'NZD' ) as $currency ) {
			update_option( 'woocommerce_currency', $currency );
			$price();
		}
		self::assertCount( KeptByStamp::CONTEXTS, wp_cache_get( 'card_' . $deck, Options::CACHE_GROUP )['cards'] );
		update_option( 'woocommerce_currency', $shops );
	}

	public function test_where_a_visitor_is_changes_the_price_and_no_address_is_kept(): void {
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_prices_include_tax', 'no' );
		update_option( 'woocommerce_tax_display_shop', 'incl' );
		$rate = \WC_Tax::_insert_tax_rate( array( 'tax_rate_country' => 'CA', 'tax_rate_state' => 'ON', 'tax_rate' => '13.0000', 'tax_rate_name' => 'HST', 'tax_rate_priority' => 1, 'tax_rate_order' => 1, 'tax_rate_class' => '' ) );
		$deck = self::product( 'Taxed' );
		$at   = static function ( string $country, string $state, string $postcode ): void {
			add_filter( 'woocommerce_customer_taxable_address', static fn(): array => array( $country, $state, $postcode, 'Springfield' ), 99 );
		};

		$at( 'CA', 'ON', 'K1A 0B1' );
		$ontario = $this->cards()->cards( array( $deck ) )[ $deck ]['price'];
		self::assertSame( self::price( 56.5 ), $ontario );
		remove_all_filters( 'woocommerce_customer_taxable_address' );
		$at( 'CA', 'AB', 'T5J 0N3' );
		self::assertSame( self::price( 50 ), $this->cards()->cards( array( $deck ) )[ $deck ]['price'], 'no rate in Alberta: a card of its own' );

		$kept = (string) wp_json_encode( wp_cache_get( 'card_' . $deck, Options::CACHE_GROUP ) );
		foreach ( array( 'K1A', 'T5J', 'Springfield' ) as $address ) {
			self::assertStringNotContainsString( $address, $kept );
		}
		remove_all_filters( 'woocommerce_customer_taxable_address' );
		\WC_Tax::_delete_tax_rate( $rate );
	}

	public function test_an_entry_that_is_not_one_is_a_miss(): void {
		$deck = self::product( 'Broken entry' );
		$good = $this->cards()->cards( array( $deck ) );
		foreach ( array( 'text', array( 'stamp' => 'x' ), array( 'cards' => array() ) ) as $entry ) {
			wp_cache_set( 'card_' . $deck, $entry, Options::CACHE_GROUP, 60 );
			self::assertSame( $good, $this->cards()->cards( array( $deck ) ) );
		}
		// The right stamp and a card that lost a field, or whose photo is not one.
		$entry = wp_cache_get( 'card_' . $deck, Options::CACHE_GROUP );
		$key   = array_key_first( $entry['cards'] );
		foreach ( array( array( 'name' => 7 ), array( 'image' => 'photo.jpg' ), array( 'image' => array( 'src' => 'photo.jpg' ) ), array( 'rating' => 4.5 ), array( 'rating' => array( 'average' => '4.5', 'count' => 2 ) ), array( 'rating' => array( 'average' => 4.5 ) ) ) as $broken ) {
			$bad                  = $entry;
			$bad['cards'][ $key ] = $broken + $entry['cards'][ $key ];
			wp_cache_set( 'card_' . $deck, $bad, Options::CACHE_GROUP, 60 );
			self::assertSame( $good, $this->cards()->cards( array( $deck ) ) );
		}
		$bad                  = $entry;
		$bad['cards'][ $key ] = 'a card';
		wp_cache_set( 'card_' . $deck, $bad, Options::CACHE_GROUP, 60 );
		self::assertSame( $good, $this->cards()->cards( array( $deck ) ) );
	}

	public function test_a_steps_cards_cost_a_few_queries_however_many_and_none_once_kept(): void {
		global $wpdb;
		$ids = array();
		for ( $n = 1; $n <= 24; $n++ ) {
			$ids[] = self::product( 'Part ' . $n );
		}
		// A whole-cache cold read: the plugin's cards, WordPress's posts and their meta, and WooCommerce's products' meta.
		$cold = function ( array $some ) use ( $wpdb ): int {
			wp_cache_flush_group( Options::CACHE_GROUP );
			wp_cache_flush_group( 'products' );
			foreach ( $some as $id ) {
				clean_post_cache( $id );
			}
			$before = $wpdb->num_queries;
			self::assertCount( count( $some ), $this->cards()->cards( $some ) );
			return $wpdb->num_queries - $before;
		};
		// Four parts ask what twenty-four ask. Until 1.11.0 WooCommerce read each part's meta with a query of its own,
		// 16 queries for four parts and 36 for twenty-four (the 1.11.0 audit's ALL-L4-4, D-3500).
		// A first read warms what any card asks once a request, whatever the parts (two queries); each read after it
		// starts with the parts' own caches empty again.
		$cold( array( $ids[23] ) );
		$counts = array( $cold( array_slice( $ids, 0, 4 ) ), $cold( $ids ) );
		self::assertSame( array( self::COLD_QUERIES, self::COLD_QUERIES ), $counts, sprintf( 'not a query a part: %d queries for four parts and %d for twenty-four', ...$counts ) );

		$before = $wpdb->num_queries;
		self::assertCount( 24, $this->cards()->cards( $ids ) );
		self::assertSame( 0, $wpdb->num_queries - $before, 'kept' );
	}

	// ROT-S-10: each part's card was one read of the object cache and one write, a round trip a part with Redis. A step's
	// cards are read in one call and written in one.
	public function test_a_steps_cards_are_read_from_the_object_cache_and_kept_in_it_in_one_call_each(): void {
		$ids = array();
		for ( $n = 1; $n <= 4; $n++ ) {
			$ids[] = self::product( 'Part ' . $n );
		}
		$real  = $GLOBALS['wp_object_cache'];
		// Each call the plugin makes, counted, the cache's own work left to it: get_multiple() is the real cache's.
		$count = new class( $real ) {
			/** @var array<string, int> */
			public array $calls = array();

			public function __construct( private object $real ) {}

			/**
			 * @param array<mixed> $args
			 */
			public function __call( string $name, array $args ): mixed {
				// The group is the third argument of set() and the second of the others.
				if ( Options::CACHE_GROUP === ( $args[ 'set' === $name ? 2 : 1 ] ?? null ) ) {
					$this->calls[ $name ] = ( $this->calls[ $name ] ?? 0 ) + 1;
				}
				return $this->real->$name( ...$args );
			}
		};
		$GLOBALS['wp_object_cache'] = $count; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Counted for this read, and put back.
		try {
			self::assertCount( 4, $this->cards()->cards( $ids ) );
		} finally {
			$GLOBALS['wp_object_cache'] = $real; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back.
		}
		self::assertSame( 0, $count->calls['get'] ?? 0, 'no card read alone' );
		self::assertSame( 0, $count->calls['set'] ?? 0, 'no card kept alone' );
		self::assertGreaterThanOrEqual( 1, $count->calls['get_multiple'] ?? 0 );
		self::assertGreaterThanOrEqual( 1, $count->calls['set_multiple'] ?? 0 );
	}

	public function test_brands_are_named_as_the_shop_names_them_in_one_query_and_a_slug_with_no_brand_has_none(): void {
		global $wpdb;
		wp_insert_term( 'Baker &amp; Sons <b>Co</b>', 'product_brand', array( 'slug' => 'baker' ) );
		wp_insert_term( 'Zero', 'product_brand', array( 'slug' => 'zero' ) );
		wp_insert_term( 'Baker', 'product_cat', array( 'slug' => 'retna' ) );

		$seen = array();
		$spy  = static function ( string $sql ) use ( &$seen ): string {
			$seen[] = $sql;
			return $sql;
		};
		add_filter( 'query', $spy );
		$before = $wpdb->num_queries;
		self::assertSame(
			array(
				'baker' => 'Baker & Sons Co',
				'zero'  => 'Zero',
			),
			$this->cards()->brands( array( 'zero', 'baker', 'retna', '', 'baker' ) ),
			'Plain text, and a category of the same slug is no brand.'
		);
		remove_filter( 'query', $spy );
		self::assertSame( 1, $wpdb->num_queries - $before, implode( "\n", $seen ) );
		self::assertStringStartsWith( 'SELECT', ltrim( $seen[0] ), 'And nothing is written: WooCommerce counts no term for it.' );

		$before = $wpdb->num_queries;
		self::assertSame( array(), $this->cards()->brands( array() ) );
		self::assertSame( array(), $this->cards()->brands( array( '' ) ) );
		self::assertSame( 0, $wpdb->num_queries - $before, 'No brand, no query.' );
	}
}
