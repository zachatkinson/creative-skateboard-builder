<?php
/**
 * The order that holds a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ties a graphic to the orders its deck was bought in, so that it is kept for them, on the shop's schedule and on an
 * erasure request alike (D-2103, D-2205), and lets it go when an order ends or staff refuse it (D-2448, D-2496, D-2507).
 *
 * @since 1.10.0
 */
interface GraphicHolds {

	/**
	 * The order holds the graphic, beside any other order that does; one that let it go holds it again.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param int    $order The order's ID.
	 */
	public function hold( string $token, int $order ): void;

	/**
	 * The order lets the graphic go. Where no other order holds it, it is kept from then on the unordered clock.
	 *
	 * @since 1.10.0
	 *
	 * @param string            $token The graphic's token.
	 * @param int               $order The order's ID.
	 * @param DateTimeImmutable $at    When, on the Clock.
	 */
	public function release( string $token, int $order, DateTimeImmutable $at ): void;
}
