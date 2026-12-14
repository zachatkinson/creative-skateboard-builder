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
 * #343 (D-3172, D-3181; spec: The editor (A2)): where the graphic leaves part of the bleed bare, the editor names the
 * edges and the control that covers them; where it covers the bleed, it says nothing.
 */
final class BareWordsTest extends TestCase {

	public function test_a_covering_graphic_says_nothing_and_one_that_isnt_names_each_bare_edge(): void {
		self::assertSame( '', BareWords::of( array() ) );
		self::assertSame( 'Your graphic leaves the nose blank. Fill to edges covers the whole deck.', BareWords::of( array( SafeEdge::Nose ) ) );
		self::assertSame(
			'Your graphic leaves the nose, the tail, the left rail and the right rail blank. Fill to edges covers the whole deck.',
			BareWords::of( SafeEdge::cases() )
		);
	}

	// As the safe area's line (D-2702): each edge in this sentence's own context, so a language may put it as it needs.
	public function test_each_edge_is_translated_in_the_blank_edge_sentences_context_alone(): void {
		try {
			$GLOBALS['cbuild_test_translations'] = array( 'the tail' => 'la queue' );
			$GLOBALS['cbuild_test_translated']   = array( 'an edge of the deck, in "Your graphic leaves %s blank"' => array( 'the tail' => 'la queue vide', 'the right rail' => 'le rail droit vide' ) );
			self::assertSame(
				'Your graphic leaves la queue vide and le rail droit vide blank. Fill to edges covers the whole deck.',
				BareWords::of( array( SafeEdge::Tail, SafeEdge::Right ) )
			);
		} finally {
			unset( $GLOBALS['cbuild_test_translations'], $GLOBALS['cbuild_test_translated'] );
		}
	}
}
