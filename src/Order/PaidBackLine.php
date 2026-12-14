<?php
/**
 * A deck's order line's mark of a refusal paid back by hand, as the order's pages and the ticket read it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;
use CreativeBranding\SkateboardBuilder\Service\OrderedBuild;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\DeckLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ShopDate;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Your own graphic box, the Build box, the assembly ticket and the shopper's deck line read the mark from the line
 * they already hold (#331, D-3252); `Adapter\WooPaidBackLines` writes it for `Service\GraphicPayBack`.
 *
 * @since 1.11.0
 */
final class PaidBackLine {

	/**
	 * The line's mark, or null where it has none.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $item The order's line.
	 */
	public static function of( mixed $item ): ?PaidBack {
		return $item instanceof WC_Order_Item_Product ? PaidBack::read( $item->get_meta( DeckLineKeys::PAID_BACK, true ) ) : null;
	}

	/**
	 * The day a build's deck was marked paid back, as the shop writes a date; empty where it wasn't.
	 *
	 * @since 1.11.0
	 *
	 * @param WC_Order     $order The order.
	 * @param OrderedBuild $build The build.
	 */
	public static function dayOf( WC_Order $order, OrderedBuild $build ): string {
		foreach ( $order->get_items() as $item ) {
			$paid = self::of( $item );
			if ( null !== $paid && Cast::str( $item->get_meta( Options::ORDER_BUILD ) ) === $build->id ) {
				return ShopDate::of( $paid->at );
			}
		}
		return '';
	}

	/**
	 * The day a line was marked paid back, as the shop writes a date; empty where it wasn't.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $item The order's line.
	 */
	public static function day( mixed $item ): string {
		$paid = self::of( $item );
		return null === $paid ? '' : ShopDate::of( $paid->at );
	}
}
