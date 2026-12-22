<?php
/**
 * Whether anything of an order goes ahead beside a refused deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rest of an order goes ahead where it holds a line that is not a refused deck and not part of an assembled build
 * whose deck is refused, as `RefusedDeckBuild` reads one (the M23 walkthrough, W5, D-4040). Two decks refused, one after
 * the other, leave nothing to go ahead, and the second email no longer says the rest does. It takes the lines as plain
 * values, so the rule is mutated with the unit suite (D-2141). A class of its own: `RefusedDeckBuild` shipped in 1.12.0
 * (D-1351).
 *
 * @since 1.13.0
 */
final class RefusedDeckRest {

	/**
	 * Whether a line of the order goes ahead.
	 *
	 * @since 1.13.0
	 *
	 * @param int                                                                             $deck  The refused deck's line ID.
	 * @param list<array{id: int, build: string, kit: bool, assembled: bool, refused?: bool}> $lines Each line of the order,
	 *                                                                                               as `RefusedDeckBuild`
	 *                                                                                               takes them, and whether
	 *                                                                                               its graphic is refused;
	 *                                                                                               none said is not.
	 */
	public static function of( int $deck, array $lines ): bool {
		$held = self::held( $deck, $lines );
		foreach ( $lines as $line ) {
			if ( ! self::refused( $deck, $line ) && ! in_array( $line['build'], $held, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The builds that wait: each assembled, with its deck refused.
	 *
	 * @param int                                                                             $deck  The refused deck's line ID.
	 * @param list<array{id: int, build: string, kit: bool, assembled: bool, refused?: bool}> $lines Each line of the order.
	 * @return array<int, string> Read with `in_array()` alone, so its keys are left as they are.
	 */
	private static function held( int $deck, array $lines ): array {
		$assembled = array();
		$refused   = array();
		foreach ( $lines as $line ) {
			if ( '' === $line['build'] ) {
				continue;
			}
			if ( $line['kit'] && $line['assembled'] ) {
				$assembled[] = $line['build'];
			}
			if ( self::refused( $deck, $line ) ) {
				$refused[] = $line['build'];
			}
		}
		return array_intersect( $assembled, $refused );
	}

	/**
	 * Whether a line is the deck just refused or one refused before.
	 *
	 * @param int                                                                       $deck The refused deck's line ID.
	 * @param array{id: int, build: string, kit: bool, assembled: bool, refused?: bool} $line The line.
	 */
	private static function refused( int $deck, array $line ): bool {
		return $line['id'] === $deck || ( $line['refused'] ?? false );
	}
}
