<?php
/**
 * An order line's meta as WooCommerce lists it, read by its stored keys.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The meta WooCommerce lists of an order line, each an object with its stored `key`, and the one way to tell the order
 * screen from the shopper's pages and emails by it. The order screen asks for every key, the plugin's underscored ones
 * too (includes/admin/meta-boxes/views/html-order-item-meta.php:16), where wc_display_item_meta() leaves those out
 * (includes/wc-template-functions.php:4165), so a line that lists the role's key is listed on the order screen (D-181).
 * `OrderLineWords` and `GraphicLineSaid` each wrote that test (the 1.13.0 audit's W4-3, D-3917).
 *
 * @since 1.13.0
 */
final class ListedMeta {

	/**
	 * A listed meta's stored key, or empty where it carries none.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $meta The meta, as WooCommerce listed it.
	 */
	public static function key( mixed $meta ): string {
		return is_object( $meta ) && isset( $meta->key ) ? Cast::str( $meta->key ) : '';
	}

	/**
	 * Each listed meta's stored key, by the meta's ID.
	 *
	 * @since 1.13.0
	 *
	 * @param array<array-key, mixed> $listed The line's meta, by meta ID.
	 * @return array<array-key, string>
	 */
	public static function keys( array $listed ): array {
		return array_map( self::key( ... ), $listed );
	}

	/**
	 * Whether the keys are the order screen's: they hold the role's, which only the order screen lists.
	 *
	 * @since 1.13.0
	 *
	 * @param array<array-key, string> $keys The listed meta's stored keys.
	 */
	public static function onScreen( array $keys ): bool {
		return in_array( Options::ORDER_ROLE, $keys, true );
	}
}
