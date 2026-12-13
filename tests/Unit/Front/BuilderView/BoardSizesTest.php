<?php
/**
 * BoardSizes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Front\BuilderView\BoardPicture;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\BoardSizes;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.10.0 audit's ALL-D-2 (D-2977): a board layer's `sizes` says how wide the layer is drawn in each layout the
 * stylesheet gives the board, and each number in it is the stylesheet's.
 */
#[CoversClass( BoardSizes::class )]
final class BoardSizesTest extends TestCase {

	private const STYLE = __DIR__ . '/../../../../assets/src/builder/style/';

	/**
	 * A rem in CSS pixels, at the browser's default size, as the picture's sizes have assumed since 0.7.0.
	 */
	private const REM = 16;

	public function test_a_stacked_board_is_sized_by_the_windows_width_and_one_beside_the_steps_by_its_height(): void {
		self::assertSame(
			'(max-width: 560px) calc(25vw - 12px), (max-width: 1023px) 128px, (min-height: 960px) 144px, 15vh',
			BoardSizes::of( 0.25 ),
			'a layer a quarter as wide as the board is long'
		);
		self::assertSame( BoardSizes::of( 0.25 ), BoardPicture::sizes( 0.25 ), 'the picture\'s layers and a deck\'s preload ask the same' );
	}

	public function test_a_share_that_is_not_a_whole_number_of_pixels_is_rounded_up_and_written_with_a_point(): void {
		self::assertSame(
			'(max-width: 560px) calc(30vw - 14.4px), (max-width: 1023px) 154px, (min-height: 960px) 173px, 18vh',
			BoardSizes::of( 0.3 ),
			'153.6 is 154 and 172.8 is 173: a rendition is never fetched smaller than it is drawn'
		);
		self::assertSame(
			'(max-width: 560px) calc(2.3032vw - 1.1055px), (max-width: 1023px) 12px, (min-height: 960px) 14px, 1.3819vh',
			BoardSizes::of( 54 / 2344.6 ),
			'four decimals at most'
		);
		self::assertSame( '(max-width: 560px) calc(100vw - 48px), (max-width: 1023px) 512px, (min-height: 960px) 576px, 60vh', BoardSizes::of( 1.0 ), 'the whole board' );
		self::assertSame( '(max-width: 560px) calc(26vw - 12.48px), (max-width: 1023px) 134px, (min-height: 960px) 150px, 15.6vh', BoardSizes::of( 0.26 ), '133.12 is 134: up, not to the nearest' );
	}

	// On a 390 by 844 phone the stacked board is 342 px long (390 less the edges' 48), and `sizes` said 60vh, 506 px.
	public function test_on_a_phone_the_layer_is_asked_for_at_the_width_it_is_drawn(): void {
		self::assertSame( 1, preg_match( '/^\(max-width: (\d+)px\) calc\(([\d.]+)vw - ([\d.]+)px\)/', BoardSizes::of( 1.0 ), $found ) );
		self::assertLessThanOrEqual( (int) $found[1], 390 );
		self::assertSame( 342.0, (float) $found[2] * 390 / 100 - (float) $found[3] );
	}

	public function test_each_number_is_the_stylesheets(): void {
		$board = (string) file_get_contents( self::STYLE . '_board.scss' );
		self::assertSame( 1, preg_match( '/--cbuild-board-size: min\((\d+)vh, (\d+)rem\);/', $board, $beside ), '_board.scss no longer sets the board\'s size so' );
		self::assertSame( array( BoardPicture::BOARD_SHARE, BoardPicture::BOARD_MOST ), array( (int) $beside[1], self::REM * (int) $beside[2] ), 'beside the steps' );
		self::assertSame( BoardPicture::BOARD_TALL * BoardPicture::BOARD_SHARE, 100 * BoardPicture::BOARD_MOST, 'the window\'s height at which the share reaches the most' );

		$picture = (string) file_get_contents( self::STYLE . '_picture.scss' );
		self::assertSame( 1, preg_match( '/@include cbuild-at\(stacked\) \{.*?--cbuild-board-size: min\(\s*calc\(100cqi - (\d+)rem\),\s*(\d+)rem,/s', $picture, $stacked ), '_picture.scss no longer sets the stacked board\'s size so' );
		self::assertSame( array( BoardSizes::STACKED_EDGES, BoardSizes::STACKED_MOST ), array( self::REM * (int) $stacked[1], self::REM * (int) $stacked[2] ), 'stacked' );

		$tokens = (string) file_get_contents( self::STYLE . '_tokens.scss' );
		self::assertSame( 1, preg_match( '/^\s*stacked: container "\(width < (\d+)rem\)",$/m', $tokens, $below ), '_tokens.scss no longer names the stacked layout so' );
		self::assertSame( BoardSizes::STACKED_BELOW, self::REM * (int) $below[1], 'where the stacked layout ends' );
	}
}
