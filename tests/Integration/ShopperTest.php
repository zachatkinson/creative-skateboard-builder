<?php
/**
 * The shopper's session and customer, made in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\Shopper;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use WC_Customer;

/**
 * Spec (Cart, checkout and orders; D-138): where WooCommerce has loaded no customer, the shopper is made as
 * `wc_load_cart()` makes them, and only where the caller needs them; the cart is not made (the 1.6.0 audit's S4-11,
 * D-1213).
 */
final class ShopperTest extends CartTestCase {

	public function test_a_customer_is_made_only_where_needed_and_one_loaded_is_kept(): void {
		$kept = array( WC()->customer, WC()->cart, WC()->session );
		try {
			self::assertSame( WC()->customer, Shopper::ensure( false ), 'one WooCommerce loaded is the one, needed or not' );

			WC()->customer = null;
			WC()->cart     = null;
			WC()->session  = null;
			self::assertNull( Shopper::ensure( false ), 'a guest with no session is given none' );
			self::assertNull( WC()->customer );
			self::assertNull( WC()->session );

			$made = Shopper::ensure( true );
			self::assertInstanceOf( WC_Customer::class, $made );
			self::assertSame( $made, WC()->customer, 'the request\'s customer, for what asks after it' );
			self::assertNotNull( WC()->session, 'with the session it reads from' );
			self::assertNull( WC()->cart, 'and no cart' );
			self::assertSame( $made, Shopper::ensure( true ), 'made once a request' );
		} finally {
			[ WC()->customer, WC()->cart, WC()->session ] = $kept;
		}
	}
}
