<?php
/**
 * What deck-alone mode says while it asks a deck's width.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deck-alone mode opened from a variable deck's page before a width is chosen (#430, D-4247): the step names the deck
 * and asks its width, with no step count, as no later step comes (#446, D-4292).
 *
 * @since 1.16.0
 */
final class AloneWidthWords {

	/**
	 * The step's heading and the page's title.
	 *
	 * @since 1.16.0
	 *
	 * @param string $name The deck's name.
	 */
	public static function heading( string $name ): string {
		/* translators: %s: a deck's name, such as "Blank deck, your own graphic". */
		return sprintf( __( 'Choose a width for %s', 'creative-skateboard-builder' ), $name );
	}
}
