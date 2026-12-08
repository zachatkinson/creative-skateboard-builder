<?php
/**
 * The state route's rate limit.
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
 * How many requests one address may make of the state route in a minute (spec: Security). The address is read by
 * `CountedAddress` (the connection's own unless the shop names a trusted proxy header, an IPv6 one by its /64), and it
 * is never kept: what is counted is a hash of it, the minute and the site's secret, which lasts two minutes at most and
 * differs from one minute to the next.
 *
 * @since 0.4.0
 */
final class RateLimit {

	/**
	 * The length of a window, in seconds.
	 *
	 * @since 0.4.0
	 */
	public const int WINDOW = 60;

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 *
	 * @param Tally        $tally    Keeps the counts.
	 * @param Clock        $clock    The time.
	 * @param ShopSettings $settings The shop's settings, for the limit.
	 */
	public function __construct( private Tally $tally, private Clock $clock, private ShopSettings $settings ) {}

	/**
	 * The name of the header the address is read from, or an empty string for the connection's own.
	 *
	 * @since 0.4.0
	 */
	public function header(): string {
		return RouteTerms::read( $this->settings->terms()->toArray() )->proxyHeader;
	}

	/**
	 * Counts a request, and says how long its sender must wait: no seconds when it is within the limit, or the
	 * seconds left of this minute when it is over.
	 *
	 * @since 0.4.0
	 *
	 * @param string $remote    The connection's own address.
	 * @param string $forwarded What the trusted proxy header holds, or an empty string when the shop names none.
	 */
	public function wait( string $remote, string $forwarded = '' ): int {
		return ( new MinuteCount( $this->tally, $this->clock, $this->settings ) )->of( CountedAddress::of( $remote, $forwarded ) );
	}
}
