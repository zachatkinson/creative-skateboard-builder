<?php
/**
 * The IDs of the Part specs panel's controls.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Service\SpecWriter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each control's ID in the product's panel, which the screen's script opens a field an address names by (D-1176).
 *
 * @since 1.7.0
 */
final class Ids {

	/**
	 * The prefix of each control's ID in the product's panel.
	 *
	 * @since 1.7.0
	 */
	public const FIELDS = 'cbuild-spec';

	/**
	 * A control's ID: the prefix, then the spec key with hyphens, or `chart` for the maker's chart.
	 *
	 * @since 1.7.0
	 *
	 * @param string $prefix The prefix of the product's or the variation's controls.
	 * @param string $key    The spec key, or `SpecWriter::TABLE`.
	 */
	public static function field( string $prefix, string $key ): string {
		return $prefix . '-' . ( SpecWriter::TABLE === $key ? 'chart' : str_replace( '_', '-', $key ) );
	}
}
