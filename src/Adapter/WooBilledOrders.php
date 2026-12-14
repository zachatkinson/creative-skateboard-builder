<?php
/**
 * The orders placed with an email address, through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\BilledOrders;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce's `customer` query argument finds orders by billing email, as its own personal data exporter asks
 * (WooCommerce 11.3.1, includes/class-wc-privacy-exporters.php:60-70), with HPOS on or off (D-2834).
 *
 * @since 1.10.0
 */
final class WooBilledOrders implements BilledOrders {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $email The email address.
	 * @param int    $page  The page, from 1.
	 * @param int    $size  How many a page holds.
	 * @return list<int>
	 */
	public function billedTo( string $email, int $page, int $size ): array {
		if ( '' === $email || $page < 1 || $size < 1 ) {
			return array();
		}
		$found = wc_get_orders(
			array(
				'customer' => array( $email ),
				'type'     => 'shop_order',
				'limit'    => $size,
				'page'     => $page,
				'orderby'  => 'ID',
				'order'    => 'ASC',
				'return'   => 'ids',
			)
		);
		return array_values( array_filter( Cast::ints( $found ), static fn( int $order ): bool => $order > 0 ) );
	}
}
