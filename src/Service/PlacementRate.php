<?php
/**
 * How many placements one address sends in a minute.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\Tally;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The placement route's own count (audit #18, D-2235): each placement an address sends in a minute is counted in the
 * rate limit's tally under a hash of the minute, the address and the site's secret, apart from the builder's count,
 * which a drag would spend in seconds (one every 150 ms). The most is five times the shop's rate limit and never fewer
 * than 600, a drag's 400 a minute with room.
 *
 * @since 1.9.0
 */
final class PlacementRate {

	/**
	 * How many times the shop's rate limit a minute's placements may be.
	 *
	 * @since 1.9.0
	 */
	public const int TIMES = 5;

	/**
	 * The fewest a minute, whatever the shop's limit.
	 *
	 * @since 1.9.0
	 */
	public const int LEAST = 600;

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Tally        $tally    Keeps the counts.
	 * @param Clock        $clock    The time.
	 * @param ShopSettings $settings The shop's settings, for the rate limit.
	 */
	public function __construct( private Tally $tally, private Clock $clock, private ShopSettings $settings ) {}

	/**
	 * Counts one more placement of a sender's in this minute, and the seconds left of it when they are past the most.
	 *
	 * @since 1.9.0
	 *
	 * @param string $who What the sender is counted as (`Rest\Sender::who()`).
	 */
	public function wait( string $who ): int {
		$now    = $this->clock->now()->getTimestamp();
		$minute = intdiv( $now, RateLimit::WINDOW );
		$key    = substr( hash_hmac( 'sha256', 'placement|' . $minute . '|' . $who, $this->tally->salt() ), 0, 40 );
		$count  = $this->tally->add( $key, 2 * RateLimit::WINDOW );
		$most   = max( self::LEAST, self::TIMES * RouteTerms::read( $this->settings->terms()->toArray() )->rateLimit );
		return $count > $most ? RateLimit::WINDOW - $now % RateLimit::WINDOW : 0;
	}
}
