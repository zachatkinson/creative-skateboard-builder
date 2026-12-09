<?php
/**
 * Which taxonomies and post types are a part's.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rules Hooks\CardHooks reads WordPress's term and status hooks by, in plain values, so Infection reaches them
 * (the 1.9.0 audit's ALL-H4-1, D-2324). A brand's slug and an attribute's values are in each part's row; a slot reads
 * its categories. No other taxonomy is a part's: a blog category, a tag or a menu moves nothing (PERF-2, D-1772).
 *
 * @since 1.9.0
 */
final class PartTerms {

	/**
	 * The post types a part is.
	 */
	private const array TYPES = array( 'product', 'product_variation' );

	/**
	 * Whether a post of this type is a part.
	 *
	 * @since 1.9.0
	 *
	 * @param string $type The post type.
	 */
	public static function isPart( string $type ): bool {
		return in_array( $type, self::TYPES, true );
	}

	/**
	 * Whether a term of this taxonomy is in each part's row: a brand or an attribute.
	 *
	 * @since 1.9.0
	 *
	 * @param string $taxonomy The taxonomy.
	 */
	public static function inRows( string $taxonomy ): bool {
		return BrandTaxonomy::NAME === $taxonomy || str_starts_with( $taxonomy, 'pa_' );
	}

	/**
	 * Whether a term of this taxonomy edited or deleted moves the parts: one in their rows, or a category a slot reads.
	 *
	 * @since 1.9.0
	 *
	 * @param string $taxonomy The taxonomy.
	 */
	public static function moves( string $taxonomy ): bool {
		return 'product_cat' === $taxonomy || self::inRows( $taxonomy );
	}

	/**
	 * Whether a status move changes a part: the status changed, on a part's type.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed  $now    The status it has.
	 * @param mixed  $before The status it had.
	 * @param string $type   The post's type.
	 */
	public static function statusMoved( mixed $now, mixed $before, string $type ): bool {
		return $now !== $before && self::isPart( $type );
	}
}
