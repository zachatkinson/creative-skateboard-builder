<?php
/**
 * WooCommerce's brands taxonomy.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The name of WooCommerce's brands taxonomy, written once for the adapters that read it and the Build tab that offers
 * its terms (C-68, D-1353).
 *
 * @since 1.7.0
 */
final class BrandTaxonomy {

	/**
	 * The taxonomy's name.
	 *
	 * @since 1.7.0
	 */
	public const string NAME = 'product_brand';
}
