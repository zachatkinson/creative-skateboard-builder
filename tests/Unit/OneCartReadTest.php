<?php
/**
 * WooCommerce's cart is reached in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * D-1216: `WC()->cart` is null on a request that loaded no cart, so it is read through `Support\ShopCart` alone. The
 * 1.10.0 audit's ALL-F-4 found one read beside it, in `Cart\GraphicCartHooks`; ALL-E11 found a count written twice
 * with only a comment between them (D-2984).
 */
final class OneCartReadTest extends TestCase {

	public function test_no_class_but_shop_cart_reads_the_cart_from_woocommerce(): void {
		// Code alone, read by SourceCode: a comment may name it.
		$found = array_values( array_filter( SourceCode::matching( '/WC\(\)\s*->\s*cart\b/' ), static fn( string $file ): bool => 'ShopCart.php' !== basename( $file ) ) );
		self::assertSame( array(), $found );
	}

	public function test_a_handover_reads_as_many_graphics_as_an_owners_list_does(): void {
		// Each cap read as written in its class (the after-fixes review's T-1, D-3629), where the test read the private
		// constants by reflection.
		$most = static function ( string $file ): string {
			self::assertSame( 1, preg_match( '/\bconst int MOST = (\d+);/', SourceCode::code( $file ), $found ), $file );
			return $found[1];
		};
		self::assertSame( $most( 'src/Adapter/PostGraphics.php' ), $most( 'src/Adapter/PostGraphicHandover.php' ) );
	}
}
