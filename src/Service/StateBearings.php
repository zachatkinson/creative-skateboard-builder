<?php
/**
 * Whether a build's wheels come with their bearings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Rule\BearingRule;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A rule of the build's state, which the state answer and the review both ask: the wheels counted come with their
 * bearings (spec: Bearings, D-246). It was a member of `Front\Builder`, the request handler (the 1.12.0 release
 * audit's DRY finding 15, D-3730); `State` shipped in 0.4.0 and gains no static member (D-1351), so it has a class of
 * its own. `Builder::bearingsIncluded()`, which 1.11.0's code called while an update ran, is removed (D-3790).
 *
 * @since 1.12.0
 */
final class StateBearings {

	/**
	 * Whether the wheels the build counts come with their bearings, so the bearings slot is no step and counts as
	 * filled. A bearing picked before such wheels stays a step until the change list takes it.
	 *
	 * @since 1.12.0
	 *
	 * @param State $state The build's state.
	 */
	public static function included( State $state ): bool {
		return BearingRule::comesWith( $state->counted()[ SlotKey::WHEELS ] ?? null );
	}
}
