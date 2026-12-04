<?php
/**
 * A sender's requests counted by the minute.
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
 * A sender's requests counted by the minute, under the shop's Rate limit: an address's for the state route
 * (`RateLimit`) and a user's for the build abilities (`UserRateLimit`). What is kept is a hash of the sender, the minute
 * and the site's secret. A class of its own, as 1.6.0's `RateLimit` kept the count private, and a request that began
 * on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class MinuteCount {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Tally        $tally    Keeps the counts.
	 * @param Clock        $clock    The time.
	 * @param ShopSettings $settings The shop's settings, for the limit.
	 */
	public function __construct( private Tally $tally, private Clock $clock, private ShopSettings $settings ) {}

	/**
	 * Counts one more request of a sender's in this minute, and the seconds left of it when they are over the limit.
	 *
	 * @since 1.7.0
	 *
	 * @param string $who What the sender is counted as.
	 */
	public function of( string $who ): int {
		$now    = $this->clock->now()->getTimestamp();
		$minute = intdiv( $now, RateLimit::WINDOW );
		$key    = substr( hash_hmac( 'sha256', $minute . '|' . $who, $this->tally->salt() ), 0, 40 );
		$count  = $this->tally->add( $key, 2 * RateLimit::WINDOW );
		return $count > RouteTerms::read( $this->settings->terms()->toArray() )->rateLimit ? RateLimit::WINDOW - $now % RateLimit::WINDOW : 0;
	}
}
