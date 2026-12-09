<?php
/**
 * Why staff's decision on a graphic was not taken.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * Each reason an approval or a refusal is not taken, as the code the order screen is told (D-2206).
 *
 * @since 1.10.0
 */
enum ReviewRefusal: string {

	/**
	 * The order has no such line with a graphic on it.
	 */
	case Missing = 'cbuild_graphic_review_missing';

	/**
	 * Staff decided it already.
	 */
	case Decided = 'cbuild_graphic_review_decided';

	/**
	 * A refusal without one of the shop's reasons.
	 */
	case NoReason = 'cbuild_graphic_review_no_reason';

	/**
	 * A print file asked of a line not approved.
	 */
	case NotApproved = 'cbuild_graphic_review_not_approved';

	/**
	 * WooCommerce did not refund the line, so it stays waiting.
	 */
	case NotRefunded = 'cbuild_graphic_review_not_refunded';

	/**
	 * A refusal of the line is under way in another request, as a double click sends (D-2691).
	 */
	case Busy = 'cbuild_graphic_review_busy';

	/**
	 * The order ended, cancelled, failed or refunded, so nothing prints (D-2692).
	 */
	case Ended = 'cbuild_graphic_review_ended';
}
