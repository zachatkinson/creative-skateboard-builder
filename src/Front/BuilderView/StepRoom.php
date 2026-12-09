<?php
/**
 * The room a step's cards keep, from a pick's press to the shopper's next press, for the words its answer brings
 * (#228, D-2616).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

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
	 * The room's words, from the step's cards: a change up and one down at the dearest price, and a swap down and one up
	 * naming the longest name at that price.
	 *
	 * @since 1.10.0
	 *
	 * @param list<array<string, mixed>> $cards The step's cards, as the view lists them.
	 * @return array{more: string, less: string, down: string, up: string}
	 */
	public static function of( array $cards ): array {
		$price = self::longest( $cards, 'price' );
		$name  = self::longest( $cards, 'name' );
		if ( '' === $price ) {
			return self::none();
		}
		return array(
			'more' => PriceWords::change( 'more', $price ),
			'less' => PriceWords::change( 'less', $price ),
			'down' => SwapWords::swap( 'less', $name, -1, $price ),
			'up'   => SwapWords::swap( 'better', $name, 1, $price ),
		);
	}

	/**
	 * No room: the review's, and a step that lists nothing.
	 *
	 * @since 1.10.0
	 *
	 * @return array{more: string, less: string, down: string, up: string}
	 */
	public static function none(): array {
		return array(
			'more' => '',
			'less' => '',
			'down' => '',
			'up'   => '',
		);
	}

	/**
	 * The longest of a field's words over the cards, by its characters: the amounts are in tabular figures, so the
	 * longest is the widest.
	 *
	 * @param list<array<string, mixed>> $cards The cards.
	 * @param string                     $field The field, such as price.
	 */
	private static function longest( array $cards, string $field ): string {
		$longest = '';
		foreach ( $cards as $card ) {
			$words = Cast::str( $card[ $field ] ?? null );
			if ( mb_strlen( $words ) > mb_strlen( $longest ) ) {
				$longest = $words;
			}
		}
		return $longest;
	}
}
