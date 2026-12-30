<?php
/**
 * A width's button in the deck step's width question.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A width's button, as the kit's question (`WidthQuestion`) and the question for one variable deck in deck-alone mode
 * (`Front\AloneBoard`, D-4247) both draw it: its count in words, its name as said, and not pressable with none in
 * stock. One home for the words and the rule (the 1.15.0 audit's P-1, D-4260). A class of its own, as `WidthQuestion`
 * shipped before it and gains no member another class reaches (D-1351).
 *
 * @since 1.15.0
 */
final class WidthButton {

	/**
	 * The button.
	 *
	 * @since 1.15.0
	 *
	 * @param string $value   The width as the link names it, such as `8.25in`.
	 * @param string $text    The width as its button says it, such as 8.25″.
	 * @param int    $stock   How many decks of the width are in stock.
	 * @param bool   $pressed Whether the width is the one asked.
	 * @param bool   $counted Whether the count is said where some are in stock: not for one deck's own widths, which
	 *                        are each one deck.
	 * @return array{value: string, text: string, count: string, said: string, pressed: string, disabled: bool}
	 */
	public static function of( string $value, string $text, int $stock, bool $pressed, bool $counted = true ): array {
		$counted = $counted || 0 === $stock;
		return array(
			'value'    => $value,
			'text'     => $text,
			'count'    => $counted ? self::count( $stock ) : '',
			// The button's name, as words (the auditor's M10 review, 13).
			'said'     => $counted ? self::said( $text, $stock ) : $text,
			'pressed'  => $pressed ? 'true' : 'false',
			// A width with nothing in stock leads to an empty list, so it is not offered (Baymard; #381, D-3801).
			'disabled' => 0 === $stock,
		);
	}

	/**
	 * A width's count, as its button shows it: "12 decks", or "None in stock".
	 *
	 * @param int $stock How many decks of the width are in stock.
	 */
	private static function count( int $stock ): string {
		if ( 0 === $stock ) {
			return __( 'None in stock', 'creative-skateboard-builder' );
		}
		/* translators: %s: how many decks of a width are in stock. */
		return sprintf( _n( '%s deck', '%s decks', $stock, 'creative-skateboard-builder' ), PlainNumber::of( $stock ) );
	}

	/**
	 * A width's button said as words: "8.25″, 12 decks", or "8.25″, none in stock".
	 *
	 * @param string $text  The width, such as 8.25″.
	 * @param int    $stock How many decks of the width are in stock.
	 */
	private static function said( string $text, int $stock ): string {
		if ( 0 === $stock ) {
			/* translators: %s: a deck width, such as 8.25″. */
			return sprintf( __( '%s, none in stock', 'creative-skateboard-builder' ), $text );
		}
		// The visible words, so the name holds what is seen (WCAG 2.5.3): "8.25″, 12 decks".
		/* translators: 1: a deck width, such as 8.25″. 2: how many decks of that width are in stock, such as 12 decks. */
		return sprintf( _x( '%1$s, %2$s', 'a deck width and how many are in stock', 'creative-skateboard-builder' ), $text, self::count( $stock ) );
	}
}
