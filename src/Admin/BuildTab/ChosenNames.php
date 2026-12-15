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
 * document's values, and held this too until the 1.11.0 audit's NF-2 (D-3641).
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
		return self::named(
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
		return self::named(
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

	/**
	 * The names a list of IDs holds, by ID: the IDs that are whole and above 0, read together where there are several,
	 * so a slot's long list asks no query an ID (the M9 audit's minor 11), and one that is gone shown by its number (the
	 * 1.11.0 release audit's D-7, D-3566).
	 *
	 * @param mixed                        $ids   The IDs.
	 * @param callable(list<int>): void    $prime Reads them together.
	 * @param callable(int): (string|null) $name  One's name, or null where it is gone.
	 * @return array<int, string>
	 */
	private static function named( mixed $ids, callable $prime, callable $name ): array {
		$names = array();
		$ids   = is_array( $ids ) ? array_values( array_filter( $ids, static fn( mixed $id ): bool => is_int( $id ) && $id > 0 ) ) : array();
		if ( count( $ids ) > 1 ) {
			$prime( $ids );
		}
		foreach ( $ids as $id ) {
			$names[ $id ] = $name( $id ) ?? '#' . $id;
		}
		return $names;
	}
}
