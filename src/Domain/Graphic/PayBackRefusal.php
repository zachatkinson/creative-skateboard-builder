<?php
/**
 * Why a refusal was not marked paid back.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * Each reason Mark as paid back is not taken, as the code the order screen is told (#330, #331, D-3252).
 *
 * @since 1.11.0
 */
enum PayBackRefusal: string {

	/**
	 * The order has no such line, or its deck is not the shop's to pay back by hand.
	 */
	case Missing = 'cbuild_graphic_payback_missing';

	/**
	 * Staff marked it paid back already.
	 */
	case Paid = 'cbuild_graphic_payback_paid';

	/**
	 * Another request is deciding or marking the line.
	 */
	case Busy = 'cbuild_graphic_payback_busy';

	/**
	 * WooCommerce did not record the refund, so it is not marked.
	 */
	case NotRecorded = 'cbuild_graphic_payback_not_recorded';

	/**
	 * Staff didn't confirm they have paid the shopper back, so nothing is recorded (D-3295).
	 */
	case Unconfirmed = 'cbuild_graphic_payback_unconfirmed';
}
