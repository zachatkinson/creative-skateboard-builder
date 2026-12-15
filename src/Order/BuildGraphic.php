<?php
/**
 * The shopper's own graphic a build's deck carries on its order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Service\OrderedBuild;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ReviewMeta;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where an order shows a build, its deck's line may carry the shopper's own graphic (D-2205). The order's own page, the
 * emails, the Build box and the assembly ticket ask here, from the one reading of the order's graphics the Your own
 * graphic box makes (`Port\GraphicReviews`), and draw the graphic in place of the stock deck (#288, D-2815).
 *
 * @since 1.10.0
 */
final class BuildGraphic {

	/**
	 * The graphic the build's deck line carries, its review and its print file's name, or null: no deck, no graphic,
	 * or a container of an earlier release, which reads no graphics (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicReviews|null $reviews The orders' graphics.
	 * @param WC_Order            $order   The order.
	 * @param OrderedBuild        $build   The build.
	 * @return array{line: GraphicLine, review: Review, print: string}|null
	 */
	public static function of( ?GraphicReviews $reviews, WC_Order $order, OrderedBuild $build ): ?array {
		foreach ( null === $reviews ? array() : $reviews->lines( $order->get_id() ) as $id => $found ) {
			$item = $order->get_item( $id );
			// Only a deck's line carries a graphic (D-2205): the build's is the one written with the build's ID.
			if ( false !== $item && Cast::str( $item->get_meta( Options::ORDER_BUILD ) ) === $build->id ) {
				return $found;
			}
		}
		return null;
	}

	/**
	 * The review of the graphic an order's line carries, or null where it carries none it can read: a deck's line alone
	 * does (D-2205), as `Adapter\WooGraphicReviews` reads it.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $item The order's line.
	 */
	public static function review( mixed $item ): ?Review {
		if ( ! $item instanceof WC_Order_Item_Product || null === GraphicLine::read( $item->get_meta( GraphicLineKeys::LINE, true ) ) ) {
			return null;
		}
		return Review::read( ReviewMeta::of( $item ) );
	}

	/**
	 * The builds of an order whose deck is to be printed with a graphic, by their IDs: each whose graphic is waiting or
	 * approved. A refused one's deck is refunded, and nothing of it prints (D-2206).
	 *
	 * @since 1.10.0
	 *
	 * @param WC_Order $order The order.
	 * @return list<string>
	 */
	public static function printing( WC_Order $order ): array {
		$builds = array();
		foreach ( $order->get_items() as $item ) {
			$review = self::review( $item );
			if ( null !== $review && ReviewState::Refused !== $review->state ) {
				$builds[] = Cast::str( $item->get_meta( Options::ORDER_BUILD ) );
			}
		}
		return $builds;
	}
}
