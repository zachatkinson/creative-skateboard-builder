<?php
/**
 * What is said where a deck that takes the shopper's graphic has none.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Artwork required (#373, D-3808): the deck page's button, the review's missing piece, and why the cart refuses a
 * complete or a deck with none.
 *
 * @since 1.13.0
 */
final class ArtRequiredWords {

	/**
	 * The deck page's button, in place of Build a complete with this deck.
	 *
	 * @since 1.13.0
	 */
	public static function button(): string {
		return __( 'Add artwork to this board', 'creative-skateboard-builder' );
	}

	/**
	 * The review's missing piece, linked to the deck step.
	 *
	 * @since 1.13.0
	 */
	public static function missing(): string {
		return __( 'Add your artwork', 'creative-skateboard-builder' );
	}

	/**
	 * What the shop's lists' button does on a deck sold only with artwork, for a screen reader (the M23 audit's F9,
	 * D-4017).
	 *
	 * @since 1.13.0
	 *
	 * @param string $name The deck's name.
	 */
	public static function describe( string $name ): string {
		/* translators: %s: a deck's name. */
		return sprintf( __( 'Add your artwork to “%s”', 'creative-skateboard-builder' ), $name );
	}

	/**
	 * Why the cart refuses a complete on a deck that takes the shopper's graphic, with none placed.
	 *
	 * @since 1.13.0
	 */
	public static function complete(): string {
		return __( 'This deck is printed with your artwork. Add your artwork on the deck step, then add the complete to the cart.', 'creative-skateboard-builder' );
	}

	/**
	 * Why the cart refuses the deck added on its own.
	 *
	 * @since 1.13.0
	 */
	public static function bare(): string {
		/* translators: %s: the deck page's button, "Add artwork to this board", as its own string is translated. */
		return sprintf( __( 'This deck is sold only with your artwork. Use %s on its page.', 'creative-skateboard-builder' ), self::button() );
	}
}
