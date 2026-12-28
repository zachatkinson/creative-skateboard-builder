<?php
/**
 * The titles of the part panel's cards that the server draws.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Picture and Wheel pack cards are titled by the admin kit's description and by the template's page with no
 * script; each wrote its own words (the 1.14.0 audit's ADM-313, D-830).
 *
 * @since 1.14.0
 */
final class CardNames {

	/**
	 * The Picture card's title.
	 *
	 * @since 1.14.0
	 */
	public static function picture(): string {
		return __( 'Picture', 'creative-skateboard-builder' );
	}

	/**
	 * The Wheel pack card's title.
	 *
	 * @since 1.14.0
	 */
	public static function pack(): string {
		return __( 'Wheel pack', 'creative-skateboard-builder' );
	}
}
