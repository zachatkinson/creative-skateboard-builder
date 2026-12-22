<?php
/**
 * The shopper's own graphic an order's line carries.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A product's order line carries the graphic in its meta (D-2205): the review's box, the customer's thumbnail, the
 * line's lead days and the order's tokens read it here (the 1.13.0 audit's W4-13, D-3955). `Adapter\WooGraphicReviews`
 * keeps its own read, as the Adapter may not reach Order.
 *
 * @since 1.13.0
 */
final class ItemGraphic {

	/**
	 * The graphic the line carries, or null where it is no product's line or carries none it can read.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $item The order's line.
	 */
	public static function of( mixed $item ): ?GraphicLine {
		return $item instanceof WC_Order_Item_Product ? GraphicLine::read( $item->get_meta( GraphicLineKeys::LINE, true ) ) : null;
	}
}
