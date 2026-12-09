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
use CreativeBranding\SkateboardBuilder\Support\Cast;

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
		// A product's own row goes under 0, which is no product's ID, so only a variation is ever read from here.
		foreach ( $facts as $fact ) {
			$variations[ $fact->of ][] = $fact;
		}
		$chosen = array();
		// What the sources find, and then what they name: a named product is not narrowed.
		foreach ( array( array( $found, self::slugged( $sources->attributes ) ), array( $sources->products, array() ) ) as [ $ids, $attributes ] ) {
			foreach ( $ids as $id ) {
				$chosen = self::narrowed( $variations[ $id ] ?? array(), $attributes ) + $chosen;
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

	/**
	 * A product's variations whose own values are among those asked for, by ID.
	 *
	 * @param list<PartFact>              $variations The product's variations.
	 * @param array<string, list<string>> $attributes The values asked for, by taxonomy.
	 * @return array<int, PartFact>
	 */
	private static function narrowed( array $variations, array $attributes ): array {
		$kept = array();
		foreach ( $variations as $variation ) {
			if ( self::holdsTo( $variation->attributes, $attributes ) ) {
				$kept[ $variation->id ] = $variation;
			}
		}
		return $kept;
	}

	/**
	 * Whether a slot takes a product: it, or the product it is a variation of, is named; or the slot's categories,
	 * brands and attributes find its owner, and a variation's own values are among those asked for (C-65, D-1341).
	 *
	 * @since 1.7.0
	 *
	 * @param SlotSources                 $sources The slot's sources.
	 * @param int                         $product The product's ID.
	 * @param int                         $owner   It, or the product it is a variation of.
	 * @param array<string, string>       $own     A variation's own values, by taxonomy; none for a product.
	 * @param list<int>                   $found   The products the sources' categories, brands and attributes find.
	 * @param array<string, list<string>> $slugged The attribute values asked for, by taxonomy, from `slugged()`.
	 */
	public static function takes( SlotSources $sources, int $product, int $owner, array $own, array $found, array $slugged ): bool {
		if ( in_array( $product, $sources->products, true ) || in_array( $owner, $sources->products, true ) ) {
			return true;
		}
		return in_array( $owner, $found, true ) && self::holdsTo( $own, $slugged );
	}

	/**
	 * Whether a variation's own values are among those asked for. One that takes any value of an attribute is, and
	 * so is a product that is no variation, which has no values of its own.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, string>       $own        The variation's own values, by taxonomy.
	 * @param array<string, list<string>> $attributes The attribute values asked for, by taxonomy and slug.
	 */
	public static function holdsTo( array $own, array $attributes ): bool {
		foreach ( $attributes as $taxonomy => $slugs ) {
			if ( ! in_array( $own[ $taxonomy ] ?? '', array( '', ...$slugs ), true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * The attribute values asked for, by slug: one read for each attribute, however many variations are held to
	 * them (S12-4). One that asks for no value is left out, and takes any.
	 *
	 * @since 1.7.0
	 *
	 * @param list<array{taxonomy: string, terms: list<int>}> $attributes The attribute values asked for.
	 * @return array<string, list<string>> By taxonomy.
	 */
	public static function slugged( array $attributes ): array {
		$slugged = array();
		foreach ( $attributes as $attribute ) {
			if ( array() !== $attribute['terms'] ) {
				$slugs                             = get_terms(
					array(
						'taxonomy'   => $attribute['taxonomy'],
						'include'    => $attribute['terms'],
						'fields'     => 'id=>slug',
						'hide_empty' => false,
					)
				);
				$slugged[ $attribute['taxonomy'] ] = Cast::strings( $slugs );
			}
		}
		return $slugged;
	}
}
