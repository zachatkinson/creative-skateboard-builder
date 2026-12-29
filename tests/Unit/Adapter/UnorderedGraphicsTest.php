<?php
/**
 * Which graphics no order holds: one condition, read by the plugin and the lane reset.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\UnorderedGraphics;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's ALL-I2-10 (D-3520): `tools/lane-reset.php` restated the query `PostGraphics::unordered()`
 * counts by, so a change to the rule there would have the reset delete the wrong graphics or miss some.
 */
final class UnorderedGraphicsTest extends TestCase {

	public function test_the_graphics_no_order_holds_are_named_once_and_both_readers_take_that(): void {
		self::assertSame(
			array(
				'post_type'   => GraphicKeys::POST_TYPE,
				'post_status' => 'private',
				'post_parent' => 0,
			),
			UnorderedGraphics::QUERY
		);
		// Read as code, so a comment naming the condition is not a reader (the 1.14.0 audit's TUNIT-15).
		foreach ( array( 'src/Adapter/PostGraphics.php', 'tools/lane-reset.php' ) as $file ) {
			$code = SourceCode::code( $file );
			self::assertStringContainsString( 'UnorderedGraphics::QUERY', $code, $file . ' reads the condition from its home' );
			self::assertDoesNotMatchRegularExpression( "/'post_parent'\\s*=>\\s*0\\b/", $code, $file . ' writes the condition again' );
		}
	}
}
