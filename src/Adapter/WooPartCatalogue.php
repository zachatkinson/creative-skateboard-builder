<?php
/**
 * The shop's parts, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\PartCatalogue;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\PartTerms;
use CreativeBranding\SkateboardBuilder\Support\RuntimeCopies;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parts through WooCommerce's CRUD: every product type but the variable one, and variations (ProductPages).
 *
 * @since 0.3.0
 */
final class WooPartCatalogue implements PartCatalogue {

	/**
	 * One page of every part, by ID.
	 *
	 * @since 0.3.0
	 *
	 * @param int $page The page, from 1.
	 * @param int $size How many a page holds.
	 * @return list<int>
	 */
	public function page( int $page, int $size ): array {
		return ProductPages::ids( $page, $size, false );
	}

	/**
	 * The parts a product stands for.
	 *
	 * @since 0.3.0
	 *
	 * @param int $id A product's or a variation's ID.
	 * @return list<int>
	 */
	public function partsOf( int $id ): array {
		// Read as the shop is now, past this request's copies: the queue runs its jobs one after another in one request,
		// and one before may have read the part before another request changed it (#449, D-4277).
		RuntimeCopies::drop( $id );
		$product = wc_get_product( $id );
		if ( ! $product instanceof \WC_Product ) {
			return array();
		}
		$parts = $product->is_type( 'variable' ) ? array_values( Cast::ints( $product->get_children() ) ) : array( $id );
		// The variations it stands for, and the product a variation takes its specs from, too.
		RuntimeCopies::drop( ...array_diff( array( $product->get_parent_id(), ...$parts ), array( 0, $id ) ) );
		return $parts;
	}

	/**
	 * Whether posts of this type are products or variations: `PartTerms::isPart()`, the one home of the part's types, which
	 * the cards' hooks read too (the 1.13.0 whole read's W5-2).
	 *
	 * @since 0.3.0
	 *
	 * @param string $postType A post type.
	 */
	public function holds( string $postType ): bool {
		return PartTerms::isPart( $postType );
	}

	/**
	 * Whether a mapping line's attribute is this taxonomy: by the name's slug alone, as the attribute source reads
	 * one (D-089). A product's own attribute has no taxonomy, and no term to change.
	 *
	 * @since 0.3.0
	 *
	 * @param string $attribute The name a mapping line holds.
	 * @param string $taxonomy  A taxonomy.
	 */
	public function reads( string $attribute, string $taxonomy ): bool {
		return sanitize_title( $attribute ) === $taxonomy;
	}
}
