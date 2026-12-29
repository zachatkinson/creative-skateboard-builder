<?php
/**
 * Where a layer sits on a board, as a style says it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A layer's place on a drawn board, and the board's ratio, as the custom properties the stylesheets read: the
 * builder's board and the order's alike (the cohesion review's C-5). Shares of the board, with at most four decimals
 * and a point whatever the locale, so a style reads the same in every language.
 *
 * @since 1.7.0
 */
final class LayerPlace {

	/**
	 * A layer's place on the board, as shares of it.
	 *
	 * @since 1.7.0
	 *
	 * @param int $x      The layer's left edge on the board.
	 * @param int $y      Its top edge.
	 * @param int $width  Its width.
	 * @param int $height Its height.
	 * @param int $across The board's width, more than 0.
	 * @param int $along  The board's height, more than 0.
	 */
	public static function of( int $x, int $y, int $width, int $height, int $across, int $along ): string {
		return sprintf(
			'--cbuild-layer-x:%1$s%%;--cbuild-layer-y:%2$s%%;--cbuild-layer-width:%3$s%%;--cbuild-layer-height:%4$s%%',
			self::decimal( 100 * $x / $across ),
			self::decimal( 100 * $y / $along ),
			self::decimal( 100 * $width / $across ),
			self::decimal( 100 * $height / $along )
		);
	}

	/**
	 * The board's ratio, which its frame keeps.
	 *
	 * @since 1.7.0
	 *
	 * @param int $across The board's width.
	 * @param int $along  The board's height.
	 */
	public static function ratio( int $across, int $along ): string {
		return '--cbuild-board-ratio:' . $across . ' / ' . $along;
	}

	/**
	 * A number with at most four decimals, a point whatever the locale, for a style or a size. Trimmed as
	 * `Domain\Measure\PlainDecimal` trims, which this layer may not reach; its test holds the two equal (D-4200).
	 *
	 * @since 1.7.0
	 *
	 * @param float $number The number.
	 */
	public static function decimal( float $number ): string {
		return rtrim( rtrim( sprintf( '%.4F', $number ), '0' ), '.' );
	}
}
