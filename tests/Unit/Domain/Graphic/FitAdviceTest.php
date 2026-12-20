<?php
/**
 * Whether Fit to deck would make a placed graphic sharper.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\FitAdvice;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's 1.11.0 review, #364 (D-3710): the editor's advice and the review's error summary ask one rule whether Fit to
 * deck would make the graphic sharper (D-3297). A 1,000 by 4,000 px graphic on an 8.0 by 32 in deck.
 */
final class FitAdviceTest extends TestCase {

	public function test_fit_to_deck_sharpens_only_a_graphic_placed_wider_than_it_places_one(): void {
		$deck = new DeckSize( 203200, 812800, array() );
		$art  = new ArtSize( 1000, 4000 );
		$fit  = Framing::fit( $deck, $art, 0 );
		self::assertFalse( FitAdvice::sharpens( $deck, $art, $fit ), 'at Fit to deck, as every upload starts' );
		self::assertFalse( FitAdvice::sharpens( $deck, $art, new Placement( 0, 0, $fit->width - 1, 0 ) ), 'smaller than Fit to deck' );
		self::assertTrue( FitAdvice::sharpens( $deck, $art, new Placement( 0, 0, $fit->width + 1, 0 ) ), 'a micrometre wider' );
		self::assertTrue( FitAdvice::sharpens( $deck, $art, Framing::fill( $deck, $art, 0 ) ), 'filled' );
		// Turned a quarter, Fit to deck's width is the turned one's, not the upright one's.
		$turned = Framing::fit( $deck, $art, 90 );
		self::assertNotSame( $fit->width, $turned->width );
		self::assertFalse( FitAdvice::sharpens( $deck, $art, $turned ), 'at Fit to deck turned' );
		self::assertTrue( FitAdvice::sharpens( $deck, $art, new Placement( 0, 0, $turned->width + 1, 90 ) ) );
		self::assertTrue( FitAdvice::sharpens( $deck, $art, new Placement( 0, 0, $fit->width + 1, 90 ) ), 'the upright width, wider than the turned fit, at the turn' );
	}
}
