<?php
/**
 * An order and its line from the IDs a hook passes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use WC_Order;
use WC_Order_Item;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An order and one of its lines, found from their IDs, as a graphic's emails and its notes are handed them. The
 * approved and refused emails and `DeckLineName` each found the pair (the 1.13.0 audit's W4-17, D-3917).
 *
 * @since 1.13.0
 */
final class OrderItemOf {

	/**
	 * The order and its line, or null where either ID is not a number or either is gone.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $order The order's ID.
	 * @param mixed $item  The line's ID.
	 * @return array{WC_Order, WC_Order_Item}|null
	 */
	public static function of( mixed $order, mixed $item ): ?array {
		$found = is_numeric( $order ) ? wc_get_order( (int) $order ) : null;
		$line  = $found instanceof WC_Order && is_numeric( $item ) ? $found->get_item( (int) $item ) : null;
		return $found instanceof WC_Order && $line instanceof WC_Order_Item ? array( $found, $line ) : null;
	}
}
