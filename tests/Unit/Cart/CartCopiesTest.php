<?php
/**
 * The cart's rules written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's cart minors: rules each written twice, now read from one place.
 */
final class CartCopiesTest extends TestCase {

	// SRV-5: Edit build and Choose risers each wrote the address that opens a build in the cart.
	public function test_a_carts_link_to_a_build_is_made_in_one_place(): void {
		self::assertSame( array( 'Cart/CartBuildAddress.php' ), SourceCode::holding( 'cart: true' ) );
		// The 1.14.0 re-read's RR-F-2: and that place wrote it by hand, where FRT-201 made `BuildLink::address()` the one
		// writer of a build link's address.
		self::assertSame( array(), SourceCode::holding( 'BuildLink::PARAM =>' ), 'no build link written by hand' );
		self::assertStringContainsString( '->address( KitAddress::of(', SourceCode::code( 'src/Cart/CartBuildAddress.php' ) );
	}

	// SRV-63: the kit's line read its build and kit for its entries, then again for its warnings.
	public function test_the_kits_line_reads_its_build_and_kit_once(): void {
		$code = SourceCode::code( 'src/Cart/KitLineData.php' );
		self::assertSame( 1, substr_count( $code, 'LineRoles::build(' ) );
		self::assertSame( 1, substr_count( $code, '->kit(' ) );
		self::assertStringNotContainsString( 'KitLineEntries::of(', $code );
	}

	// SRV-64: the classic cart and the Store API each built what the carts show of a line.
	public function test_what_the_carts_show_of_a_line_is_built_in_one_place(): void {
		self::assertSame( array(), SourceCode::holding( 'KitPlace::of( $item )' ) );
		self::assertSame( array( 'Cart/KitPlace.php' ), SourceCode::holding( 'new LineShown( $line->told( ... ), ' ) );
	}

	// SRV-67, SRV-68: the gone graphic's test and the sent picks each read twice in one class.
	public function test_the_graphics_cart_hooks_read_each_rule_once(): void {
		self::assertSame( 1, substr_count( SourceCode::code( 'src/Cart/GraphicCartHooks.php' ), ')()->gone(' ) );
		self::assertSame( 1, substr_count( SourceCode::code( 'src/Cart/GraphicCartAnswer.php' ), 'BuildRequestKeys::PICKS' ) );
	}
}
