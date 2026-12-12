<?php
/**
 * The words that say until when a saved build's graphic is kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * As a build is saved with the shopper's own graphic, and beside it in My builds (#299, D-2738).
 *
 * @since 1.10.0
 */
final class KeptWords {

	/**
	 * Until when the shop keeps the graphic, unless an order holds it.
	 *
	 * @since 1.10.0
	 *
	 * @param string $date The day, as the shop writes dates.
	 */
	public static function until( string $date ): string {
		/* translators: %s: the day the shop deletes the shopper's graphic, as the shop writes dates, such as 16 December 2026. */
		return sprintf( __( 'Your graphic is kept until %s unless you order this build.', 'creative-skateboard-builder' ), $date );
	}

	/**
	 * The build's graphic is gone.
	 *
	 * @since 1.10.0
	 */
	public static function gone(): string {
		return __( 'The shop no longer keeps this build\'s graphic. Open the build to upload it again.', 'creative-skateboard-builder' );
	}
}
