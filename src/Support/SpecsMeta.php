<?php
/**
 * A part's specs, as every writer puts them on it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts what a part keeps of its specs on its meta, as `StoredSpecs::kept()` gives it: its own values and the spec
 * table it names, each deleted where it keeps none. The specs import's adapter and the Part specs panel both write
 * through it (D-1180, D-1114). The product is saved by its caller.
 *
 * @since 1.7.0
 */
final class SpecsMeta {

	/**
	 * Put a part's specs on it, unsaved.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product                                                                             $product The part.
	 * @param array{fields: array<string, string>|null, named: array{table: int, size: string}|null} $kept    What it keeps, as `StoredSpecs::kept()` gives it; null is nothing.
	 */
	public static function put( WC_Product $product, array $kept ): void {
		foreach ( array(
			Options::META_SPECS      => $kept['fields'],
			Options::META_SPEC_TABLE => $kept['named'],
		) as $key => $value ) {
			if ( null === $value ) {
				$product->delete_meta_data( $key );
			} else {
				$product->update_meta_data( $key, $value );
			}
		}
	}
}
