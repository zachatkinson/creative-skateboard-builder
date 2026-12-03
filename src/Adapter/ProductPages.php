<?php
/**
 * The shop's products a page at a time, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one query the parts' catalogue and the specs sheet page the shop with, and the product types a batch loads
 * (the 1.6.0 audit's S4-10). They differ on one thing, as D-076 decided: a variable product is not a part, so the
 * catalogue leaves it out, but it names the chart its variations take their sizes from and holds values they inherit,
 * so the specs sheet has a row for it (D-1820).
 *
 * @since 1.7.0
 */
final class ProductPages {

	/**
	 * One page of every product and variation in the shop, whatever its status, by ID.
	 *
	 * @since 1.7.0
	 *
	 * @param int  $page     The page, from 1.
	 * @param int  $size     How many a page holds.
	 * @param bool $variable Whether variable products are on it, or only their variations.
	 * @return list<int>
	 */
	public static function ids( int $page, int $size, bool $variable ): array {
		$found = wc_get_products(
			array(
				'type'    => self::types( $variable ),
				'status'  => array_keys( get_post_stati() ),
				'limit'   => $size,
				'page'    => $page,
				'orderby' => 'ID',
				'order'   => 'ASC',
				'return'  => 'ids',
			)
		);
		return array_values( Cast::ints( $found ) );
	}

	/**
	 * Every product type WooCommerce knows, and variations.
	 *
	 * @since 1.7.0
	 *
	 * @param bool $variable Whether the variable type is among them.
	 * @return list<string>
	 */
	public static function types( bool $variable ): array {
		$types = array_keys( wc_get_product_types() );
		if ( ! $variable ) {
			$types = array_diff( $types, array( 'variable' ) );
		}
		return array_merge( array_values( $types ), array( 'variation' ) );
	}
}
