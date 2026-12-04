<?php
/**
 * Parts with the products their variations belong to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each part with its owner: a variation's variable product, read once for them all, or null for a product. What a
 * variation leaves empty is its product's, so the readers that take a part's own value, else its owner's (the spec
 * sources, the cards, the looks and the facts) start from this one place (the 1.6.0 audit's S4-10, D-1828). Where
 * they read meta, the parts' and their owners' are primed together.
 *
 * @since 1.7.0
 */
final class OwnedParts {

	/**
	 * These parts, each with its owner, by ID.
	 *
	 * @since 1.7.0
	 *
	 * @param Products               $products What reads the owners.
	 * @param array<int, WC_Product> $parts    The parts, by ID, as Products::load() gives them.
	 * @param ProductMeta|null       $meta     What primes their meta and their owners', or null to leave it.
	 * @return array<int, array{0: WC_Product, 1: WC_Product|null}>
	 */
	public static function of( Products $products, array $parts, ?ProductMeta $meta = null ): array {
		$owners = $products->parentsOf( $parts );
		$meta?->prime( ...array_keys( $parts + $owners ) );
		$owned = array();
		foreach ( $parts as $id => $part ) {
			$owned[ $id ] = array( $part, $part->is_type( 'variation' ) ? ( $owners[ $part->get_parent_id() ] ?? null ) : null );
		}
		return $owned;
	}
}
