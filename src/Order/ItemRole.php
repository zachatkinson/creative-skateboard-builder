<?php
/**
 * Whether an order item is a build's kit or one of its parts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What an order item is to a build, as its `_cbuild_role` says (spec: Data model, Order items): the kit's item, a
 * part's, or neither. Every reader of the order asks it here, where ten read the meta for themselves (the 1.8.0 release
 * audit's COH-9, D-2052).
 *
 * @since 1.8.0
 */
final class ItemRole {

	/**
	 * The item's role: `Options::ROLE_KIT`, `Options::ROLE_PART`, or '' for any other item or anything else.
	 *
	 * @since 1.8.0
	 *
	 * @param mixed $item The order item, as a hook hands it.
	 */
	public static function of( mixed $item ): string {
		$role = $item instanceof WC_Order_Item_Product ? $item->get_meta( Options::ORDER_ROLE ) : null;
		return Options::ROLE_KIT === $role || Options::ROLE_PART === $role ? $role : '';
	}

	/**
	 * Whether it is a build's kit item.
	 *
	 * @since 1.8.0
	 *
	 * @param mixed $item The order item, as a hook hands it.
	 * @phpstan-assert-if-true =WC_Order_Item_Product $item
	 */
	public static function kit( mixed $item ): bool {
		return Options::ROLE_KIT === self::of( $item );
	}

	/**
	 * Whether it is one of a build's part items.
	 *
	 * @since 1.8.0
	 *
	 * @param mixed $item The order item, as a hook hands it.
	 * @phpstan-assert-if-true =WC_Order_Item_Product $item
	 */
	public static function part( mixed $item ): bool {
		return Options::ROLE_PART === self::of( $item );
	}
}
