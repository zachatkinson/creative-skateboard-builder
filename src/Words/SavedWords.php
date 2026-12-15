<?php
/**
 * What My builds and the compare view say of a saved build that can't be priced as it was saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each sentence once, where the compare view and My builds' template each wrote it (the 1.11.0 release audit's D-3,
 * D-3544).
 *
 * @since 1.11.0
 */
final class SavedWords {

	/**
	 * The kit the build was saved from is no longer sold.
	 *
	 * @since 1.11.0
	 */
	public static function gone(): string {
		return __( 'The shop no longer sells this kit.', 'creative-skateboard-builder' );
	}

	/**
	 * A part of the build has changed since it was saved.
	 *
	 * @since 1.11.0
	 */
	public static function changed(): string {
		return __( 'A part has changed since you saved it. Open the build to see which.', 'creative-skateboard-builder' );
	}
}
