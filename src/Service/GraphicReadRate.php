<?php
/**
 * How many times an address may ask for a graphic's image in a minute.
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
 * The image route's read took no rate limit, though docs/ASSURANCE.md says every public route has one: a bot could ask
 * for guessed tokens without end, each an uncounted lookup (the whole pass's ALL-O-15, D-2839). Reads are counted by
 * address a minute, apart from the builder's count and the placements', since a page of saved builds asks for many
 * images at once: My builds shows up to 100 thumbnails, the builder a handful, an order's box two a deck line. The most
 * is `PlacementRate`'s: five times the shop's rate limit and never fewer than 600, so six such pages in a minute pass
 * and a loop over guessed tokens does not.
 *
 * @since 1.10.0
 */
final class GraphicReadRate {

	/**
	 * What a read is counted under, apart from the other counts.
	 */
	private const string PREFIX = 'graphic-read|';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Tally        $tally    Keeps the counts.
	 * @param Clock        $clock    The time.
	 * @param ShopSettings $settings The shop's settings, for the rate limit.
	 */
	public function __construct( private Tally $tally, private Clock $clock, private ShopSettings $settings ) {}

	/**
	 * Counts one more read of a sender's in this minute: the seconds left of it when they are past the most, else 0.
	 *
	 * @since 1.10.0
	 *
	 * @param string $who What the sender is counted as (`Rest\Sender::who()`).
	 */
	public function wait( string $who ): int {
		$most = max( PlacementRate::LEAST, PlacementRate::TIMES * RouteTerms::read( $this->settings->terms()->toArray() )->rateLimit );
		return WindowCount::wait( $this->tally, $this->clock->now()->getTimestamp(), self::PREFIX, $who, RateLimit::WINDOW, $most, 2 * RateLimit::WINDOW );
	}
}
