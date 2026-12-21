<?php
/**
 * A part's plugin meta value, its own or its product's, read through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce's half of `OwnOrParent`'s rule: each part and each product found by `wc_get_product()`, a variation's
 * product by its parent's ID. `WooPartsKeptOut` and `WpLayerImages` each wrote both closures, differing only in the
 * meta they read (the whole read's W3-5, D-3907). The rule stays in `OwnOrParent`, unit tested apart from WooCommerce,
 * and this class keeps only the calls (D-2141). A class of its own, as both callers and `OwnOrParent` are shipped
 * classes and may gain no static member (D-1351).
 *
 * @since 1.13.0
 */
final class PartMetaOwners {

	/**
	 * Each part's value above 0, and whether it is its product's, as `OwnOrParent::of()` answers.
	 *
	 * @since 1.13.0
	 *
	 * @param array<int>               $parts Product or variation IDs.
	 * @param Closure(WC_Product): int $read  A product's value, 0 for none.
	 * @param Closure(list<int>): void $prime Reads the products together, before each is asked.
	 * @return array<int, array{0: int, 1: bool}>
	 */
	public static function of( array $parts, Closure $read, Closure $prime ): array {
		return OwnOrParent::of(
			$parts,
			static function ( int $part ) use ( $read ): ?array {
				$product = wc_get_product( $part );
				return $product instanceof WC_Product ? array( $read( $product ), $product->is_type( 'variation' ) ? $product->get_parent_id() : 0 ) : null;
			},
			$prime,
			static function ( int $owner ) use ( $read ): int {
				$product = wc_get_product( $owner );
				return $product instanceof WC_Product ? $read( $product ) : 0;
			}
		);
	}
}
