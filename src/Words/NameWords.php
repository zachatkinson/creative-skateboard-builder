<?php
/**
 * How a part, a slot or a build is named in words (S3-8, D-1145).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How a part, a slot or a build is named in words.
 *
 * @since 1.8.0 Replaces `Front\Words\NameWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class NameWords {

	/**
	 * A part's label in the picture of what is in the box (spec: The picture): its slot, then its brand and its
	 * size where it has them, as "Wheels: Retna, 54 mm".
	 *
	 * @since 0.6.0
	 *
	 * @param string $label The slot's label.
	 * @param string $brand The brand's name, or empty.
	 * @param string $size  The part's size as a person reads it, or empty.
	 */
	public static function boxed( string $label, string $brand, string $size ): string {
		if ( '' !== $brand && '' !== $size ) {
			/* translators: 1: a slot's label, such as Wheels. 2: a brand's name. 3: a size, such as 54 mm. */
			return sprintf( __( '%1$s: %2$s, %3$s', 'creative-skateboard-builder' ), $label, $brand, $size );
		}
		if ( '' === $brand && '' === $size ) {
			return $label;
		}
		return LineWords::named( $label, '' === $brand ? $size : $brand );
	}

	/**
	 * A part as a share card names it, by its brand and its size, as "Retna 54 mm"; either alone where it has one.
	 *
	 * @since 0.7.0
	 *
	 * @param string $brand The brand's name, or empty.
	 * @param string $size  The part's size as a person reads it, or empty.
	 */
	public static function branded( string $brand, string $size ): string {
		if ( '' === $brand || '' === $size ) {
			return '' === $brand ? $size : $brand;
		}
		/* translators: 1: a brand's name, such as Retna. 2: a size, such as 54 mm. */
		return sprintf( _x( '%1$s %2$s', 'a brand and a size', 'creative-skateboard-builder' ), $brand, $size );
	}

	/**
	 * A complete's name on its share card (spec: SEO), as "8.25 in complete: Rascals, Independent 8.5 in, Retna
	 * 54 mm". The parts are joined as the site's language joins a list.
	 *
	 * @since 0.7.0
	 *
	 * @param string       $width The deck's width as a person reads it, or empty.
	 * @param list<string> $parts The parts a complete is known by, each as branded() names it.
	 */
	public static function complete( string $width, array $parts ): string {
		$list = ListWords::joined( $parts );
		if ( '' === $width ) {
			if ( '' === $list ) {
				return __( 'A complete', 'creative-skateboard-builder' );
			}
			/* translators: %s: the build's parts, as "Rascals, Independent 8.5 in and Retna 54 mm". */
			return sprintf( __( 'Complete: %s', 'creative-skateboard-builder' ), $list );
		}
		if ( '' === $list ) {
			/* translators: %s: the deck's width, such as 8.25 in. */
			return sprintf( __( '%s complete', 'creative-skateboard-builder' ), $width );
		}
		/* translators: 1: the deck's width, such as 8.25 in. 2: the build's parts, as "Rascals, Independent 8.5 in and Retna 54 mm". */
		return sprintf( __( '%1$s complete: %2$s', 'creative-skateboard-builder' ), $width, $list );
	}

	/**
	 * The build in a sentence, for whoever cannot see its picture (spec: The picture, a written description). Each
	 * part is said by its slot, since a part's name may hold commas of its own (Cowork's review, minor 15).
	 *
	 * @since 0.6.0
	 *
	 * @param list<array{0: string, 1: string}> $parts Each part's slot label and name, in step order.
	 */
	public static function built( array $parts ): string {
		if ( array() === $parts ) {
			return __( 'Nothing is chosen yet.', 'creative-skateboard-builder' );
		}
		/* translators: %s: each part of the build, by its slot, as "Deck: …; Trucks: …". */
		return sprintf( __( 'The build so far: %s.', 'creative-skateboard-builder' ), self::parts( $parts ) );
	}

	/**
	 * A build's parts, each said by its slot as `LineWords::named()` says it, joined as "Deck: …; Trucks: …": the one
	 * list the builder's description and the workshop's both say (the 1.8.0 release audit's COH-3, D-2050). Empty for
	 * no part.
	 *
	 * @since 1.8.0
	 *
	 * @param list<array{0: string, 1: string}> $parts Each part's slot label and name, in step order.
	 */
	public static function parts( array $parts ): string {
		$said = array();
		foreach ( $parts as [ $label, $name ] ) {
			$said[] = LineWords::named( $label, $name );
		}
		/* translators: Between two parts of the build, as in "Deck: …; Trucks: …". */
		return implode( _x( '; ', 'between the parts of a build', 'creative-skateboard-builder' ), $said );
	}

	/**
	 * A slot's label inside a sentence, as "Change deck": its first letter small, unless the label is written in
	 * capitals, as a brand's may be, or the language keeps a noun's capital (Cowork's review, minors 5 and 14).
	 *
	 * @since 0.6.0
	 *
	 * @param string $label The slot's label, as the shop wrote it.
	 */
	public static function inSentence( string $label ): string {
		/* translators: Leave as "lowercase" where a slot's label, such as Grip tape, starts with a small letter inside a sentence, as in English and French. Write anything else, such as "keep", where it keeps its capital, as in German. */
		if ( 'lowercase' !== _x( 'lowercase', 'a slot label inside a sentence', 'creative-skateboard-builder' ) ) {
			return $label;
		}
		// mb_substr() is WordPress's where PHP has no mbstring; the case changes are not, so without it a letter outside
		// ASCII keeps its case, as WpTextFolding folds (#72).
		$second = mb_substr( $label, 1, 1 );
		$upper  = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $second, 'UTF-8' ) : strtoupper( $second );
		if ( '' === $second || $upper === $second ) {
			return $label;
		}
		$first = mb_substr( $label, 0, 1 );
		return ( function_exists( 'mb_strtolower' ) ? mb_strtolower( $first, 'UTF-8' ) : strtolower( $first ) ) . mb_substr( $label, 1 );
	}
}
