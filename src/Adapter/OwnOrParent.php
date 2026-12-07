<?php
/**
 * A part's own value, or its product's where a variation has none.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rule a variation's layer image and its "Not offered in the builder" share (D-308, D-351): its own where it has
 * one, its product's where it has none, each part read once and the products read together after. What each value is
 * WooCommerce's product says, through the closures, so the rule is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `WpLayerImages::attachments()` and `WooPartsKeptOut::keptOut()`, each its own copy.
 */
final class OwnOrParent {

	/**
	 * Each part's value above 0, and whether it is its product's: first the parts' own, in their order, then those a
	 * product gave, in theirs. A part WooCommerce does not have, and one no value is found for, is left out.
	 *
	 * @since 1.9.0
	 *
	 * @param array<int>                           $parts     The parts.
	 * @param Closure(int): ?array{0: int, 1: int} $own       A part's own value (0 for none) and its product (0 where it
	 *                                                       is no variation), or null where WooCommerce has no part.
	 * @param Closure(list<int>): void             $prime     Reads the products together, before each is asked.
	 * @param Closure(int): int                    $inherited A product's value, 0 for none.
	 * @return array<int, array{0: int, 1: bool}>
	 */
	public static function of( array $parts, Closure $own, Closure $prime, Closure $inherited ): array {
		$values  = array();
		$parents = array();
		foreach ( $parts as $part ) {
			$read = $own( $part );
			if ( null === $read ) {
				continue;
			}
			if ( $read[0] > 0 ) {
				$values[ $part ] = array( $read[0], false );
			} elseif ( $read[1] > 0 ) {
				$parents[ $part ] = $read[1];
			}
		}
		$prime( array_values( $parents ) );
		foreach ( $parents as $part => $product ) {
			$value = $inherited( $product );
			if ( $value > 0 ) {
				$values[ $part ] = array( $value, true );
			}
		}
		return $values;
	}
}
