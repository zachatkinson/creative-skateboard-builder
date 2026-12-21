<?php
/**
 * A row's place, as a link sends it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A row's place in a chart, as Help me choose's shoe answer and "Help me pick a width" send it: a whole number of one
 * or two digits, written as PHP writes one (the 1.13.0 whole read's F6-8). A class of its own, as `GuideAnswers`
 * shipped before it and gains no member (D-1351).
 *
 * @since 1.13.0
 */
final class RowPlace {

	/**
	 * The pattern of a row's place, with no anchors, for a pattern that holds one.
	 *
	 * @since 1.13.0
	 */
	public const string PATTERN = '(?:0|[1-9][0-9]?)';

	/**
	 * The row's place, or null where what was sent is none.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $value What was sent.
	 */
	public static function of( mixed $value ): ?int {
		return is_string( $value ) && 1 === preg_match( '/\A' . self::PATTERN . '\z/', $value ) ? (int) $value : null;
	}
}
