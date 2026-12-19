<?php
/**
 * The adapters the graphics' review asks WooCommerce's orders through, each by its own port.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WooGraphicReviews;
use CreativeBranding\SkateboardBuilder\Adapter\WooLineRefunds;
use CreativeBranding\SkateboardBuilder\Adapter\WooOrderNotes;
use CreativeBranding\SkateboardBuilder\Adapter\WooOrderStanding;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\LineRefunds;
use CreativeBranding\SkateboardBuilder\Port\OrderNotes;
use CreativeBranding\SkateboardBuilder\Port\OrderStanding;
use CreativeBranding\SkateboardBuilder\Port\PaidBackLines;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Order;
use WC_Product_Simple;

/**
 * The release audit's COH-P P-12 (D-3021): `Port\GraphicReviews` held the lines' reviews, a line's refund, the order's
 * notes and whether it is paid or ended, and `WooGraphicReviews` answered all four. Each is a port and an adapter of
 * its own. the `GraphicReview*Test` classes hold what the review does with them; this asks each adapter alone.
 */
final class ReviewAdaptersTest extends IntegrationTestCase {

	/**
	 * An order with one line of a product at a price.
	 *
	 * @param string $price The product's price.
	 * @return array{WC_Order, int}
	 */
	private static function ordered( string $price ): array {
		$product = new WC_Product_Simple();
		$product->set_name( 'A deck' );
		$product->set_regular_price( $price );
		$product->save();
		$order = wc_create_order();
		self::assertInstanceOf( WC_Order::class, $order );
		$item = (int) $order->add_product( $product, 1 );
		$order->calculate_totals();
		$order->save();
		return array( $order, $item );
	}

	/**
	 * A class's own public methods, sorted.
	 *
	 * @param class-string $named The class.
	 * @return list<string>
	 */
	private static function methods( string $named ): array {
		$methods = array_map( static fn( \ReflectionMethod $method ): string => $method->getName(), ( new \ReflectionClass( $named ) )->getMethods( \ReflectionMethod::IS_PUBLIC ) );
		sort( $methods );
		return $methods;
	}

	public function test_each_port_is_answered_by_an_adapter_that_does_its_job_alone(): void {
		self::assertInstanceOf( WooGraphicReviews::class, $this->service( GraphicReviews::class ) );
		self::assertInstanceOf( WooLineRefunds::class, $this->service( LineRefunds::class ) );
		self::assertInstanceOf( WooOrderNotes::class, $this->service( OrderNotes::class ) );
		self::assertInstanceOf( WooOrderStanding::class, $this->service( OrderStanding::class ) );
		self::assertSame( array( 'decide', 'lines', 'printed' ), self::methods( WooGraphicReviews::class ) );
		self::assertSame( array( 'byHand', 'refund' ), self::methods( WooLineRefunds::class ) );
		self::assertSame( array( 'note' ), self::methods( WooOrderNotes::class ) );
		self::assertSame( array( 'ended', 'paid' ), self::methods( WooOrderStanding::class ) );
	}

	public function test_an_orders_standing_is_woocommerces(): void {
		$standing     = $this->service( OrderStanding::class );
		[ $order ]    = self::ordered( '10' );
		$id           = $order->get_id();
		self::assertFalse( $standing->paid( $id ), 'pending' );
		self::assertFalse( $standing->ended( $id ) );
		$order->set_status( 'processing' );
		$order->save();
		self::assertTrue( $standing->paid( $id ), 'processing' );
		self::assertFalse( $standing->ended( $id ) );
		foreach ( array( 'cancelled', 'failed', 'refunded' ) as $status ) {
			$order->set_status( $status );
			$order->save();
			self::assertTrue( $standing->ended( $id ), $status );
			self::assertFalse( $standing->paid( $id ), $status );
		}
		self::assertFalse( $standing->paid( $id + 1000 ), 'no such order' );
		self::assertFalse( $standing->ended( $id + 1000 ) );
	}

	public function test_a_note_is_added_for_staff_or_for_the_shopper_too(): void {
		$notes     = $this->service( OrderNotes::class );
		[ $order ] = self::ordered( '10' );
		$notes->note( $order->get_id(), 'For staff alone.', false );
		$notes->note( $order->get_id(), 'For the shopper too.', true );
		$notes->note( $order->get_id() + 1000, 'For no order.', false );
		$said = array();
		foreach ( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) as $note ) {
			$said[ $note->content ] = $note->customer_note;
		}
		self::assertFalse( $said['For staff alone.'] ?? null );
		self::assertTrue( $said['For the shopper too.'] ?? null );
		self::assertArrayNotHasKey( 'For no order.', $said );
	}

	public function test_a_line_is_refunded_once_by_hand_where_no_gateway_sends_it(): void {
		$refunds          = $this->service( LineRefunds::class );
		[ $order, $item ] = self::ordered( '10' );
		$id               = $order->get_id();
		self::assertTrue( $refunds->byHand( $id, $item ), 'something is left, and the order has no gateway' );
		self::assertNull( $refunds->refund( $id, $item, 'Not printable.', 'Pay it back by hand.' ) );
		$again = wc_get_order( $id );
		self::assertInstanceOf( WC_Order::class, $again );
		self::assertSame( 10.0, abs( (float) $again->get_total_refunded_for_item( $item ) ) );
		self::assertContains( 'Pay it back by hand.', array_map( static fn( object $note ): string => $note->content, wc_get_order_notes( array( 'order_id' => $id ) ) ) );
		// Nothing is left: not asked of staff, and done without a second refund.
		self::assertFalse( $refunds->byHand( $id, $item ) );
		self::assertNull( $refunds->refund( $id, $item, 'Not printable.', 'Pay it back by hand.' ) );
		self::assertCount( 1, $again->get_refunds() );
	}

	public function test_a_line_of_another_order_or_of_none_is_not_refunded(): void {
		$refunds           = $this->service( LineRefunds::class );
		[ $order, $item ]  = self::ordered( '10' );
		[ $other, $theirs ] = self::ordered( '10' );
		self::assertSame( '', $refunds->refund( $order->get_id(), $theirs, 'Not printable.', 'By hand.' ) );
		self::assertFalse( $refunds->byHand( $order->get_id(), $theirs ) );
		self::assertSame( '', $refunds->refund( $order->get_id() + 1000, $item, 'Not printable.', 'By hand.' ) );
		self::assertSame( array(), $other->get_refunds() );
		self::assertSame( array(), $order->get_refunds() );
	}

	// D-3290: the mark is kept before its refund is recorded, so WooCommerce's refund email reads it; where the refund
	// isn't recorded, the mark is taken back, and the line is owed again.
	public function test_a_lines_paid_back_mark_is_kept_and_taken_back(): void {
		$lines            = $this->service( PaidBackLines::class );
		[ $order, $item ] = self::ordered( '10' );
		$id               = $order->get_id();
		$lines->keep( $id, $item, new PaidBack( 3, new \DateTimeImmutable( '2026-12-14 10:00:00', new \DateTimeZone( 'UTC' ) ) ) );
		self::assertSame( 3, $lines->paidBack( $id, $item )?->by );
		$lines->forget( $id, $item );
		self::assertNull( $lines->paidBack( $id, $item ) );
		self::assertSame( '', wc_get_order( $id )?->get_item( $item )?->get_meta( '_cbuild_graphic_paid_back', true ), 'gone from the line' );
		$lines->forget( $id, $item + 1000 );
		self::assertNull( $lines->paidBack( $id, $item + 1000 ), 'a line the order hasn\'t: nothing to take back' );
	}
}
