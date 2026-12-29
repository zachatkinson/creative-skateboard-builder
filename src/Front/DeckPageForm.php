<?php
/**
 * What a deck's page does with WooCommerce's form.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The three ways `ArtworkStart` leaves a deck's page's form (#373, #374, D-3808, D-3812), as an enum: they were the
 * string constants `KEPT`, `SIMPLE` and `VARIABLE` of `ArtworkStartAnswer` (docs/STANDARDS.md, Enums stand in for string
 * constants; the 1.14.0 whole read's FRT-107). `ArtworkStartAnswer::form()` still answers the string, and its
 * `SIMPLE` and `VARIABLE` are the cases' values, as 1.13.0's `ArtworkStart` compares them (D-208).
 *
 * @since 1.14.0
 */
enum DeckPageForm: string {

	/**
	 * The page keeps WooCommerce's form: the deck is not sold only with artwork.
	 */
	case Kept = 'kept';

	/**
	 * A simple deck's form is left out, its stock line kept.
	 */
	case Simple = 'simple';

	/**
	 * A variable deck's form keeps its choices and loses its button.
	 */
	case Variable = 'variable';

	/**
	 * What the deck's page does with WooCommerce's form.
	 *
	 * @since 1.14.0
	 *
	 * @param bool $bare     Whether the deck is sold only with artwork (`ArtRequired::bare()`).
	 * @param bool $variable Whether it is a variable product.
	 */
	public static function of( bool $bare, bool $variable ): self {
		if ( ! $bare ) {
			return self::Kept;
		}
		return $variable ? self::Variable : self::Simple;
	}
}
