<?php
/**
 * The build whose kit is an order's line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Service\OrderedBuild;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The build whose kit is an order's line, read through `OrderLines` from the kit item's snapshot (D-133), as the
 * customer's order shows it under that line (the second pass's ADMIN-1, D-1583).
 *
 * @since 1.7.0 From 0.8.0 to 1.6.0, in `Order\EmailHooks`.
 */
final class KitLineBuild {

	/**
	 * The build whose kit is this line; null for any other line, or a build whose snapshot does not read, since its
	 * picture cannot be drawn and the Build box already says what is wrong.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $item  The order item.
	 * @param mixed $order The order, or null for the line's own.
	 */
	public static function of( mixed $item, mixed $order ): ?OrderedBuild {
		if ( ! $item instanceof WC_Order_Item_Product || Options::ROLE_KIT !== $item->get_meta( Options::ORDER_ROLE ) ) {
			return null;
		}
		$order = $order instanceof WC_Order ? $order : $item->get_order();
		if ( ! $order instanceof WC_Order ) {
			return null;
		}
		foreach ( OrderLines::read( $order )->builds as $build ) {
			if ( $build->item === $item->get_id() ) {
				return $build->read && $build->kit > 0 ? $build : null;
			}
		}
		return null;
	}
}
