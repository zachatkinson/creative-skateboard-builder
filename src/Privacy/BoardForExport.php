<?php
/**
 * Who each board ordered by an address was for, a page at a time.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use CreativeBranding\SkateboardBuilder\Port\BilledOrders;
use CreativeBranding\SkateboardBuilder\Service\BilledGraphics;
use CreativeBranding\SkateboardBuilder\Support\BoardForKeys;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `_cbuild_line_for` says something about the shopper once an order holds it: a first board, or a gift for someone else
 * (#380, D-3891). WordPress's export lists it on each kit line of the orders billed to the address, found as
 * WooCommerce's own exporter finds a person's orders (`Port\BilledOrders`, D-2834), so a guest's are found too (D-3958).
 * It is kept with the order and goes with it, as the order's other lines do: no eraser of its own.
 *
 * @since 1.13.0
 */
final class BoardForExport {

	/**
	 * How many orders a page of the export reads, as WooCommerce's own exporter does: the graphics' export's page, so
	 * the two read the same orders a page (the 1.14.0 whole read's ADM-503).
	 *
	 * @since 1.13.0
	 */
	public const int PAGE = BilledGraphics::PAGE;

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param BilledOrders $orders The orders billed to an address.
	 */
	public function __construct( private BilledOrders $orders ) {}

	/**
	 * A page of the export: an item for each kit line with an answer, and whether it is the last page. Every page is
	 * read in turn until the last, so the export never stops short of the address's orders.
	 *
	 * @since 1.13.0
	 *
	 * @param string $email The address.
	 * @param int    $page  The page, from 1.
	 * @return array{data: list<array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}>, done: bool}
	 */
	public function page( string $email, int $page ): array {
		$orders = $this->orders->billedTo( $email, $page, self::PAGE );
		$data   = array();
		foreach ( $orders as $id ) {
			$order = wc_get_order( $id );
			if ( ! $order instanceof WC_Order ) {
				continue;
			}
			foreach ( $order->get_items() as $item ) {
				$found = $item instanceof WC_Order_Item_Product ? BoardForExportItem::of( $id, $order->get_order_number(), $item->get_id(), $item->get_name(), $item->get_meta( BoardForKeys::ORDER, true ) ) : null;
				if ( null !== $found ) {
					$data[] = $found;
				}
			}
		}
		return array(
			'data' => $data,
			'done' => count( $orders ) < self::PAGE,
		);
	}
}
