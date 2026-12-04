<?php
/**
 * Whether a build is offered smart swaps.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\StateAnswer;

use CreativeBranding\SkateboardBuilder\Service\BuildSwaps;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Decides whether smart swaps are offered on the step shown: a slot to swap, the kit's Build tab's switch, then a
 * plugin's answer to `cbuild_swaps` (#135, D-397). The filter is WordPress's, so the decision sits here beside the
 * answer, not in the service (C-70, D-1134).
 *
 * @since 1.7.0
 */
final class SwapsOffer {

	/**
	 * Whether the kit offers smart swaps on the step shown: a slot to swap, the kit's Build tab's switch, then a
	 * plugin's answer (#135, D-397).
	 *
	 * @since 1.7.0
	 *
	 * @param State $state The build's state.
	 */
	public static function wanted( State $state ): bool {
		return array() !== BuildSwaps::slots( $state ) && self::offered( $state );
	}

	/**
	 * Whether the kit's switch, then a plugin, offers swaps.
	 *
	 * @param State $state The build's state.
	 */
	private static function offered( State $state ): bool {
		/**
		 * Filters whether the builder offers smart swaps for a kit. The swaps offered are still the fit engine's: a
		 * plugin turns them on or off, and never adds one.
		 *
		 * @since 1.3.0
		 *
		 * @param bool $offers Whether the kit's "Offer smart swaps" is on: true for a kit saved before 1.3.0.
		 * @param int  $kit    The kit product's ID.
		 */
		return true === apply_filters( 'cbuild_swaps', $state->kit->settings->swaps, $state->id );
	}
}
