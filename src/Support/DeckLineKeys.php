<?php
/**
 * The keys 1.11.0 adds to a deck's order line that carries the shopper's own graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Beside 1.10.0's `GraphicLineKeys`, which a request that began on 1.10.0 still holds, so a key new in 1.11.0 is a
 * constant of a class of its own (D-1351). Each starts with an underscore, so WooCommerce lists neither to the shopper
 * or on the order screen's items. Untyped, as `GraphicLineKeys` is, for `uninstall.php`'s PHP 7.4 floor.
 *
 * @since 1.11.0
 */
final class DeckLineKeys {

	/**
	 * The days the graphic adds to the order, as the checkout promised them: the shop's `graphic_lead_days` when the
	 * order was placed, a whole number from 0, for a plugin that dates the order after checkout (#344, D-3250).
	 *
	 * @since 1.11.0
	 */
	public const LEAD_DAYS = '_cbuild_graphic_lead_days';

	/**
	 * A refusal paid back by hand, once staff mark it so: who marked it and when, as `Domain\Graphic\PaidBack` keeps
	 * it (#330, #331, D-3252).
	 *
	 * @since 1.11.0
	 */
	public const PAID_BACK = '_cbuild_graphic_paid_back';
}
