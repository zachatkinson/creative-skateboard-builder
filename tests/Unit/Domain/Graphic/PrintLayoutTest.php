<?php
/**
 * PrintLayout.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): the print file is the cut line plus the bleed at the shop's
 * resolution, the graphic scaled, turned and set where it was placed, and cropped to the file (D-2207).
 */
final class PrintLayoutTest extends TestCase {

	public function test_an_8_5_by_32_deck_at_300_dpi_with_an_eighth_bleed(): void {
		$layout = PrintLayout::of( self::line( '0,0,215900,0' ), new ArtSize( 2550, 9600 ), 300, 125 );
		self::assertNotNull( $layout );
		self::assertSame(
			array( 2625, 9675, 2550, 9600, 1312, 4837, 0, 300 ),
			array( $layout->width, $layout->height, $layout->artWidth, $layout->artHeight, $layout->x, $layout->y, $layout->turn, $layout->dpi ),
			'(8.5 + 0.25) in by (32 + 0.25) in at 300; the art its own size; its middle the file\'s'
		);
	}

	public function test_the_graphic_is_set_where_it_was_placed_scaled_and_turned(): void {
		// 1 in right and 2 in toward the tail, 4 in wide, a 3 by 1 image turned 90 degrees, at 150 DPI, no bleed.
		$layout = PrintLayout::of( self::line( '25400,50800,101600,90' ), new ArtSize( 300, 100 ), 150, 0 );
		self::assertNotNull( $layout );
		self::assertSame(
			array( 1275, 4800, 600, 200, 637 + 150, 2400 + 300, 90 ),
			array( $layout->width, $layout->height, $layout->artWidth, $layout->artHeight, $layout->x, $layout->y, $layout->turn )
		);
		$left = PrintLayout::of( self::line( '-25400,-50800,101600,0' ), new ArtSize( 300, 100 ), 150, 0 );
		self::assertSame( array( 637 - 150, 2400 - 300 ), array( $left?->x, $left?->y ), 'left and toward the nose' );
	}

	// #343 (D-3172): a placement kept covering the deck past its middle's old hold is the one the proof draws and the
	// print file sets, its middle off the sheet's: the order's line holds what the check kept, as written.
	public function test_a_graphic_kept_covering_the_deck_past_its_middles_old_hold_is_set_where_it_was_kept(): void {
		$deck = new DeckSize( 209550, 812800, array() );
		$art  = new ArtSize( 3030, 4290 );
		$kept = PlacedArt::check( $deck, $art, new Placement( -599971, 0, 1000000, 90 ) );
		self::assertSame( '-599971,0,1000000,90', $kept->placement->written(), 'kept as sent' );
		$layout = PrintLayout::of( GraphicLine::of( 1, 2, 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa', $kept, $deck ), $art, 100, 125 );
		// 599,971 micrometres at 100 DPI is 2,362.09 pixels: left of the sheet's middle, 425 of its 850.
		self::assertSame( array( 425 - 2362, 1612, 3937, 5574, 90 ), array( $layout?->x, $layout?->y, $layout?->artWidth, $layout?->artHeight, $layout?->turn ) );
	}

	public function test_lengths_round_to_the_nearest_pixel(): void {
		// 8.5 in plus 2 thousandths of bleed each side at 150 DPI: 1275.6 pixels; 32.004 in: 4800.6.
		$layout = PrintLayout::of( self::line( '127,-127,25400,0' ), new ArtSize( 3, 2 ), 150, 2 );
		self::assertSame( array( 1276, 4801 ), array( $layout?->width, $layout?->height ) );
		self::assertSame( array( 150, 100 ), array( $layout?->artWidth, $layout?->artHeight ) );
		// 127 micrometres at 150 DPI is 0.75 pixel: 1 across, -1 along.
		self::assertSame( array( 638 + 1, 2400 - 1 ), array( $layout?->x, $layout?->y ) );
		$half = PrintLayout::of( self::line( '0,0,25400,0' ), new ArtSize( 2, 1 ), 151, 0 );
		self::assertSame( 76, $half?->artHeight, '75.5 rounds up' );
		$tiny = PrintLayout::of( self::line( '0,0,6350,0' ), new ArtSize( 1, 1000 ), 150, 0 );
		self::assertSame( array( 38, 38000 ), array( $tiny?->artWidth, $tiny?->artHeight ), '37.5 rounds up, and the height follows the rounded width' );
		$flat = PrintLayout::of( self::line( '0,0,6350,0' ), new ArtSize( 1000, 1 ), 150, 0 );
		self::assertSame( 1, $flat?->artHeight, 'never under a pixel' );
		$hair = PrintLayout::of( self::line( '0,0,1,0' ), new ArtSize( 1, 1 ), 150, 0 );
		self::assertSame( array( 1, 1 ), array( $hair?->artWidth, $hair?->artHeight ), 'a micrometre wide is still a pixel' );
	}

	public function test_a_file_over_the_most_pixels_is_refused(): void {
		self::assertSame( 120000000, PrintLayout::MOST );
		self::assertNotNull( PrintLayout::of( self::line( '0,0,215900,0' ), new ArtSize( 10, 10 ), 600, 125 ), 'about 102 megapixels' );
		self::assertNull( PrintLayout::of( self::line( '0,0,215900,0' ), new ArtSize( 10, 10 ), 700, 500 ) );
		// 10,000 by 12,000 pixels exactly is taken, one more row is not.
		self::assertNotNull( PrintLayout::of( self::line( '0,0,25400,0', 254000, 304800 ), new ArtSize( 10, 10 ), 1000, 0 ) );
		self::assertNull( PrintLayout::of( self::line( '0,0,25400,0', 254000, 304826 ), new ArtSize( 10, 10 ), 1000, 0 ) );
	}

	public function test_a_graphic_resized_past_the_most_pixels_is_refused(): void {
		// A4's audit, A-3 (D-2688): a graphic placed four decks wide on a 32 in deck, at 600 DPI, is 76,800 pixels
		// square once resized, 5.9 gigapixels, though the file itself is 102 megapixels.
		self::assertNull( PrintLayout::of( self::line( '0,0,3251200,0' ), new ArtSize( 1000, 1000 ), 600, 125 ) );
		// The graphic at 10,000 by 12,000 pixels exactly is taken, one more row is not, in a small file.
		self::assertNotNull( PrintLayout::of( self::line( '0,0,254000,0', 25400, 25400 ), new ArtSize( 10000, 12000 ), 1000, 0 ) );
		self::assertNull( PrintLayout::of( self::line( '0,0,254000,0', 25400, 25400 ), new ArtSize( 10000, 12001 ), 1000, 0 ) );
	}

	/**
	 * A deck's line.
	 *
	 * @param string $at     The placement.
	 * @param int    $width  The deck's width.
	 * @param int    $length Its length.
	 */
	private static function line( string $at, int $width = 215900, int $length = 812800 ): GraphicLine {
		$line = GraphicLine::read(
			array(
				'token'  => 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
				'kit'    => 1,
				'deck'   => 2,
				'at'     => $at,
				'dpi'    => 300,
				'width'  => $width,
				'length' => $length,
			)
		);
		self::assertNotNull( $line );
		return $line;
	}
}
