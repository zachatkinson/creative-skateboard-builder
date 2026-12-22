<?php
/**
 * BareWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\SafeEdge;
use CreativeBranding\SkateboardBuilder\Words\BareWords;
use PHPUnit\Framework\TestCase;

/**
 * #377 (D-3820; spec: The editor (A2)): a graphic need not cover the deck, so where it leaves part of it bare the editor
 * says so as information, with the control that covers it; where it covers the bleed, it says nothing.
 */
final class BareWordsTest extends TestCase {

	public function test_a_covering_graphic_says_nothing_and_one_that_isnt_says_the_rest_stays_bare(): void {
		self::assertSame( '', BareWords::of( array() ) );
		self::assertSame( 'The rest of the deck stays bare maple. Fill to edges, in Adjust, covers the whole deck.', BareWords::of( array( SafeEdge::Nose ) ) );
		self::assertSame( BareWords::of( array( SafeEdge::Nose ) ), BareWords::of( SafeEdge::cases() ) );
	}
}
