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
 * The labels of the deck step's width question, its guide and its "I don't know the size" button, said once for the
 * builder and for the Build tab, which quotes them (the 1.13.0 release audit's ADM-10, D-3897): M23 renamed the
 * guide's label and the Build tab's quote of it was edited by hand. A class of its own, as `Front\BuilderView`'s
 * classes are 1.12.0's (D-1351). The help's sentences are said here too, so the view words none (the M23 audit's F2,
 * D-4011).
 *
 * @since 1.13.0
 */
final class WidthHelpWords {

	/**
	 * The deck step's question, where it asks for a width. Until 1.14.0 it was worded for who the board is for, a
	 * gift's asking what width they ride (D-4036) and, in 1.14.0's work, a first board's which width suits them
	 * (D-4091); from 1.14.0 there is no such answer, so it is asked one way (#420, D-4124). It still takes the
	 * argument a caller from 1.13.0 passes, in the request that replaces the files (D-208), and reads it not.
	 *
	 * @since 1.13.0
	 * @since 1.14.0 Asks one way.
	 *
	 * @param bool $gift Until 1.14.0, whether the board is a gift. Read by nothing.
	 */
	public static function question( bool $gift = false ): string {
		unset( $gift );
		return __( 'What width do you ride?', 'creative-skateboard-builder' );
	}

	/**
	 * The guide's label, which opens it: from 1.14.0 "I don't know", a choice beside the widths that opens the sizing
	 * chart (#420, D-4124).
	 *
	 * @since 1.13.0
	 * @since 1.14.0 Says "I don't know".
	 */
	public static function summary(): string {
		return __( 'I don\'t know', 'creative-skateboard-builder' );
	}

	/**
	 * The button for a shopper who does not know the rider's size.
	 *
	 * @since 1.13.0
	 */
	public static function unknown(): string {
		return __( 'I don\'t know the size', 'creative-skateboard-builder' );
	}

	/**
	 * What the help asks of the shopper.
	 *
	 * @since 1.13.0
	 */
	public static function intro(): string {
		return __( 'Pick what you know, and the builder suggests a width.', 'creative-skateboard-builder' );
	}

	/**
	 * The shoe sizes' chart, named for US sizes where the rows are the plugin's own.
	 *
	 * @since 1.13.0
	 *
	 * @param bool $us Whether the rows are the plugin's US sizes; a shop's own say which sizes they are in their own words.
	 */
	public static function byShoe( bool $us ): string {
		return $us ? __( 'By shoe size (US)', 'creative-skateboard-builder' ) : __( 'By shoe size', 'creative-skateboard-builder' );
	}

	/**
	 * The heights' chart.
	 *
	 * @since 1.13.0
	 */
	public static function byHeight(): string {
		return __( 'By height', 'creative-skateboard-builder' );
	}

	/**
	 * Why, for "I don't know the size": the width to try, or that none of the common width is in stock.
	 *
	 * @since 1.13.0
	 *
	 * @param string|null $width  The width suggested, in words, or null where none is in stock.
	 * @param string      $widths The deck widths the row comes to, in words.
	 */
	public static function common( ?string $width, string $widths ): string {
		if ( null === $width ) {
			/* translators: %s: deck widths, such as 8″ to 8.25″. */
			return sprintf( __( 'The shop\'s most common width for adults is %s, and none is in stock right now.', 'creative-skateboard-builder' ), $widths );
		}
		/* translators: %s: a deck width, such as 8.25″. */
		return sprintf( __( 'Try %s: the shop\'s most common width for adults.', 'creative-skateboard-builder' ), $width );
	}

	/**
	 * Why, for a height: the width to try and what riders of it ride, or that none of theirs is in stock.
	 *
	 * @since 1.13.0
	 *
	 * @param string|null $width  The width suggested, in words, or null where none is in stock.
	 * @param string      $row    The heights, in words.
	 * @param string      $widths The deck widths the row comes to, in words.
	 */
	public static function height( ?string $width, string $row, string $widths ): string {
		if ( null === $width ) {
			/* translators: 1: a range of heights, such as 5′3″ to 5′8″ (160 cm to 173 cm). 2: deck widths, such as 7.75″ to 8″. */
			return sprintf( __( 'Riders of %1$s usually ride %2$s, and none is in stock right now.', 'creative-skateboard-builder' ), $row, $widths );
		}
		/* translators: 1: a deck width, such as 8″. 2: a range of heights, such as 5′3″ to 5′8″ (160 cm to 173 cm). 3: deck widths, such as 7.75″ to 8″. */
		return sprintf( __( 'Try %1$s: riders of %2$s usually ride %3$s.', 'creative-skateboard-builder' ), $width, $row, $widths );
	}

	/**
	 * Why, for a shoe size: the width to try and what riders with it ride, or that none of theirs is in stock.
	 *
	 * @since 1.13.0
	 *
	 * @param string|null $width  The width suggested, in words, or null where none is in stock.
	 * @param string      $row    The shoe sizes, as the kit's guide writes them.
	 * @param string      $widths The deck widths the row comes to, in words.
	 */
	public static function shoe( ?string $width, string $row, string $widths ): string {
		if ( null === $width ) {
			/* translators: 1: a shoe size from the kit's width guide, such as 8.5 to 9. 2: deck widths, such as 8″ to 8.25″. */
			return sprintf( __( 'Riders with shoe size %1$s usually ride %2$s, and none is in stock right now.', 'creative-skateboard-builder' ), $row, $widths );
		}
		/* translators: 1: a deck width, such as 8″. 2: a shoe size from the kit's width guide, such as 8.5 to 9. 3: deck widths, such as 8″ to 8.25″. */
		return sprintf( __( 'Try %1$s: riders with shoe size %2$s usually ride %3$s.', 'creative-skateboard-builder' ), $width, $row, $widths );
	}

	/**
	 * Above the nearest widths in stock, where none of the row's is.
	 *
	 * @since 1.13.0
	 */
	public static function nearest(): string {
		return __( 'The nearest widths in stock:', 'creative-skateboard-builder' );
	}

	/**
	 * Where no deck is in stock in any width.
	 *
	 * @since 1.13.0
	 */
	public static function none(): string {
		return __( 'No deck is in stock in any width right now.', 'creative-skateboard-builder' );
	}
}
