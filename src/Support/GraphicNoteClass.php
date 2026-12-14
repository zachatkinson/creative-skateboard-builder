<?php
/**
 * The class on the deck's note, in the cart, of a line that carries the shopper's own graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A theme, a cart drawer or Creative Checkout styles the note by it: the Cart and Checkout blocks class the note's row
 * by its label's words, which change with the language (Cowork's 1.10.0 review, #352, D-3257). On a class of its own,
 * as `ThemeClasses` is 1.10.0's (D-1351); `ThemeClasses::all()` lists it.
 *
 * @since 1.11.0
 */
final class GraphicNoteClass {

	/**
	 * The note's span, inside the deck's item data.
	 *
	 * @since 1.11.0
	 */
	public const NOTE = 'cbuild-graphic-note';
}
