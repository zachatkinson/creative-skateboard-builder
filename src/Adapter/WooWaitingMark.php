<?php
/**
 * Writes an order's flag for a graphic waiting for staff.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ToApprove;
use CreativeBranding\SkateboardBuilder\Support\ReviewMeta;
use CreativeBranding\SkateboardBuilder\Support\ToApproveKeys;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4070): the one writer of `_cbuild_graphic_to_approve`, through the order's CRUD, so with HPOS on or off. The
 * order's lines say whether it waits (`ToApprove::waits()`); the meta is saved alone, and only where it changes, so a
 * review saves nothing else of the order and a mark run again writes nothing.
 *
 * @since 1.14.0
 */
final class WooWaitingMark {

	/**
	 * Write the flag from the order's lines, and say whether the order waits.
	 *
	 * @since 1.14.0
	 *
	 * @param WC_Order $order The order.
	 */
	public static function write( WC_Order $order ): bool {
		$reviews = array();
		foreach ( $order->get_items() as $item ) {
			$reviews[] = ReviewMeta::of( $item );
		}
		$waits = ToApprove::waits( ...$reviews );
		$was   = '' !== $order->get_meta( ToApproveKeys::META );
		if ( $waits !== $was ) {
			if ( $waits ) {
				$order->update_meta_data( ToApproveKeys::META, ToApproveKeys::YES );
			} else {
				$order->delete_meta_data( ToApproveKeys::META );
			}
			$order->save_meta_data();
		}
		return $waits;
	}
}
