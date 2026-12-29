<?php
/**
 * What is left of who the board is for on the build's order line, for the previous release's code.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #380 (D-3891) kept who the board is for on the kit's order line, `_cbuild_line_for`, and worded it for staff on the
 * order screen. From 1.14.0 the question is gone (#420, D-4124): no line is given an answer, and the key an old order
 * holds is one the order screen hides (`Options::orderItemKeys()`). 1.13.0's `Cart\BoardForHooks` hooks these three in
 * the request that replaces the files (D-208), and each does nothing; the class goes in 1.15.0 if 1.14.0's code no
 * longer reaches it.
 *
 * @since 1.13.0
 */
final class BoardForOrder {

	/**
	 * An order item is made from a cart line: nothing is kept from 1.14.0.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $item   The order item.
	 * @param mixed $key    The line's cart key.
	 * @param mixed $values The cart item.
	 */
	public static function item( mixed $item, mixed $key = '', mixed $values = null ): void {
		unset( $item, $key, $values );
	}

	/**
	 * The key's words, as they were.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $key  The key's words so far.
	 * @param mixed $meta The meta. Read by nothing.
	 */
	public static function key( mixed $key, mixed $meta = null ): mixed {
		unset( $meta );
		return $key;
	}

	/**
	 * The value's words, as they were.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $value The value's words so far.
	 * @param mixed $meta  The meta. Read by nothing.
	 */
	public static function value( mixed $value, mixed $meta = null ): mixed {
		unset( $meta );
		return $value;
	}
}
