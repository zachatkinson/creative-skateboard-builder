<?php
/**
 * The flag a graphic's review sets and clears on its order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065, D-4070): what writes the flag, for the checkout's hook, a review's decision and the migration that
 * marks the orders placed before it. The Overview reads the flagged orders through `GraphicsToApprove`; the writers and
 * the reader each depend on what they use alone (the 1.14.0 whole read's SRV-48).
 *
 * @since 1.14.0
 */
interface ApprovalMarks {

	/**
	 * Write the order's flag from its lines as they stand: set while a line waits for staff, cleared once none does.
	 *
	 * @since 1.14.0
	 *
	 * @param int $order The order's ID.
	 */
	public function mark( int $order ): void;
}
