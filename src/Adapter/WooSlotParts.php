<?php
/**
 * A slot's parts, from what is known of its products.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Port\PartFact;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns what is known of the products a slot's sources find and name into its parts: each variable product's
 * variations in its place, held to the values asked for, and only what a shopper could be shown and could buy (S4-5).
 *
 * @since 1.7.0
 */
final class WooSlotParts {
	/**
	 * The parts among what is known of the products the sources find and name: each variable product's variations
	 * in its place, those of a found product held to the attribute values asked for, and only what a shopper
	 * could be shown and could buy.
	 *
	 * @since 1.7.0
	 *
	 * @param SlotSources          $sources The slot's sources.
	 * @param list<int>            $found   The products its categories, brands and attributes find.
	 * @param array<int, PartFact> $facts   What is known of them, of the products named and of their variations.
	 * @return list<Part>
	 */
	public static function of( SlotSources $sources, array $found, array $facts ): array {
		$variations = array();
		foreach ( $facts as $fact ) {
			if ( $fact->of > 0 ) {
				$variations[ $fact->of ][] = $fact;
			}
		}
		$chosen = array();
		// What the sources find, and then what they name: a named product is not narrowed.
		foreach ( array( array( $found, WooSourceFinds::slugged( $sources->attributes ) ), array( $sources->products, array() ) ) as [ $ids, $attributes ] ) {
			foreach ( $ids as $id ) {
				foreach ( $variations[ $id ] ?? array() as $variation ) {
					if ( WooSourceFinds::holdsTo( $variation->attributes, $attributes ) ) {
						$chosen[ $variation->id ] = $variation;
					}
				}
				if ( isset( $facts[ $id ] ) ) {
					$chosen[ $id ] = $facts[ $id ];
				}
			}
		}
		$chosen = array_filter( $chosen, static fn( PartFact $fact ): bool => $fact->sellable );
		ksort( $chosen );
		$chosen = array_slice( $chosen, 0, WooKits::MAX_PARTS, true );
		$parts  = array();
		foreach ( $chosen as $id => $fact ) {
			$parts[] = new Part( $id, $fact->brand, Specs::fromIndex( $fact->specs ), $fact->price, $fact->inStock, $fact->stock, $fact->rank );
		}
		return $parts;
	}
}
