<?php
/**
 * The sizes a layer of the board is fetched at.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\LayerPlace;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A board layer's `sizes`: how wide it is drawn, which is its share of the board's size, in each layout the
 * stylesheet gives the board. Side by side with the steps, the board is at most `BoardPicture::BOARD_MOST` pixels
 * tall and `BOARD_SHARE` of the window's height below that (`_board.scss`). Stacked, on a tablet as on a phone, it is
 * turned and as long as the stage is wide, less its edges, at most 32rem (`_picture.scss`, D-280). `sizes` said the
 * first alone, so a phone fetched a layer for a board about half as long again as the one it drew (the 1.10.0 audit's
 * ALL-D-2, D-2977). `sizes` reads the window, not the builder's own width as the stylesheet does, so the stacked
 * clauses hold wherever the window is narrower than the stacked layout's width; a builder stacked in a narrow column
 * of a wide window keeps the first rule, which is never too small. `BoardSizesTest` holds each number to the
 * stylesheet's. A class of its own, `BoardPicture` being 1.9.0's (D-1351).
 *
 * @since 1.10.0
 */
final class BoardSizes {

	/**
	 * The builder's width the stacked layout ends at, in CSS pixels: the stylesheet's 64rem.
	 *
	 * @since 1.10.0
	 */
	public const int STACKED_BELOW = 1024;

	/**
	 * The longest the stacked board is, in CSS pixels: the stylesheet's 32rem.
	 *
	 * @since 1.10.0
	 */
	public const int STACKED_MOST = 512;

	/**
	 * The stage's edges the stacked board stays inside, in CSS pixels: the stylesheet's 3rem.
	 *
	 * @since 1.10.0
	 */
	public const int STACKED_EDGES = 48;

	/**
	 * A layer's `sizes`: stacked, its share of the window's width less the edges, at most its share of the longest
	 * board; else its share of the board's height, at most `BOARD_MOST` pixels or `BOARD_SHARE` of the window's.
	 * Each pixel count is rounded up, so a rendition is never fetched smaller than it is drawn.
	 *
	 * @since 1.10.0
	 *
	 * @param float $share The layer's width over the board's length.
	 */
	public static function of( float $share ): string {
		return sprintf(
			'(max-width: %1$dpx) calc(%2$svw - %3$spx), (max-width: %4$dpx) %5$dpx, (min-height: %6$dpx) %7$dpx, %8$svh',
			self::STACKED_MOST + self::STACKED_EDGES,
			LayerPlace::decimal( 100 * $share ),
			LayerPlace::decimal( self::STACKED_EDGES * $share ),
			self::STACKED_BELOW - 1,
			(int) ceil( self::STACKED_MOST * $share ),
			BoardPicture::BOARD_TALL,
			(int) ceil( BoardPicture::BOARD_MOST * $share ),
			LayerPlace::decimal( BoardPicture::BOARD_SHARE * $share )
		);
	}
}
