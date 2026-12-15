<?php
/**
 * The WooCommerce versions whose variations ask a term for each attribute in their names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Before WooCommerce 11.3, reading a variation names it from its attributes and asks each attribute's term by its slug
 * (WooCommerce 11.2.0, includes/data-stores/class-wc-product-variation-data-store-cpt.php:94), so `Adapter\Products`
 * reads a batch's terms first (D-1110), and `PlacementColdQueriesTest` allows the plugin's share one query more there
 * (D-3648). Both read the boundary here (the 1.11.0 audit 2's N2-8, D-3667).
 *
 * @since 1.11.0
 */
final class VariationTitleTerms {

	/**
	 * The first WooCommerce version whose variations no longer ask their terms one at a time.
	 *
	 * @since 1.11.0
	 */
	private const string FIXED_IN = '11.3';

	/**
	 * Whether a WooCommerce version's variations ask a term for each attribute in their names.
	 *
	 * @since 1.11.0
	 *
	 * @param string $version WooCommerce's version.
	 */
	public static function asked( string $version ): bool {
		return version_compare( $version, self::FIXED_IN, '<' );
	}
}
