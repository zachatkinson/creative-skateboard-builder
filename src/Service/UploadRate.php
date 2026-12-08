<?php
/**
 * How many graphics one address uploads in an hour.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\Tally;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The graphics' hourly count (spec: Your own graphic, Rate; D-2220): each upload an address sends in a clock hour is
 * counted in the rate limit's tally, under a hash of the hour, the address and the site's secret that lasts the hour,
 * so nothing kept names the address. A request with no cookie gets a new session each time, so the session's count
 * alone never binds: this one does, whatever the cookies.
 *
 * @since 1.9.0
 */
final class UploadRate {

	/**
	 * The length of a window, in seconds.
	 *
	 * @since 1.9.0
	 */
	public const int WINDOW = 3600;

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Tally $tally Keeps the counts.
	 * @param Clock $clock The time.
	 */
	public function __construct( private Tally $tally, private Clock $clock ) {}

	/**
	 * Counts one more upload of a sender's in this hour, and the seconds left of it when they are past the most.
	 *
	 * @since 1.9.0
	 *
	 * @param string $who  What the sender is counted as (`RateLimit::who()`).
	 * @param int    $most How many uploads an hour the shop takes from one address.
	 */
	public function wait( string $who, int $most ): int {
		$now   = $this->clock->now()->getTimestamp();
		$hour  = intdiv( $now, self::WINDOW );
		$key   = substr( hash_hmac( 'sha256', 'graphic|' . $hour . '|' . $who, $this->tally->salt() ), 0, 40 );
		$count = $this->tally->add( $key, self::WINDOW );
		return $count > $most ? self::WINDOW - $now % self::WINDOW : 0;
	}
}
