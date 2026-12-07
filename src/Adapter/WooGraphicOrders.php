<?php
/**
 * The orders that hold shoppers' graphics, through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use DateTimeImmutable;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An order through WooCommerce's CRUD, so HPOS and the posts table answer alike. An order is completed when its status
 * is, from the date WooCommerce kept then; one moved on from completed, as to refunded, keeps that date.
 *
 * @since 1.9.0
 */
final class WooGraphicOrders implements GraphicOrders {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $order The order's ID.
	 */
	public function exists( int $order ): bool {
		return wc_get_order( $order ) instanceof WC_Order;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $order The order's ID.
	 */
	public function completedAt( int $order ): ?DateTimeImmutable {
		$found = wc_get_order( $order );
		$date  = $found instanceof WC_Order ? $found->get_date_completed() : null;
		return null === $date ? null : DateTimeImmutable::createFromInterface( $date );
	}
}
