<?php
/**
 * A sender's requests counted by the minute, against the shop's rate.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\Tally;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The minute's window both rate counts keep, each count kept two minutes, and the shop's rate a minute as its settings
 * hold it. `MinuteCount` and `CeilingCount` each wrote the window, and `MinuteCount` and `PlacementCeiling` each read
 * the rate (the 1.14.0 whole read's SRV-27); a class of its own, as those are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class MinuteWindow {

	/**
	 * Counts one more request of a sender's in this minute, and the seconds left of it when they are over the most.
	 *
	 * @since 1.14.0
	 *
	 * @param Tally  $tally Where counts are kept.
	 * @param int    $now   The time, in seconds.
	 * @param string $name  The count's own name, '' for the builder's.
	 * @param string $who   The sender.
	 * @param int    $most  The most requests a minute takes.
	 */
	public static function wait( Tally $tally, int $now, string $name, string $who, int $most ): int {
		return WindowCount::wait( $tally, $now, $name, $who, RateLimit::WINDOW, $most, 2 * RateLimit::WINDOW );
	}

	/**
	 * The shop's rate: the most requests a minute its settings give a sender.
	 *
	 * @since 1.14.0
	 *
	 * @param ShopSettings $settings The shop's settings.
	 */
	public static function rate( ShopSettings $settings ): int {
		return RouteTerms::read( $settings->terms()->toArray() )->rateLimit;
	}
}
