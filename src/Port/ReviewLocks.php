<?php
/**
 * One decision on an order's graphic line at a time.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds a line while staff's decision on it is taken, so a second request at once refunds nothing and queues nothing
 * while the first does (D-2691, D-2830).
 *
 * @since 1.10.0
 */
interface ReviewLocks {

	/**
	 * Hold a line: false where another request holds it. A hold older than five minutes, left by a request that
	 * stopped, is taken over, by one request alone.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @param int $now   Now, as a Unix time on the Clock.
	 */
	public function lock( int $order, int $item, int $now ): bool;

	/**
	 * Let go of a line this request holds. One taken over since is left to the request that took it.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function unlock( int $order, int $item ): void;
}
