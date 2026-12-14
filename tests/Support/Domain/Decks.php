<?php
/**
 * The decks the graphic's tests draw on.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Domain;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits;
use PHPUnit\Framework\Assert;

/**
 * An 8.25 by 32 in deck for placing a graphic, and a layout on the largest deck printed, each of which tests wrote
 * of their own (the 1.11.0 release audit's ALL-K3-11).
 */
final class Decks {

	/**
	 * An 8.25 by 32 in deck's width, in micrometres.
	 */
	public const int WIDTH = 209550;

	/**
	 * Its length.
	 */
	public const int LENGTH = 812800;

	/**
	 * The 8.25 by 32 in deck, ends round: its bleed 8.5 by 32.25 in, 107,950 to each rail and 409,575 to each tip.
	 */
	public static function usual(): DeckSize {
		return new DeckSize( self::WIDTH, self::LENGTH, array() );
	}

	/**
	 * A layout on the 8.5 by 32.5 in deck, `PrintLimits::DECK`, of a 2,000 by 4,000 pixel graphic placed this wide.
	 *
	 * @param int $placed The graphic's placed width, in micrometres.
	 * @param int $turn   Its turn, in degrees.
	 * @param int $dpi    The print's DPI.
	 */
	public static function layout( int $placed, int $turn = 0, int $dpi = 300 ): PrintLayout {
		$layout = PrintLayout::of( new GraphicLine( str_repeat( 'a', 32 ), 1, 2, new Placement( 0, 0, $placed, $turn ), 300, PrintLimits::DECK[0], PrintLimits::DECK[1] ), new ArtSize( 2000, 4000 ), $dpi, 125 );
		Assert::assertNotNull( $layout );
		return $layout;
	}
}
