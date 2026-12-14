<?php
/**
 * An order for one deck to print, as the print file's tests and benchmark start from.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use WC_Order;
use WC_Order_Item_Product;
use WC_Product_Simple;

/**
 * A deck's product, an order of one by a shopper's address, and the order's line, which each test fills with its
 * graphic. Written once for `PrintFileTest` and `GraphicPrintBenchmarkTest`, which each wrote it (the 1.11.0 release
 * audit's ALL-K-9).
 */
final class DeckOrder {

	/**
	 * Make the order.
	 *
	 * @param string $email The shopper's address, an example.com one.
	 * @return array{WC_Order, WC_Order_Item_Product, int} The order, its deck's line and the deck's product ID.
	 */
	public static function placed( string $email ): array {
		$deck = new WC_Product_Simple();
		$deck->set_name( 'Deck to print' );
		$deck->set_regular_price( '80' );
		$deck->save();
		$order = wc_create_order();
		$item  = (int) $order->add_product( $deck, 1 );
		$order->set_billing_email( $email );
		$order->save();
		$line = $order->get_item( $item );
		\PHPUnit\Framework\Assert::assertInstanceOf( WC_Order_Item_Product::class, $line );
		return array( $order, $line, $deck->get_id() );
	}
}
