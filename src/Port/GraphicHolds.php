<?php
/**
 * The order that holds a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ties a graphic to the order its deck was bought in, so that it is kept for the order, on the shop's schedule and on
 * an erasure request alike (D-2103, D-2205).
 *
 * @since 1.10.0
 */
interface GraphicHolds {

	/**
	 * The order holds the graphic. A graphic already held keeps its first order.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param int    $order The order's ID.
	 */
	public function hold( string $token, int $order ): void;
}
