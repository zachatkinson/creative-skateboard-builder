<?php
/**
 * The days a deck's own graphic adds, kept on its order line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Support\DeckLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cowork's 1.10.0 review, F1 (#344): 1.10.0 gave the days to the delivery filters, which date a build before it is
 * ordered (D-2904), and kept nothing on the order that said them, so a plugin dating the order after checkout, as
 * Creative Checkout's order-received page does, gave a date three weeks early. The deck's line keeps them as the
 * checkout promised them (D-3250).
 *
 * @since 1.11.0
 */
final class GraphicLineLead {

	/**
	 * An order line that keeps a graphic keeps the days it adds: the shop's, as they are when the order is placed. A
	 * line that keeps none is left as it is.
	 *
	 * @since 1.11.0
	 *
	 * @param WC_Order_Item_Product $item The order's line, as the checkout makes it.
	 * @param int                   $days The days the shop's one-off decks add now.
	 */
	public static function keep( WC_Order_Item_Product $item, int $days ): void {
		if ( null !== GraphicLine::read( $item->get_meta( GraphicLineKeys::LINE, true ) ) ) {
			$item->add_meta_data( DeckLineKeys::LEAD_DAYS, (string) $days, true );
		}
	}
}
