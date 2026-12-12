<?php
/**
 * Port: the orders placed with an email address.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The orders billed to an email address, as WooCommerce's own exporter finds a person's orders, so the graphics a guest
 * ordered are found for WordPress's export though no account owns them (the release audit's SEC-6, D-2834).
 *
 * @since 1.10.0
 */
interface BilledOrders {

	/**
	 * A page of the orders billed to an address, the oldest first.
	 *
	 * @since 1.10.0
	 *
	 * @param string $email The email address.
	 * @param int    $page  The page, from 1.
	 * @param int    $size  How many a page holds.
	 * @return list<int> The orders' IDs.
	 */
	public function billedTo( string $email, int $page, int $size ): array;
}
