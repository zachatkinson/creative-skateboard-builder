<?php
/**
 * The names of the terms and products the Build tab shows, read from WordPress and WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Support\Primed;
use WC_Product;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Build tab's one reader of names: a slot's categories, brands and attribute values, and a slot's, a preset's or a
 * refusal's products, each read together where there are several. `Cards` names the tab's controls and shows a
 * document's values, and held this too until the 1.11.0 audit's NF-2 (D-3641). The rule it reads by is `IdNames`'
 * (D-3647).
 *
 * @since 1.11.0
 */
final class ChosenNames {

	/**
	 * The names of the terms a list of IDs holds, by ID; one that is gone shows its number.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $ids The IDs.
	 * @return array<int, string>
	 */
	public static function terms( mixed $ids ): array {
		return IdNames::of(
			$ids,
			static function ( array $ids ): void {
				Primed::terms( $ids );
			},
			static function ( int $id ): ?string {
				$term = get_term( $id );
				return $term instanceof WP_Term ? $term->name : null;
			}
		);
	}

	/**
	 * The names of the products a list of IDs holds, by ID; one that is gone shows its number.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $ids The IDs.
	 * @return array<int, string>
	 */
	public static function products( mixed $ids ): array {
		return IdNames::of(
			$ids,
			static function ( array $ids ): void {
				Primed::posts( $ids, true, true );
			},
			static function ( int $id ): ?string {
				$product = wc_get_product( $id );
				return $product instanceof WC_Product ? wp_strip_all_tags( $product->get_formatted_name() ) : null;
			}
		);
	}
}
