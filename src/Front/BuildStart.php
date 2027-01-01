<?php
/**
 * Whether the builder is at its start.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the builder is at its start: on the first step, with nothing picked and no preset. The ready builds and the
 * guided start show there alone; a build begun is the shopper's own. Its own class, as 1.6.0's `BuildLink`, a request
 * that began on 1.6.0 can hold, has no such method (C-7, D-1352).
 *
 * @since 1.7.0
 */
final class BuildStart {

	/**
	 * Whether the builder is at its start. Deck-alone mode, opened from a deck's page, is no complete's start: its ready
	 * builds and guided start lead to completes on other decks (#446, D-4292).
	 *
	 * @since 1.7.0 From 1.3.0, `BuilderView::atStart()`; from 1.16.0, not in deck-alone mode.
	 *
	 * @param State     $state The build's state.
	 * @param BuildLink $link  The address.
	 */
	public static function is( State $state, BuildLink $link ): bool {
		return array() === $link->picks && null === $link->preset && ( $state->kit->slots->keys()[0] ?? '' ) === $state->step && ! LinkAdded::alone( $link );
	}
}
