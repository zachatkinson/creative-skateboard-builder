<?php
/**
 * A deck that takes the shopper's graphic, in the shop's lists of products.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\ArtworkLoop;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Product;

/**
 * The M23 audit's F9 (D-4017): the deck's page sells a deck that takes the shopper's graphic only with artwork (#373,
 * D-3808), but the shop's lists (archives, related products, the Product Collection block) still offered its Add to
 * cart, which the server then refused. There the button says Add artwork to this board and goes to the deck's page,
 * with no add from the list. Every other product keeps WooCommerce's.
 */
final class ArtworkLoopTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\StocksDecksAndTrucks;

	private int $taking;

	private int $plain;

	public function set_up(): void {
		parent::set_up();
		[ $decks, $trucks ] = self::deckAndTruckCategories();
		[ $this->taking, $this->plain ] = $this->takingAndPlain( $decks );
		KitFactory::kit(
			'Complete',
			array(
				Options::META_KIT_SLOTS    => self::deckAndTruckSlots( $decks, $trucks ),
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'own_graphic'    => true,
				),
			)
		);
		$this->service( ArtworkLoop::class )->register();
	}

	public function tear_down(): void {
		$loop = $this->service( ArtworkLoop::class );
		remove_filter( 'woocommerce_product_add_to_cart_url', array( $loop, 'url' ), 20 );
		remove_filter( 'woocommerce_product_add_to_cart_text', array( $loop, 'text' ), 20 );
		remove_filter( 'woocommerce_product_add_to_cart_description', array( $loop, 'description' ), 20 );
		remove_filter( 'woocommerce_product_supports', array( $loop, 'supports' ), 20 );
		// The loop's product, set as a theme's loop sets it, so no later test reads this one (TINT-2).
		unset( $GLOBALS['product'] );
		parent::tear_down();
	}

	public function test_a_deck_sold_only_with_artwork_links_from_a_list_to_its_page_with_add_artwork(): void {
		$deck = self::product( $this->taking );
		self::assertSame( 'Add artwork to this board', $deck->add_to_cart_text() );
		self::assertSame( get_permalink( $this->taking ), $deck->add_to_cart_url(), 'its page, where the artwork is added' );
		self::assertFalse( $deck->supports( 'ajax_add_to_cart' ), 'no add from the list' );
		self::assertSame( 'Add artwork to this board: “Blank deck 8.25”', $deck->add_to_cart_description() );
		$html = self::loop( $deck );
		self::assertStringContainsString( '>Add artwork to this board<', $html );
		self::assertStringContainsString( 'href="' . esc_url( (string) get_permalink( $this->taking ) ) . '"', $html );
		self::assertStringNotContainsString( 'ajax_add_to_cart', $html );
		self::assertStringNotContainsString( 'add-to-cart=', $html );
	}

	public function test_a_plain_blank_keeps_woocommerces_add_to_cart_in_a_list(): void {
		$deck = self::product( $this->plain );
		self::assertSame( 'Add to cart', $deck->add_to_cart_text() );
		self::assertStringContainsString( 'add-to-cart=' . $this->plain, $deck->add_to_cart_url() );
		self::assertTrue( $deck->supports( 'ajax_add_to_cart' ) );
		self::assertStringContainsString( 'ajax_add_to_cart', self::loop( $deck ) );
	}

	/**
	 * A product.
	 *
	 * @param int $id Its ID.
	 */
	private static function product( int $id ): WC_Product {
		$product = wc_get_product( $id );
		self::assertInstanceOf( WC_Product::class, $product );
		return $product;
	}

	/**
	 * The list's Add to cart, as WooCommerce's loop template prints it.
	 *
	 * @param WC_Product $product The product.
	 */
	private static function loop( WC_Product $product ): string {
		$GLOBALS['product'] = $product;
		ob_start();
		woocommerce_template_loop_add_to_cart();
		return (string) ob_get_clean();
	}
}
