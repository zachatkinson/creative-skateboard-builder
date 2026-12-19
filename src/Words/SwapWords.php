<?php
/**
 * A smart swap's words (S3-8, D-1145).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A smart swap's words.
 *
 * Its control, and what it changed, said after it.
 *
 * @since 1.8.0 Replaces `Front\Words\SwapWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class SwapWords {

	/**
	 * A smart swap's control (#135, D-397): what it swaps in and what it does to the total. The board's says its saving
	 * alone; a slot's names the part.
	 *
	 * @since 1.3.0
	 *
	 * @param string $kind   `board`, `less` or `better`.
	 * @param string $name   The part it swaps in, for a slot's.
	 * @param int    $change The total's change in minor units: below 0 for less.
	 * @param string $amount The change with no sign, as the shop writes prices.
	 */
	public static function swap( string $kind, string $name, int $change, string $amount ): string {
		if ( 'board' === $kind ) {
			/* translators: %s: an amount of money, such as $3.00. */
			return sprintf( __( 'Same board for %s less', 'creative-skateboard-builder' ), $amount );
		}
		if ( 'less' === $kind ) {
			/* translators: 1: a part's name. 2: an amount of money, such as $2.00. */
			return sprintf( __( 'For less: %1$s, %2$s less', 'creative-skateboard-builder' ), $name, $amount );
		}
		if ( $change > 0 ) {
			/* translators: 1: a part's name. 2: an amount of money, such as $2.00. */
			return sprintf( __( 'Step up: %1$s, %2$s more', 'creative-skateboard-builder' ), $name, $amount );
		}
		return $change < 0
			? sprintf( /* translators: 1: a part's name. 2: an amount of money, such as $2.00. */ __( 'Step up: %1$s, %2$s less', 'creative-skateboard-builder' ), $name, $amount )
			: sprintf( /* translators: %s: a part's name. */ __( 'Step up: %s, same price', 'creative-skateboard-builder' ), $name );
	}

	/**
	 * What a smart swap changed, said after it (#135, D-397): the slots by their labels, as the site's language joins a
	 * list.
	 *
	 * @since 1.3.0
	 *
	 * @param list<string> $labels The slots' labels.
	 */
	public static function swapped( array $labels ): string {
		/* translators: %s: slots' labels joined as the site's language joins a list, such as wheels and hardware. */
		return sprintf( __( 'Swapped: %s.', 'creative-skateboard-builder' ), ListWords::joined( array_map( NameWords::inSentence( ... ), $labels ) ) );
	}
}
