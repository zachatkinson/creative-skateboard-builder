<?php
/**
 * Who the board is for, on the build's order line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Cart\BoardForCart;
use CreativeBranding\SkateboardBuilder\Front\BoardFor;
use CreativeBranding\SkateboardBuilder\Support\BoardForKeys;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #380 (D-3891): the kit's order line keeps who the board is for, `skate`, `first` or `gift`, under `_cbuild_line_for`,
 * from its cart line, so a checkout plugin can read a gift. A line for people, as the kit's Assembly and Build are: the
 * order screen lists it, worded in the language it is read in, and the shopper's pages and emails leave it out, as they
 * leave out every underscored key (includes/wc-template-functions.php's wc_display_item_meta()). Through WooCommerce's
 * CRUD, so the same with HPOS on, off or syncing. `Cart\BoardForCart` hooks it in, so the answer costs the boot one
 * hookable.
 *
 * @since 1.13.0
 */
final class BoardForOrder {

	/**
	 * An order item is made from a cart line: a kit's line with an answer keeps it.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $item   The order item.
	 * @param mixed $key    The line's cart key.
	 * @param mixed $values The cart item.
	 */
	public static function item( mixed $item, mixed $key = '', mixed $values = null ): void {
		unset( $key );
		$values = Cast::map( $values );
		$answer = BoardForCart::answer( $values[ BoardForKeys::CART ] ?? null );
		if ( $item instanceof WC_Order_Item_Product && isset( $values[ Options::CART_BUILD ] ) && '' !== $answer ) {
			$item->update_meta_data( BoardForKeys::ORDER, $answer );
		}
	}

	/**
	 * The key's words: Who it's for.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $key  The key's words so far.
	 * @param mixed $meta The meta, with its stored key.
	 */
	public static function key( mixed $key, mixed $meta = null ): mixed {
		return self::ours( $meta ) ? __( 'Who it\'s for', 'creative-skateboard-builder' ) : $key;
	}

	/**
	 * The answer's words, for staff.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $value The value's words so far.
	 * @param mixed $meta  The meta, with its stored key.
	 */
	public static function value( mixed $value, mixed $meta = null ): mixed {
		if ( ! self::ours( $meta ) ) {
			return $value;
		}
		return match ( BoardFor::read( $value ) ) {
			BoardFor::Skate => __( 'The shopper, who already skates', 'creative-skateboard-builder' ),
			BoardFor::First => __( 'The shopper\'s first board', 'creative-skateboard-builder' ),
			BoardFor::Gift  => __( 'A gift', 'creative-skateboard-builder' ),
			default         => $value,
		};
	}

	/**
	 * Whether the meta is the answer's.
	 *
	 * @param mixed $meta The meta, with its stored key.
	 */
	private static function ours( mixed $meta ): bool {
		return is_object( $meta ) && isset( $meta->key ) && BoardForKeys::ORDER === $meta->key;
	}
}
