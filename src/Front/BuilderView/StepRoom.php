<?php
/**
 * The room a step's cards keep, from a pick's press to the shopper's next press, for the words its answer brings
 * (#228, D-2616).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Fit\SwapKind;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\PriceChange;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\PriceWords;
use CreativeBranding\SkateboardBuilder\Words\SwapWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The longest words a pick's answer can bring to a step's cards, kept unseen under them from the press.
 *
 * A pick's answer says under each card what it changes against the pick, and gives the picked card its smart swap.
 * On a real host that answer comes past the 500 ms CLS leaves out after the press (D-406), and its words, longer than
 * the line kept for them, moved the cards under them. No change is larger than the step's dearest part, so its price
 * bounds every amount; a swap names one of the step's parts, so the longest name bounds its name.
 *
 * @since 1.10.0
 */
final class StepRoom {

	/**
	 * The room's words, from the step's cards, as custom properties for the step's lists to hold once, not each card
	 * (D-2781): every change a part can say at the dearest price, and every swap naming the longest name at that price.
	 * The dearest price is the step's over every part it holds, listed or not; the longest name is the listed cards'
	 * alone, as a name past the page is not read (D-2616). A step that holds one part offers no swap, so keeps no room
	 * for one (D-2781).
	 *
	 * @since 1.10.0
	 *
	 * @param list<array<string, mixed>> $cards   The step's cards, as the view lists them.
	 * @param string                     $dearest The price of the step's dearest part, listed or not, as the shop writes it.
	 * @param int                        $parts   How many parts the step holds, listed or not; the cards listed at least.
	 */
	public static function of( array $cards, string $dearest, int $parts ): string {
		$price = self::widest( array( $dearest, ...array_map( static fn( array $card ): string => Cast::str( $card['price'] ?? null ), $cards ) ) );
		// A step that lists nothing has no card to keep room on, and a step whose cards say no price no change.
		if ( array() === $cards || '' === $price ) {
			return '';
		}
		$name  = self::widest( array_map( static fn( array $card ): string => Cast::str( $card['name'] ?? null ), $cards ) );
		$words = array(
			'more' => self::widest( array( PriceWords::change( PriceChange::More->value, $price ), PriceWords::change( PriceChange::Free->value, $price ), PriceWords::change( PriceChange::Included->value, $price ) ) ),
			'less' => PriceWords::change( PriceChange::Less->value, $price ),
			'down' => SwapWords::swap( SwapKind::Less->value, $name, -1, $price ),
			'up'   => self::widest( array( SwapWords::swap( SwapKind::Better->value, $name, 1, $price ), SwapWords::swap( SwapKind::Better->value, $name, -1, $price ), SwapWords::swap( SwapKind::Better->value, $name, 0, $price ) ) ),
		);
		if ( max( count( $cards ), $parts ) < 2 ) {
			unset( $words['down'], $words['up'] );
		}
		$style = array();
		foreach ( $words as $key => $said ) {
			$style[] = '--cbuild-room-' . $key . ':' . self::quoted( $said );
		}
		return implode( ';', $style );
	}

	/**
	 * The longest words, by their characters: the amounts are in tabular figures, so the longest is the widest; a
	 * name's characters only near its width, as no width is measured on the server (D-2616).
	 *
	 * @param list<string> $all The words.
	 */
	private static function widest( array $all ): string {
		$longest = '';
		foreach ( $all as $words ) {
			if ( mb_strlen( $words ) > mb_strlen( $longest ) ) {
				$longest = $words;
			}
		}
		return $longest;
	}

	/**
	 * Words as a CSS string: in quotes, a backslash and a quote escaped, and a control character a space, so a part's
	 * name ends no declaration.
	 *
	 * @param string $words The words.
	 */
	private static function quoted( string $words ): string {
		return '"' . addcslashes( (string) preg_replace( '/[\x00-\x1F\x7F]/', ' ', $words ), '\\"' ) . '"';
	}
}
