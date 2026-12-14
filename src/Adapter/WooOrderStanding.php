<?php
/**
 * Where one WooCommerce order stands.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderEnd;
use CreativeBranding\SkateboardBuilder\Port\OrderStanding;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the order through `wc_get_order()`, with HPOS on or off: paid as WooCommerce says, ended by the one list of
 * the statuses that end an order (`OrderEnd::STATUSES`). Split from `WooGraphicReviews` (the release audit's COH-P
 * P-12, D-3021).
 *
 * @since 1.10.0
 */
final class WooOrderStanding implements OrderStanding {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function paid( int $order ): bool {
		$found = wc_get_order( $order );
		return $found instanceof WC_Order && $found->is_paid();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function ended( int $order ): bool {
		$found = wc_get_order( $order );
		return $found instanceof WC_Order && $found->has_status( OrderEnd::STATUSES );
	}
}
