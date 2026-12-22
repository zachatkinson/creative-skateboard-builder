<?php
/**
 * What a request judged of the decks added alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\DeckAloneLines;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #374 (D-3810): the line judged for a deck added alone is kept by the deck's ID, for artwork required to let it
 * through and its cart line to carry it; any other deck has none.
 */
#[CoversClass( DeckAloneLines::class )]
final class DeckAloneLinesTest extends TestCase {

	public function test_a_deck_judged_keeps_its_line_and_no_other_deck_has_one(): void {
		$lines = new DeckAloneLines();
		self::assertNull( $lines->of( 12 ) );
		$line = new GraphicLine( str_repeat( 'a', 32 ), 9, 12, new Placement( 0, 0, 215900, 0 ), 300, 215900, 812800 );
		$lines->keep( 12, $line );
		self::assertSame( $line, $lines->of( 12 ) );
		self::assertNull( $lines->of( 13 ) );
	}
}
