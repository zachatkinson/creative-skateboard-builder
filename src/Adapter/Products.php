<?php
/**
 * Products for a batch of parts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeTaxonomy;
use CreativeBranding\SkateboardBuilder\Support\Primed;
use CreativeBranding\SkateboardBuilder\Support\VariationTitleTerms;
use WC_Product;
use WP_Term;
use WP_Term_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the products and variations a batch names, and the parents of its variations, through WooCommerce's CRUD:
 * one query for the batch and one for the parents, so a source reading 100 parts does not ask for each in turn.
 *
 * @since 0.3.0
 */
final class Products {

	/**
	 * The products with these IDs, by ID. An ID that is not a product, or no longer one, is not in the answer.
	 *
	 * @since 0.3.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 * @return array<int, WC_Product>
	 */
	public function load( int ...$ids ): array {
		$ids = array_values( array_unique( array_filter( $ids, static fn( int $id ): bool => $id > 0 ) ) );
		if ( array() === $ids ) {
			return array();
		}
		$named = self::variationNames( $ids );
		if ( null !== $named ) {
			add_filter( 'terms_pre_query', $named, 10, 2 );
		}
		try {
			$found = wc_get_products(
				array(
					'include' => $ids,
					'type'    => ProductPages::types( true ),
					'status'  => array_keys( get_post_stati() ),
					'limit'   => count( $ids ),
					'orderby' => 'none',
				)
			);
		} finally {
			if ( null !== $named ) {
				remove_filter( 'terms_pre_query', $named, 10 );
			}
		}
		$products = array();
		foreach ( is_array( $found ) ? $found : array() as $product ) {
			if ( $product instanceof WC_Product ) {
				$products[ $product->get_id() ] = $product;
			}
		}
		return $products;
	}

	/**
	 * The products these variations belong to, by ID; none for an ID that is no variation.
	 *
	 * @param list<int> $ids The parts' IDs.
	 * @return array<int, int>
	 */
	private static function parents( array $ids ): array {
		Primed::posts( $ids, false, false );
		$parents = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( null !== $post && 'product_variation' === $post->post_type && $post->post_parent > 0 ) {
				$parents[ $post->post_parent ] = $post->post_parent;
			}
		}
		return $parents;
	}

	/**
	 * The attribute terms these products hold, by taxonomy and slug, read in one query.
	 *
	 * @param array<int, int> $parents    The products.
	 * @param list<string>    $taxonomies The attribute taxonomies.
	 * @return array<string, array<string, WP_Term>>
	 */
	private static function known( array $parents, array $taxonomies ): array {
		$terms = wp_get_object_terms( array_values( $parents ), $taxonomies );
		$known = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			if ( $term instanceof WP_Term ) {
				$known[ $term->taxonomy ][ $term->slug ] = $term;
			}
		}
		return $known;
	}

	/**
	 * Before WooCommerce 11.3, reading a variation names it from its attributes, and each attribute's term is asked for
	 * by its slug: a term query for each variation (WooCommerce 11.2.0,
	 * includes/data-stores/class-wc-product-variation-data-store-cpt.php:94, generate_product_title(), through
	 * wc_get_formatted_variation()). So the batch's parents' attribute terms are read in one query first, and those
	 * slug lookups are answered from them while the batch loads (D-1110). Null where nothing needs it: on 11.3 and
	 * later, or for a batch with no variations.
	 *
	 * @param list<int> $ids The batch's IDs.
	 * @return (Closure(mixed, WP_Term_Query): mixed)|null
	 */
	private static function variationNames( array $ids ): ?Closure {
		if ( ! defined( 'WC_VERSION' ) || ! VariationTitleTerms::asked( WC_VERSION ) ) {
			return null;
		}
		$parents = self::parents( $ids );
		// Every attribute taxonomy a product has, by WooCommerce's prefix: a variation names its attributes by them.
		$taxonomies = array_values( array_filter( get_object_taxonomies( 'product' ), static fn( string $name ): bool => AttributeTaxonomy::is( $name ) ) );
		if ( array() === $parents || array() === $taxonomies ) {
			return null;
		}
		$known = self::known( $parents, $taxonomies );
		return static function ( mixed $answer, WP_Term_Query $query ) use ( $known ): mixed {
			$vars     = $query->query_vars;
			$taxonomy = (array) ( $vars['taxonomy'] ?? array() );
			// get_term_by()'s own shape: one taxonomy, one slug (a list of one, once parsed), every field, one term.
			$slug = (array) ( $vars['slug'] ?? array() );
			if ( null !== $answer || 1 !== count( $taxonomy ) || 1 !== count( $slug ) || 'all' !== ( $vars['fields'] ?? '' ) || 1 !== (int) ( $vars['number'] ?? 0 ) ) {
				return $answer;
			}
			$term = $known[ (string) reset( $taxonomy ) ][ (string) reset( $slug ) ] ?? null;
			return null === $term ? null : array( $term );
		};
	}

	/**
	 * The parents of the variations among these products, by the parent's ID.
	 *
	 * @since 0.3.0
	 *
	 * @param array<int, WC_Product> $products From load().
	 * @return array<int, WC_Product>
	 */
	public function parentsOf( array $products ): array {
		$parents = array();
		foreach ( $products as $product ) {
			if ( $product->is_type( 'variation' ) ) {
				$parents[] = $product->get_parent_id();
			}
		}
		return $this->load( ...$parents );
	}
}
