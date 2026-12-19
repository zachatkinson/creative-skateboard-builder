<?php
/**
 * The lines a part's card says beside its fit and its price (S3-8, D-1145).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The lines a part's card says beside its fit and its price.
 *
 * The other sizes its look comes in, the ready builds that pick it, and its rating.
 *
 * @since 1.8.0 Replaces `Front\Words\CardWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class CardWords {

	/**
	 * The other sizes a look comes in, on its card, in a line: named where there are one or two, as "Also in 8″ and
	 * 8.5″" (D-240), and counted past two, as "Also in 6 other widths", so a deck sold in seven widths does not list six
	 * over three lines (F31, D-399).
	 *
	 * @since 1.0.0
	 *
	 * @param list<string> $sizes The other sizes, as a person reads them, in order.
	 */
	public static function also( array $sizes ): string {
		if ( array() === $sizes ) {
			return '';
		}
		$count = count( $sizes );
		if ( $count > 2 ) {
			/* translators: %s: how many other widths a deck is made in, such as 6. */
			return sprintf( _n( 'Also in %s other width', 'Also in %s other widths', $count, 'creative-skateboard-builder' ), PlainNumber::of( $count ) );
		}
		/* translators: %s: one size, or two joined as the site's language joins a list, such as 8″ and 8.5″. */
		return sprintf( __( 'Also in %s', 'creative-skateboard-builder' ), ListWords::joined( $sizes ) );
	}

	/**
	 * The one size a look comes in, on a deck's compact card, as "Only in 8.25″" (F14, #99).
	 *
	 * @since 1.1.0
	 *
	 * @param string $size The size, as a person reads it, or empty.
	 */
	public static function only( string $size ): string {
		if ( '' === $size ) {
			return '';
		}
		/* translators: %s: the one size a deck is made in, such as 8.25″. */
		return sprintf( __( 'Only in %s', 'creative-skateboard-builder' ), $size );
	}

	/**
	 * The ready builds that pick a part, on its card, as "Picked for Street and Cruiser" (#137, D-392); empty where
	 * none does.
	 *
	 * @since 1.3.0
	 *
	 * @param list<string> $names The ready builds' names, as the shopper reads them on their tiles, in the kit's order.
	 */
	public static function pickedFor( array $names ): string {
		if ( array() === $names ) {
			return '';
		}
		/* translators: %s: ready builds' names joined as the site's language joins a list, such as Street and Cruiser. */
		return sprintf( __( 'Picked for %s', 'creative-skateboard-builder' ), ListWords::joined( $names ) );
	}

	/**
	 * A part's star rating as words, the text the stars stand for, as "4.5 out of 5, 12 reviews" (#137, D-392): the
	 * average to one decimal, a whole one without it, and the count, both in the language's separators.
	 *
	 * @since 1.3.0
	 *
	 * @param float $average The average rating, 0 to 5, as WooCommerce keeps it.
	 * @param int   $count   How many reviews it is the average of.
	 */
	public static function rating( float $average, int $count ): string {
		return sprintf(
			/* translators: 1: an average star rating, such as 4.5. 2: how many reviews it is the average of. */
			_n( '%1$s out of 5, %2$s review', '%1$s out of 5, %2$s reviews', $count, 'creative-skateboard-builder' ),
			self::average( $average ),
			PlainNumber::of( $count )
		);
	}

	/**
	 * A part's star rating shown short beside its stars, as "4.5 (12)" (#137, D-393), so it shares a line with the
	 * ready builds' pick on a card as narrow as a desktop's. The sentence from rating() is what a screen reader says.
	 *
	 * @since 1.3.0
	 *
	 * @param float $average The average rating, 0 to 5, as WooCommerce keeps it.
	 * @param int   $count   How many reviews it is the average of.
	 */
	public static function score( float $average, int $count ): string {
		return sprintf(
			/* translators: 1: an average star rating, such as 4.5. 2: how many reviews it is the average of. Shown beside the stars. */
			_x( '%1$s (%2$s)', 'a rating and its count of reviews', 'creative-skateboard-builder' ),
			self::average( $average ),
			PlainNumber::of( $count )
		);
	}

	/**
	 * An average rating to one decimal, a whole one without it, in the language's decimal separator, as its count is: a
	 * rating is no price.
	 *
	 * @param float $average The average rating, 0 to 5.
	 */
	private static function average( float $average ): string {
		$tenths = round( $average * 10 );
		return PlainNumber::of( $tenths / 10, 0 === $tenths % 10 ? 0 : 1 );
	}
}
