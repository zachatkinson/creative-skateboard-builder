<?php
/**
 * WooCommerce's product search, as a field of the plugin's names it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A field that searches the shop's products and variations with WooCommerce's own search (selectWoo and its AJAX
 * action), as the Build tab's slots and presets and the wheel pack's card draw it: the class and the action, which
 * each wrote (the 1.13.0 release audit's ADM-14, D-3899). WooCommerce owns the names.
 *
 * @since 1.13.0
 */
final class ProductSearch {

	/**
	 * The class WooCommerce's script draws a product search on.
	 *
	 * @since 1.13.0
	 */
	public const string CLASS_NAME = 'wc-product-search';

	/**
	 * WooCommerce's AJAX action that searches products and their variations.
	 *
	 * @since 1.13.0
	 */
	public const string ACTION = 'woocommerce_json_search_products_and_variations';

	/**
	 * A Build tab field's attributes for the search.
	 *
	 * @since 1.13.0
	 *
	 * @param string $placeholder What the empty search says.
	 * @param bool   $clear       Whether its choice can be cleared, for a field of one product.
	 * @param bool   $multiple    Whether it holds several products.
	 * @return array{class: string, multiple?: true, data: array<string, string>}
	 */
	public static function attributes( string $placeholder, bool $clear = false, bool $multiple = false ): array {
		$data = array( 'action' => self::ACTION ) + ( $clear ? array( 'allow_clear' => 'true' ) : array() ) + array( 'placeholder' => $placeholder );
		return array( 'class' => self::CLASS_NAME ) + ( $multiple ? array( 'multiple' => true ) : array() ) + array( 'data' => $data );
	}
}
