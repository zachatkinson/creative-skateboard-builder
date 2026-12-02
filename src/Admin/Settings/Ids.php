<?php
/**
 * The IDs of the Settings tab's controls on the page with no script.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The templates draw their controls with these IDs, and the admin kit's summary links to them, so a renamed ID moves
 * in both (S6-6, D-1175).
 *
 * @since 1.7.0
 */
final class Ids {

	/**
	 * A line of the attribute mapping, by its number from 1: its fields' IDs add `-attribute`, `-spec` or `-unit`.
	 *
	 * @since 1.7.0
	 *
	 * @param int $number The line's number.
	 */
	public static function mapping( int $number ): string {
		return 'cbuild-mapping-' . $number;
	}

	/**
	 * A place in which source wins, from 0.
	 *
	 * @since 1.7.0
	 *
	 * @param int $place The place.
	 */
	public static function order( int $place ): string {
		return 'cbuild-order-' . $place;
	}
}
