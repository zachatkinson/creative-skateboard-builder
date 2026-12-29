<?php
/**
 * The flag a graphic's review sets and clears, on WooCommerce's order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\ApprovalMarks;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order loaded through WooCommerce's CRUD, so HPOS on or off reads the same, and its flag written by
 * `WooWaitingMark`.
 *
 * @since 1.14.0
 */
final class WooApprovalMarks implements ApprovalMarks {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 *
	 * @param int $order The order's ID.
	 */
	public function mark( int $order ): void {
		$found = wc_get_order( $order );
		if ( $found instanceof WC_Order ) {
			WooWaitingMark::write( $found );
		}
	}
}
