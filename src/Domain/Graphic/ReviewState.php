<?php
/**
 * Where staff's review of a shopper's graphic stands.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * A deck with the shopper's own graphic waits for staff, who approve it for print or refuse it (D-2206).
 *
 * @since 1.10.0
 */
enum ReviewState: string {

	/**
	 * Waiting for staff. Nothing prints.
	 */
	case Pending = 'pending';

	/**
	 * Approved: the print file is made.
	 */
	case Approved = 'approved';

	/**
	 * Refused, with a reason. The deck's line is refunded where the order was paid, and only then (D-2692).
	 */
	case Refused = 'refused';
}
