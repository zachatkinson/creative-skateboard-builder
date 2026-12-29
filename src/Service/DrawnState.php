<?php
/**
 * Whether a build's state gets a picture.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which states get a picture: a build every slot of which is answered and nothing refused. `BuildDrawings` and
 * `ComposedPictures` each wrote the test (the 1.14.0 whole read's SRV-17); both are earlier releases' classes, so the
 * rule has a class of its own (D-1351).
 *
 * @since 1.14.0
 */
final class DrawnState {

	/**
	 * Whether the state is drawn.
	 *
	 * @since 1.14.0
	 *
	 * @param State $state The build's state.
	 */
	public static function is( State $state ): bool {
		return $state->ready() && array() === $state->refused;
	}
}
