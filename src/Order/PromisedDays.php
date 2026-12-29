<?php
/**
 * The days a deck's own graphic adds to an order, as its checkout promised them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Measure\TypedDigits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order's words say the days its checkout promised, which the deck's line keeps (`_cbuild_graphic_lead_days`,
 * D-3250), not the shop's setting as it is when the order is read: a change of the setting leaves an order's days as
 * they were (the 1.11.0 audit's ALL-F-2, D-3424). An order placed before 1.11.0 keeps none, and its words read the
 * setting, as they did. A class of its own, new in 1.11.0, so every reader of the order's days asks it (D-1351).
 *
 * @since 1.11.0
 */
final class PromisedDays {

	/**
	 * The days the line keeps, or the setting's where it keeps none.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $kept    The line's `DeckLineKeys::LEAD_DAYS`, as WooCommerce reads it back: a numeric string, or ''
	 *                       where the line keeps none.
	 * @param int   $setting The shop's days now, for a line that keeps none.
	 */
	public static function of( mixed $kept, int $setting ): int {
		// WooCommerce reads a number back as a numeric string (D-3250), and a line not yet saved holds what was set;
		// anything else is no promise.
		$text = is_int( $kept ) ? (string) $kept : $kept;
		return is_string( $text ) && TypedDigits::are( $text, 3 ) ? (int) $text : $setting;
	}
}
