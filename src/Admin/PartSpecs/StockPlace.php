<?php
/**
 * The part's stock on a product's screen, as an address names it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The anchor the Catalogue check sends a preset's sold-out part to, which the screen's script opens at WooCommerce's
 * Inventory tab (`part-link.ts`). It names no element: the script reads it from the address alone. A class of its own,
 * beside `PanelPlaces`, since a release adds no constant to a class the previous release shipped (D-1351; the 1.11.0
 * audit's ALL-A-4, D-3501).
 *
 * @since 1.11.0
 */
final class StockPlace {

	/**
	 * The anchor, without its #.
	 *
	 * @since 1.11.0
	 */
	public const string ANCHOR = 'cbuild_stock';
}
