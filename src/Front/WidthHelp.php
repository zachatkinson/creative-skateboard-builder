<?php
/**
 * What "Help me pick a width" is asked by.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Guide\HeightChart;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Help me pick a width" under the deck step's width question (#381, D-3885): a button of the step's GET form for each
 * shoe size of the kit's width guide, each height of the chart by height, and "I don't know their size". The one
 * pressed is the link's `cbuild[_fit]`: `shoe-<row>`, `height-<row>` or `common`, or `open`, the guide open with nothing
 * asked, where its closed summary's link goes (D-4000). Only the request that sent it holds it; a link made from this
 * one does not.
 *
 * @since 1.13.0
 */
final class WidthHelp {

	/**
	 * The link's key.
	 *
	 * @since 1.13.0
	 */
	public const string KEY = '_fit';

	/**
	 * "I don't know their size": the kit's most common adult width.
	 *
	 * @since 1.13.0
	 */
	public const string COMMON = 'common';

	/**
	 * The guide open, nothing asked: its closed summary's link (D-4000). It names no row, so it comes to no width.
	 *
	 * @since 1.13.0
	 */
	public const string OPEN = 'open';

	/**
	 * A shoe size of the kit's width guide, by its row: `shoe-0`.
	 *
	 * @since 1.13.0
	 */
	public const string SHOE = 'shoe';

	/**
	 * A height of the chart, by its row: `height-0`.
	 *
	 * @since 1.13.0
	 */
	public const string HEIGHT = 'height';

	/**
	 * What a request sent, or empty where it is none of the help's values.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $sent The value sent.
	 */
	public static function read( mixed $sent ): string {
		return is_string( $sent ) && 1 === preg_match( '/\A(?:' . self::OPEN . '|' . self::COMMON . '|(?:' . self::SHOE . '|' . self::HEIGHT . ')-' . RowPlace::PATTERN . ')\z/', $sent ) ? $sent : '';
	}

	/**
	 * An address with the guide open: the closed summary's link (D-4000).
	 *
	 * @since 1.13.0
	 *
	 * @param string $address The address of what is shown, which holds no `cbuild[_fit]`.
	 */
	public static function opened( string $address ): string {
		return add_query_arg( LinkKeys::field( self::KEY ), self::OPEN, $address );
	}

	/**
	 * A row's value: `shoe-2`.
	 *
	 * @since 1.13.0
	 *
	 * @param string $chart `shoe` or `height`.
	 * @param int    $at    The row's place.
	 */
	public static function value( string $chart, int $at ): string {
		return $chart . '-' . $at;
	}

	/**
	 * The deck widths what was asked comes to: a shoe size's row, a height's, or the kit's common width alone; null
	 * where it names no row the kit has.
	 *
	 * @since 1.13.0
	 *
	 * @param string    $fit    What was asked.
	 * @param int       $kit    The kit product's ID.
	 * @param SizeGuide $guide  The kit's width guide.
	 * @param Measure   $common The kit's most common adult width.
	 */
	public static function span( string $fit, int $kit, SizeGuide $guide, Measure $common ): ?Span {
		if ( self::COMMON === $fit ) {
			return new Span( $common, $common );
		}
		// Past `common`, what `read()` keeps is a chart and its row: `shoe-2`.
		$ask = WidthHelpAsk::of( $fit );
		if ( self::HEIGHT === $ask->chart ) {
			return HeightChart::row( $ask->at )?->widths;
		}
		$row = WidthGuide::structured( $kit, $guide )[ $ask->at ] ?? null;
		return self::SHOE === $ask->chart && null !== $row ? new Span( $row['from'], $row['to'] ) : null;
	}
}
