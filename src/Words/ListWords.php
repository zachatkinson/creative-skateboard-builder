<?php
/**
 * Several values said together, as the page's language joins them (S3-8, D-1145).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Several values said together, as the page's language joins them.
 *
 * @since 1.8.0 Replaces `Front\Words\ListWords`, its 1.7.0 name, an alias of this class from 1.10.0 (D-2001, D-2581).
 */
final class ListWords {

	/**
	 * Values named as a choice, as "7.75″, 8.125″ or 9″": the last two joined by "or", the rest by commas.
	 *
	 * @since 1.0.0
	 *
	 * @param list<string> $values The values, in order.
	 */
	public static function either( array $values ): string {
		/* translators: 1: values joined by commas, such as 7.75″, 8.125″. 2: the last value, such as 9″. */
		return self::series( $values, __( '%1$s or %2$s', 'creative-skateboard-builder' ) );
	}

	/**
	 * Items said as a list in the page's language, as "wheels, bearings and hardware" (D-460): the last two joined by
	 * "and", the rest by commas, each through the plugin's own patterns. Never `wp_sprintf( '%l' )`, whose words are
	 * WordPress's own translation's: core's French for Canada joins two as "%1$s et %2$s.", which said "wheels et
	 * .hardware".
	 *
	 * @since 1.3.0
	 *
	 * @param list<string> $items The items, in order.
	 */
	public static function joined( array $items ): string {
		/* translators: 1: items joined by commas, or the first of two, such as wheels, bearings. 2: the last item, such as hardware. */
		return self::series( $items, _x( '%1$s and %2$s', 'the last two items in a list', 'creative-skateboard-builder' ) );
	}

	/**
	 * Two sentences, one after the other, as the page's language puts them (S3-18, D-1293): a translation that writes no
	 * space between sentences, as Chinese and Japanese do, takes it out of the pattern. Each sentence ends in its own
	 * mark.
	 *
	 * @since 1.7.0
	 *
	 * @param string $first  The first sentence, translated.
	 * @param string $second The sentence after it, translated.
	 */
	public static function sentences( string $first, string $second ): string {
		/* translators: 1: a sentence, such as "Hard Hat is now 8.5″.". 2: the sentence after it. */
		return sprintf( __( '%1$s %2$s', 'creative-skateboard-builder' ), $first, $second );
	}

	/**
	 * Sentences, one after the other, each pair as `sentences()` puts two (the 1.7.0 audit's UX-2, D-1794): a list of
	 * them is never joined by a space written in PHP. None gives an empty string.
	 *
	 * @since 1.7.0
	 *
	 * @param list<string> $sentences The sentences, translated, in order.
	 */
	public static function sentencesOf( array $sentences ): string {
		$joined = array_shift( $sentences ) ?? '';
		foreach ( $sentences as $sentence ) {
			$joined = self::sentences( $joined, $sentence );
		}
		return $joined;
	}

	/**
	 * Values in a line: one alone, two in the pattern given, more by the list's separator and the last two in the
	 * pattern.
	 *
	 * @param list<string> $values   The values, in order.
	 * @param string       $last_two The pattern that joins the last two, translated, such as "%1$s and %2$s".
	 */
	private static function series( array $values, string $last_two ): string {
		$last = array_pop( $values );
		if ( null === $last ) {
			return '';
		}
		if ( array() === $values ) {
			return $last;
		}
		return sprintf( $last_two, implode( _x( ', ', 'between values in a list', 'creative-skateboard-builder' ), $values ), $last );
	}
}
