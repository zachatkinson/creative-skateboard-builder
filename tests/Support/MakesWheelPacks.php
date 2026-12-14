<?php
/**
 * What the mixed packs' tests share: a shop manager, a part and a kit that offers it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * For an IntegrationTestCase: a shop manager signed in, the pack's posted fields and the import's and check's options
 * cleared after, and a part and a kit made to order (D-1901 to D-1903).
 */
trait MakesWheelPacks {

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
	}

	public function tear_down(): void {
		unset( $_POST['cbuild_pack'], $_POST['cbuild_pack_wheels'], $_POST['cbuild_pack_mixed'], $_POST['product-type'], $GLOBALS['product_object'] );
		delete_option( Options::IMPORT );
		delete_option( Options::CHECK_RUN );
		parent::tear_down();
	}

	/**
	 * A part, published unless said.
	 *
	 * @param string $name   Its name.
	 * @param string $sku    Its SKU.
	 * @param string $status Its status.
	 */
	private static function product( string $name, string $sku = '', string $status = 'publish' ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( '40' );
		$product->set_sku( $sku );
		$product->set_status( $status );
		$product->save();
		return $product;
	}

	/**
	 * A kit whose wheels slot takes the products given, and its deck slot too where any are given.
	 *
	 * @param list<int> $wheels The wheels slot's products.
	 * @param list<int> $decks  The deck slot's products.
	 * @return int The kit product's ID.
	 */
	private static function kit( array $wheels, array $decks = array() ): int {
		return KitFactory::taking( array() === $decks ? array( 'wheels' => $wheels ) : array( 'wheels' => $wheels, 'deck' => $decks ) );
	}
}
