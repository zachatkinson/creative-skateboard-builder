<?php
/**
 * An order for one deck to print, as the print file's tests and benchmark start from.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Port\ApprovalMarks;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product_Simple;

/**
 * A deck's product, an order of one by a shopper's address, and the order's line, which each test fills with its
 * graphic. Written once for `PrintFileTest` and `GraphicPrintBenchmarkTest`, which each wrote it (the 1.11.0 release
 * audit's ALL-K-9); and the graphic a deck's line carries, which five tests wrote out.
 */
final class DeckOrder {

	/**
	 * Make the order.
	 *
	 * @param string $email The shopper's address, an example.com one.
	 * @return array{WC_Order, WC_Order_Item_Product, int} The order, its deck's line and the deck's product ID.
	 */
	public static function placed( string $email ): array {
		// The same deck: a product saved with no status of its own is published (class-wc-product-data-store-cpt.php:231).
		$deck  = self::deck();
		$order = wc_create_order();
		$item  = (int) $order->add_product( $deck, 1 );
		$order->set_billing_email( $email );
		$order->save();
		$line = $order->get_item( $item );
		\PHPUnit\Framework\Assert::assertInstanceOf( WC_Order_Item_Product::class, $line );
		return array( $order, $line, $deck->get_id() );
	}

	/**
	 * A published deck to print, at 80: `placed()`'s too (TINT-27).
	 */
	public static function deck(): WC_Product_Simple {
		$deck = new WC_Product_Simple();
		$deck->set_name( 'Deck to print' );
		$deck->set_status( 'publish' );
		$deck->set_regular_price( '80' );
		$deck->save();
		return $deck;
	}

	/**
	 * Puts a graphic on a deck's order line, as checkout keeps it: placed at the deck's centre and unturned, at 300
	 * pixels an inch, on a deck of 8.5 by 32 inches, and its review waiting unless told not to write one. Saved.
	 *
	 * @param WC_Order_Item_Product $item   The deck's line.
	 * @param string                $token  The graphic's token.
	 * @param int                   $deck   The deck's product ID.
	 * @param array<string, mixed>  $more   Further fields of the line's graphic, as its bolt holes, or one of these
	 *                                      given otherwise, as its placement `at`.
	 * @param bool                  $review Whether the line's review is written, waiting.
	 */
	public static function carries( WC_Order_Item_Product $item, string $token, int $deck, array $more = array(), bool $review = true ): void {
		$item->update_meta_data(
			GraphicLineKeys::LINE,
			$more + array(
				'token'  => $token,
				'kit'    => 1,
				'deck'   => $deck,
				'at'     => '0,0,203200,0',
				'dpi'    => 300,
				'width'  => 215900,
				'length' => 812800,
			)
		);
		if ( $review ) {
			$item->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->toArray() );
		}
		$item->save();
	}

	/**
	 * A paid order billed to the address, its deck line carrying a graphic whose review waits, marked as the checkout
	 * marks it (the 1.14.0 audit's Overview tests and benchmark).
	 *
	 * @param WC_Product_Simple $deck  The deck.
	 * @param string            $email The billing address.
	 * @param string            $token The graphic's token.
	 * @param ApprovalMarks     $marks What marks the order as waiting.
	 */
	public static function waiting( WC_Product_Simple $deck, string $email, string $token, ApprovalMarks $marks ): WC_Order {
		$order = wc_create_order();
		$item  = (int) $order->add_product( $deck, 1 );
		$order->set_billing_email( $email );
		$order->set_status( 'processing' );
		$order->save();
		$line = $order->get_item( $item );
		if ( ! $line instanceof WC_Order_Item_Product ) {
			throw new \RuntimeException( 'The deck\'s line was not added.' );
		}
		self::carries( $line, $token, $deck->get_id() );
		$marks->mark( $order->get_id() );
		return $order;
	}
}
