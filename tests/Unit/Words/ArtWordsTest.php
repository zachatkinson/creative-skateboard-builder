<?php
/**
 * ArtWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SafeEdge;
use CreativeBranding\SkateboardBuilder\Words\ArtWords;
use PHPUnit\Framework\TestCase;

/**
 * The editor says the resolution at print size and what it means in each band, and names the edges a graphic reaches
 * past the safe area (spec: The editor (A2)).
 */
final class ArtWordsTest extends TestCase {

	// #323 (D-3171, D-3182): the band first, the figure after, and the advice names the editor's own controls; nothing
	// tells the shopper to find a larger image.
	public function test_each_band_says_what_it_means_then_its_resolution_and_names_the_editors_controls(): void {
		self::assertSame( 'It will print sharp: 1,309 DPI at print size.', ArtWords::resolution( self::placed( 1309, PrintBand::Sharp ) ) );
		self::assertSame( 'It may print a little soft: 199 DPI at print size. Smaller or Fit to deck makes it sharper, or you can order it as it is.', ArtWords::resolution( self::placed( 199, PrintBand::Soft ) ) );
		self::assertSame( 'It is too low in resolution to print: 99 DPI at print size. Make it smaller with Smaller or Fit to deck.', ArtWords::resolution( self::placed( 99, PrintBand::Low ) ) );
		foreach ( PrintBand::cases() as $band ) {
			self::assertStringNotContainsString( 'larger image', ArtWords::resolution( self::placed( 150, $band ) ) );
		}
	}

	// The pre-audit walkthrough's defect 10 (D-3297): a graphic already at Fit to deck, or smaller, is made no sharper by
	// it, so the advice names Smaller alone.
	public function test_the_advice_names_fit_to_deck_only_where_it_would_make_the_graphic_sharper(): void {
		self::assertSame( 'It may print a little soft: 126 DPI at print size. Smaller makes it sharper, or you can order it as it is.', ArtWords::resolution( self::placed( 126, PrintBand::Soft ), false ) );
		self::assertSame( 'It is too low in resolution to print: 62 DPI at print size. Make it smaller with Smaller.', ArtWords::resolution( self::placed( 62, PrintBand::Low ), false ) );
		self::assertSame( 'It will print sharp: 309 DPI at print size.', ArtWords::resolution( self::placed( 309, PrintBand::Sharp ), false ) );
		self::assertSame( ArtWords::resolution( self::placed( 126, PrintBand::Soft ) ), ArtWords::resolution( self::placed( 126, PrintBand::Soft ), true ), 'named unless said' );
	}

	public function test_a_graphic_inside_the_safe_area_says_nothing_and_one_past_it_names_each_edge(): void {
		self::assertSame( '', ArtWords::safe( self::placed( 309, PrintBand::Sharp ) ) );
		self::assertSame(
			'Part of your graphic is outside the safe area at the nose. It may be cut off there.',
			ArtWords::safe( self::placed( 309, PrintBand::Sharp, SafeEdge::Nose ) )
		);
		self::assertSame(
			'Part of your graphic is outside the safe area at the tail, the left rail and the right rail. It may be cut off there.',
			ArtWords::safe( self::placed( 309, PrintBand::Sharp, SafeEdge::Tail, SafeEdge::Left, SafeEdge::Right ) )
		);
	}

	// A4's audit, F14 (D-2702): each edge is said in the sentence's context, so a language may put it as the sentence
	// needs, as French does with "au nez", without that wording reaching an edge said anywhere else.
	public function test_each_edge_is_translated_in_the_safe_area_sentences_context_alone(): void {
		try {
			$GLOBALS['cbuild_test_translations'] = array( 'the nose' => 'le nez' );
			$GLOBALS['cbuild_test_translated']   = array( 'an edge of the deck, after "outside the safe area at"' => array( 'the nose' => 'au nez', 'the left rail' => 'au rail gauche' ) );
			self::assertSame(
				'Part of your graphic is outside the safe area at au nez and au rail gauche. It may be cut off there.',
				ArtWords::safe( self::placed( 309, PrintBand::Sharp, SafeEdge::Nose, SafeEdge::Left ) )
			);
		} finally {
			unset( $GLOBALS['cbuild_test_translations'], $GLOBALS['cbuild_test_translated'] );
		}
	}

	/**
	 * A placement, checked as given.
	 *
	 * @param int       $dpi      Dots an inch at print size.
	 * @param PrintBand $band     Its band.
	 * @param SafeEdge  ...$edges The safe area's edges it crosses.
	 */
	private static function placed( int $dpi, PrintBand $band, SafeEdge ...$edges ): PlacedArt {
		return new PlacedArt( new Placement( 0, 0, 100000, 0 ), $dpi, $band, array_values( $edges ) );
	}
}
