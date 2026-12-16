<?php
/**
 * What waits on a refused deck: its build, where the build is assembled, and the rest of the order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order;
use WC_Order_Item;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read from the order as the plugin keeps it, never stored again (Cowork's 1.11.0 review, #365, D-3713): whether the
 * refused deck's build is assembled, by its kit line's `_cbuild_snapshot` `assembly`, as the workshop reads it, so the
 * board waits for its deck; and whether the order holds a line outside that build, which goes ahead. A deck ordered
 * outside a build is not assembled, and every other line of the order is its rest, as before.
 *
 * @since 1.12.0
 */
final class RefusedDeckBuild {

	/**
	 * Whether the deck's build is assembled, and whether the order holds more than it.
	 *
	 * @since 1.12.0
	 *
	 * @param WC_Order      $order The order.
	 * @param WC_Order_Item $deck  The refused deck's line.
	 * @return array{assembled: bool, rest: bool}
	 */
	public static function of( WC_Order $order, WC_Order_Item $deck ): array {
		$build     = Cast::str( $deck->get_meta( Options::ORDER_BUILD ) );
		$assembled = false;
		$rest      = false;
		foreach ( $order->get_items() as $item ) {
			$ours = '' !== $build && Cast::str( $item->get_meta( Options::ORDER_BUILD ) ) === $build;
			if ( $ours && Options::ROLE_KIT === $item->get_meta( Options::ORDER_ROLE ) ) {
				$assembled = true === ( Cast::map( $item->get_meta( Options::ORDER_SNAPSHOT ) )['assembly'] ?? null );
			}
			$rest = $rest || ( ! $ours && $item->get_id() !== $deck->get_id() );
		}
		return array(
			'assembled' => $assembled,
			// An assembled build's own lines wait with it; otherwise every line but the deck goes ahead, as before (D-3254).
			'rest'      => $assembled ? $rest : count( $order->get_items() ) > 1,
		);
	}
}
