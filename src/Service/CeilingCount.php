<?php
/**
 * An address's count a minute against the placements' ceiling, under a prefix of its own.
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
 * `PlacementRate` and `GraphicReadRate` each held the same call, differing in the prefix a count is kept under (the
 * 1.12.0 release audit's DRY finding 1, D-3730). It is written once here, and each of the two gives its prefix.
 *
 * @since 1.12.0
 */
final class CeilingCount {

	/**
	 * Constructor.
	 *
	 * @since 1.12.0
	 *
	 * @param Tally        $tally    Keeps the counts.
	 * @param Clock        $clock    The time.
	 * @param ShopSettings $settings The shop's settings, for the rate limit.
	 * @param string       $prefix   What the count is kept under, apart from the other counts.
	 */
	public function __construct( private Tally $tally, private Clock $clock, private ShopSettings $settings, private string $prefix ) {}

	/**
	 * Counts one more request of a sender's in this minute, and the seconds left of it when they are past the ceiling.
	 *
	 * @since 1.12.0
	 *
	 * @param string $who What the sender is counted as.
	 */
	public function wait( string $who ): int {
		return WindowCount::wait( $this->tally, $this->clock->now()->getTimestamp(), $this->prefix, $who, RateLimit::WINDOW, PlacementCeiling::of( $this->settings ), 2 * RateLimit::WINDOW );
	}
}
