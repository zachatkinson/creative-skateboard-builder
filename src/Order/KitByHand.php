<?php
/**
 * A kit refused on the order screen's Add products.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Refuses a kit on the order screen's Add products: a kit's line means nothing without its build (D-139; the cohesion
 * review's C-89, D-1225).
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `OrderHooks`.
 */
final class KitByHand {

	/**
	 * A kit is refused on the order screen's Add products: its line means nothing without its build.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $error   WooCommerce's error, empty unless something refused the product already.
	 * @param mixed $product The product being added.
	 * @return mixed The error, with the plugin's reason on it for a kit.
	 */
	public static function byHand( mixed $error, mixed $product = null ): mixed {
		if ( $error instanceof WP_Error && $product instanceof WC_Product && $product->is_type( Options::PRODUCT_TYPE_KIT ) ) {
			/* translators: %s: the kit's name. */
			$error->add( 'cbuild_kit_by_hand', sprintf( __( '%s is put together in the builder, so it cannot be added to an order here. Add its parts instead.', 'creative-skateboard-builder' ), $product->get_name() ) );
		}
		return $error;
	}
}
