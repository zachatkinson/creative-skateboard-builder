<?php
/**
 * The names of the two lists the Overview opens, as its tiles and the lists' own views say them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Overview;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 1.14.0 audit's ADM-105 (D-4112): the Orders list's view and the Overview's tile are one list, "Graphics to
 * approve", and the Products list's view and its tile another, "Decks that take a graphic". Each name is written here
 * once, so the tile and the view it opens are never called apart.
 *
 * @since 1.14.0
 */
final class ListNames {

	/**
	 * The orders that hold a graphic waiting for review.
	 *
	 * @since 1.14.0
	 */
	public static function approve(): string {
		return __( 'Graphics to approve', 'creative-skateboard-builder' );
	}

	/**
	 * The decks that take a shopper's own graphic.
	 *
	 * @since 1.14.0
	 */
	public static function decks(): string {
		return __( 'Decks that take a graphic', 'creative-skateboard-builder' );
	}
}
