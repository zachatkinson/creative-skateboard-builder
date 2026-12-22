<?php
/**
 * What waits on a refused deck, read from an order's lines.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Domain\Kit\OrderSnapshot;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An order's lines as WooCommerce keeps them, read into the plain values `RefusedDeckBuild` takes, so the refused email
 * and the deck's line on the order's pages say the same of one order (the 1.12.0 walkthrough, D-3732).
 *
 * @since 1.12.0
 */
final class RefusedDeckOrder {

	/**
	 * Whether the refused deck's build is assembled, and whether the order holds more than it.
	 *
	 * @since 1.12.0
	 *
	 * @param WC_Order $order The order.
	 * @param int      $deck  The refused deck's line ID.
	 * @return array{assembled: bool, rest: bool}
	 */
	public static function of( WC_Order $order, int $deck ): array {
		$lines = array();
		foreach ( $order->get_items() as $each ) {
			$lines[] = array(
				'id'        => $each->get_id(),
				'build'     => Cast::str( $each->get_meta( Options::ORDER_BUILD ) ),
				'kit'       => ItemRole::kit( $each ),
				'assembled' => OrderSnapshot::assembled( $each->get_meta( Options::ORDER_SNAPSHOT ) ),
				// A deck refused before goes ahead no more than this one (the M23 walkthrough, W5, D-4040).
				'refused'   => ReviewState::Refused === BuildGraphic::review( $each )?->state,
			);
		}
		return RefusedDeckBuild::of( $deck, $lines );
	}
}
