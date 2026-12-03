<?php
/**
 * The cart, and what each of its lines is of a build, read one way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\LineRoles;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use WC_Product_Simple;

/**
 * Spec (Cart, checkout and orders): every hook of the cart reads the cart through one null-safe accessor, and a
 * line's role, kit or part, through one reader (the 1.6.0 audit's S4-3, D-1216).
 */
final class LineRolesTest extends CartTestCase {

	public function test_each_line_is_read_as_its_builds_kit_or_part_and_a_missing_cart_as_empty(): void {
		$plain = new WC_Product_Simple();
		$plain->set_name( 'Wax' );
		$plain->set_status( 'publish' );
		$plain->set_regular_price( '3' );
		$plain->save();
		self::assertSame( 201, $this->store( array( 'id' => $this->kit, 'quantity' => 1, 'cbuild' => array( 'picks' => $this->picks() ) ) )->get_status() );
		$loose = (string) WC()->cart->add_to_cart( $plain->get_id() );

		self::assertSame( WC()->cart, ShopCart::held() );
		$items = ShopCart::items();
		self::assertSame( WC()->cart->get_cart(), $items );
		$roles = array();
		foreach ( $items as $key => $item ) {
			$roles[ $key ] = LineRoles::role( $item );
		}
		self::assertSame( array( Options::ROLE_KIT => 1, Options::ROLE_PART => count( $this->picks() ), '' => 1 ), array_count_values( $roles ) );
		$kit  = (string) array_search( Options::ROLE_KIT, $roles, true );
		$part = (string) array_search( Options::ROLE_PART, $roles, true );
		self::assertSame( $items[ $kit ], ShopCart::item( $kit ) );
		self::assertSame( array(), ShopCart::item( 'no-such-line' ) );
		self::assertNotNull( LineRoles::build( $items[ $kit ] ) );
		self::assertNull( LineRoles::build( $items[ $part ] ), 'a part carries no build of its own' );
		self::assertSame( $items[ $kit ], LineRoles::kit( $items[ $part ] ), 'a part\'s kit, from the cart' );
		self::assertSame( $items[ $kit ], LineRoles::kit( $items[ $part ], $items ), 'or from the lines handed in' );
		self::assertSame( array(), LineRoles::kit( $items[ $loose ] ) );
		self::assertSame( array(), LineRoles::kit( $items[ $kit ] ), 'a kit is no part' );

		$broken                          = $items[ $part ];
		$broken[ Options::CART_PARENT ] = $loose;
		self::assertSame( '', LineRoles::role( $broken ), 'a part whose kit line carries no build is of none' );
		self::assertSame( '', LineRoles::role( 'not a line' ) );

		$cart          = WC()->cart;
		WC()->cart     = null;
		try {
			self::assertNull( ShopCart::held() );
			self::assertSame( array(), ShopCart::items(), 'a request with no cart reads as an empty one' );
			self::assertSame( array(), ShopCart::item( $kit ) );
			self::assertSame( array(), LineRoles::kit( $items[ $part ] ) );
		} finally {
			WC()->cart = $cart;
		}
	}
}
