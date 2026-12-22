<?php
/**
 * Which cart line is a deck bought alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\AloneLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #374 (D-3810): a line that carries the graphic and no build's slot is a deck bought alone; a complete's deck line
 * carries its slot, and a plain line no graphic. The 1.13.0 audit's SEC-1 (D-3873) holds its quantity by it.
 */
#[CoversClass( AloneLine::class )]
final class AloneLineTest extends TestCase {

	public function test_a_line_with_the_graphic_and_no_slot_is_a_deck_bought_alone(): void {
		$line  = new GraphicLine( str_repeat( 'a', 32 ), 9, 12, new Placement( 0, 0, 215900, 0 ), 300, 215900, 812800 );
		$alone = array( GraphicLineKeys::CART => $line->toArray() );
		self::assertSame( $line->token, AloneLine::graphic( $alone )?->token );
		self::assertNull( AloneLine::graphic( $alone + array( Options::CART_SLOT => 'deck' ) ), 'a complete\'s deck line' );
		self::assertNull( AloneLine::graphic( array( 'quantity' => 1 ) ), 'a plain line' );
		self::assertNull( AloneLine::graphic( null ), 'no line' );
	}
}
