<?php
/**
 * The places on a product's screen an address names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The part's panel on a product's screen, and a variation's row by the variation's ID: the addresses the Catalogue
 * check and a refused save send the owner to, which the screen's script opens (`part-kit.ts`, `part-link.ts`). Each
 * was written by the panel, the refusal and the check apart (the 1.9.0 release audit's COH-B-10, D-2345). A class of
 * its own, as the panel and the refusal shipped in 1.8.0 (D-1612).
 *
 * @since 1.9.0
 */
final class PanelPlaces {

	/**
	 * The part's panel's ID, the tab WooCommerce draws it under.
	 *
	 * @since 1.9.0
	 */
	public const string PANEL = 'cbuild_part_specs';

	/**
	 * What a variation's address starts with, before its ID. Not the fields' posted names, which WooCommerce's own
	 * `variable_` form gives a row number (`Inputs::name()`).
	 *
	 * @since 1.9.0
	 */
	public const string VARIATION = 'cbuild_variation_';

	/**
	 * A variation's address, without its #.
	 *
	 * @since 1.9.0
	 *
	 * @param int $variation The variation's ID.
	 */
	public static function variation( int $variation ): string {
		return self::VARIATION . $variation;
	}
}
