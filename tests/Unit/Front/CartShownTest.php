<?php
/**
 * Whether a product's page draws WooCommerce's Add to cart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\CartShown;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #419 (D-4122): a simple product's Add to cart is on the page while its form's action is, a variable product's while
 * the chosen variation's button is, and any other type's always; each reads only its own action.
 */
#[CoversClass( CartShown::class )]
final class CartShownTest extends TestCase {

	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_actions'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_actions'] );
	}

	public function test_each_type_reads_its_own_action(): void {
		self::assertFalse( CartShown::drawn( 'simple' ), 'a simple product with its form taken off' );
		self::assertFalse( CartShown::drawn( 'variable' ), 'a variable product with its button taken off' );
		self::assertTrue( CartShown::drawn( 'grouped' ), 'a type the plugin never takes off' );

		add_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
		self::assertTrue( CartShown::drawn( 'simple' ) );
		self::assertFalse( CartShown::drawn( 'variable' ), 'the simple form is not the variation\'s button' );

		unset( $GLOBALS['cbuild_test_actions'] );
		add_action( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button', 20 );
		self::assertTrue( CartShown::drawn( 'variable' ) );
		self::assertFalse( CartShown::drawn( 'simple' ), 'the variation\'s button is not the simple form' );
	}

	public function test_another_callback_on_the_same_action_is_not_add_to_cart(): void {
		add_action( 'woocommerce_simple_add_to_cart', 'woocommerce_single_variation_add_to_cart_button', 30 );
		add_action( 'woocommerce_single_variation', 'woocommerce_simple_add_to_cart', 20 );
		self::assertFalse( CartShown::drawn( 'simple' ) );
		self::assertFalse( CartShown::drawn( 'variable' ) );
	}
}
