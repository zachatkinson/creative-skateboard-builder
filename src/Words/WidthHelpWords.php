<?php
/**
 * The deck step's width question and its help, as their labels say them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The labels of the deck step's width question, its guide and its "I don't know their size" button, said once for the
 * builder and for the Build tab, which quotes them (the 1.13.0 release audit's ADM-10, D-3897): M23 renamed the
 * guide's label and the Build tab's quote of it was edited by hand. A class of its own, as `Front\BuilderView`'s
 * classes are 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class WidthHelpWords {

	/**
	 * The deck step's question, where it asks for a width.
	 *
	 * @since 1.13.0
	 */
	public static function question(): string {
		return __( 'What width do you ride?', 'creative-skateboard-builder' );
	}

	/**
	 * The guide's summary, which opens it.
	 *
	 * @since 1.13.0
	 */
	public static function summary(): string {
		return __( 'Not sure? Help me pick a width', 'creative-skateboard-builder' );
	}

	/**
	 * The button for a shopper who does not know the rider's size.
	 *
	 * @since 1.13.0
	 */
	public static function unknown(): string {
		return __( 'I don\'t know their size', 'creative-skateboard-builder' );
	}
}
