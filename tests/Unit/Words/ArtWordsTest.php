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

	public function test_each_band_says_its_resolution_and_what_it_means(): void {
		self::assertSame( '1,309 DPI at print size. It will print sharp.', ArtWords::resolution( self::placed( 1309, PrintBand::Sharp ) ) );
		self::assertSame( '210 DPI at print size. It may print soft: make it smaller, or upload a larger image.', ArtWords::resolution( self::placed( 210, PrintBand::Soft ) ) );
		self::assertSame( '120 DPI at print size. That is too low to print: make it smaller, or upload a larger image.', ArtWords::resolution( self::placed( 120, PrintBand::Low ) ) );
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
