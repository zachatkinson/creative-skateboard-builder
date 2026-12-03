<?php
/**
 * The products a slot's sources find.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds the products a slot's categories, brands and attribute values take, in one read of the term relationships
 * for each taxonomy (D-101, D-116, S4-5). Holding a variation to the values asked for is `WooSlotParts`' (C-66).
 *
 * @since 1.7.0
 */
final class WooSourceFinds {
	/**
	 * WooCommerce's brand taxonomy.
	 *
	 * @since 1.7.0
	 */
	public const string BRAND = 'product_brand';

	/**
	 * The products in the sources' categories, of their brands and with their attribute values, whatever their
	 * status: whether one may be sold is said of each product itself. A category holds what its sub-categories
	 * hold. One read of the term relationships for each taxonomy, which loads no product and no post (D-116).
	 *
	 * @since 1.7.0
	 *
	 * @param SlotSources $sources A slot's sources.
	 * @return list<int>
	 */
	public static function found( SlotSources $sources ): array {
		$found = null;
		foreach ( self::narrowing( $sources ) as $one ) {
			if ( ! taxonomy_exists( $one['taxonomy'] ) ) {
				return array();
			}
			$terms = $one['terms'];
			if ( is_taxonomy_hierarchical( $one['taxonomy'] ) ) {
				foreach ( $one['terms'] as $term ) {
					$terms = array_merge( $terms, Cast::ints( get_term_children( $term, $one['taxonomy'] ) ) );
				}
			}
			$in    = Cast::ints( get_objects_in_term( array_values( array_unique( $terms ) ), $one['taxonomy'] ) );
			$found = null === $found ? $in : array_intersect( $found, $in );
		}
		$found = array_values( array_unique( $found ?? array() ) );
		sort( $found );
		return array_slice( $found, 0, WooKits::MAX_PARTS );
	}

	/**
	 * What narrows a slot's products: its categories, its brands and each of its attributes, for those it gives.
	 *
	 * @since 1.7.0
	 *
	 * @param SlotSources $sources A slot's sources.
	 * @return list<array{taxonomy: string, terms: list<int>}>
	 */
	public static function narrowing( SlotSources $sources ): array {
		$narrow = array();
		foreach ( array(
			'product_cat' => $sources->categories,
			self::BRAND   => $sources->brands,
		) as $taxonomy => $terms ) {
			if ( array() !== $terms ) {
				$narrow[] = compact( 'taxonomy', 'terms' );
			}
		}
		foreach ( $sources->attributes as $attribute ) {
			if ( array() !== $attribute['terms'] ) {
				$narrow[] = $attribute;
			}
		}
		return $narrow;
	}
}
