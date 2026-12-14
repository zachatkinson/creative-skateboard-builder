<?php
/**
 * Whose pack a part takes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\PackHolder;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B5-6 (D-2338): the 3D view's packs and the Catalogue check's each said whose pack a
 * part takes, so the check could say of a pack what the view does not draw (D-2171).
 */
final class PackHolderTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_post_types'], $GLOBALS['cbuild_test_post_parents'] );
	}

	public function test_a_size_takes_its_products_pack_and_any_other_part_its_own(): void {
		$GLOBALS['cbuild_test_post_types']   = array(
			11 => 'product_variation',
			12 => 'product_variation',
			13 => false,
		);
		$GLOBALS['cbuild_test_post_parents'] = array(
			11 => 10,
			20 => 99,
		);
		self::assertSame( 10, PackHolder::of( 11 ), 'a size: its product' );
		self::assertSame( 12, PackHolder::of( 12 ), 'a size with no product: itself' );
		self::assertSame( 20, PackHolder::of( 20 ), 'a product: itself, whatever its post\'s parent' );
		self::assertNull( PackHolder::of( 13 ), 'no such post' );
	}

	public function test_the_view_and_the_check_both_ask_here(): void {
		// Read by SourceCode, comments left out, in any spacing (the 1.11.0 release audit's ALL-K2-26).
		self::assertSame( array( 'Adapter/WooWheelPacks.php', 'Adapter/WpWheelPacks.php' ), SourceCode::holding( 'PackHolder::of(' ) );
		foreach ( array( 'src/Adapter/WpWheelPacks.php', 'src/Adapter/WooWheelPacks.php' ) as $file ) {
			self::assertDoesNotMatchRegularExpression( '/\bpost_parent\b|get_parent_id\s*\(|is_type\(\s*[\'"]variation[\'"]\s*\)/', SourceCode::code( $file ), $file );
		}
	}
}
