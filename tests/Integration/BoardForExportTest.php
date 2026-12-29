<?php
/**
 * Who a board was for, in the plugin's personal data export.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\BoardForHooks;
use CreativeBranding\SkateboardBuilder\Privacy\BoardForExport;
use CreativeBranding\SkateboardBuilder\Privacy\BoardForExporter;
use CreativeBranding\SkateboardBuilder\Support\BoardForKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\ChequeCheckout;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitOrderLine;

/**
 * D-3958: `_cbuild_line_for` (#380, D-3891) is personal data once an order holds it, so Tools > Export Personal Data
 * lists it on each kit line of the orders billed to the address, as WooCommerce finds that person's orders. It goes
 * with the order: once the order is gone, so is the item. From 1.14.0 no order is given the answer (#420, D-4124), and
 * the export lists those placed on 1.13.0, which these place as 1.13.0's checkout kept it. The suite's HPOS variants
 * run these with orders in posts, in their own tables, and in both.
 */
final class BoardForExportTest extends CartTestCase {

	use ChequeCheckout;
	use KitOrderLine;

	private const string EMAIL = 'shopper+1@example.com';

	public function set_up(): void {
		parent::set_up();
		$this->takeCheques();
		$this->service( BoardForHooks::class )->register();
	}

	public function tear_down(): void {
		$this->stopCheques();
		parent::tear_down();
	}

	public function test_the_export_lists_the_answer_on_the_kits_line_of_the_orders_billed_to_the_address(): void {
		$order = $this->placedOn1130( 'gift' );
		$kit   = self::orderKitLine( $order );

		$export = $this->export( self::EMAIL, 1 );

		self::assertTrue( $export['done'] );
		self::assertCount( 1, $export['data'], 'the kit\'s line alone, never a part\'s' );
		self::assertSame( 'cbuild-board-for-' . $order->get_id() . '-' . $kit->get_id(), $export['data'][0]['item_id'] );
		self::assertSame(
			array(
				'Order'        => $order->get_order_number(),
				'Board'        => $kit->get_name(),
				'Who it\'s for' => 'A gift',
			),
			array_column( $export['data'][0]['data'], 'value', 'name' )
		);
	}

	public function test_a_line_without_an_answer_another_address_and_a_later_page_list_nothing(): void {
		$this->addBuild();
		$this->classic();

		self::assertSame( array(), $this->export( self::EMAIL, 1 )['data'], 'no answer' );
		self::assertSame( array( 'data' => array(), 'done' => true ), $this->export( 'shopper+9@example.com', 1 ), 'another address' );
		self::assertSame( array( 'data' => array(), 'done' => true ), $this->export( self::EMAIL, 2 ), 'past the last order' );
	}

	public function test_the_answer_goes_with_its_order(): void {
		$order = $this->placedOn1130( 'first' );
		self::assertCount( 1, $this->export( self::EMAIL, 1 )['data'] );

		$order->delete( true );

		self::assertSame( array(), $this->export( self::EMAIL, 1 )['data'] );
	}

	public function test_the_exporter_is_named_for_the_privacy_tools(): void {
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		self::assertSame( 'Who ordered boards are for', $exporters[ BoardForExporter::ID ]['exporter_friendly_name'] ?? null );
	}

	/**
	 * The 1.14.0 audit's TINT-1 (D-4153): an address with a full page of orders is read to the last page, and a page is
	 * the last only when it holds fewer than a page's orders.
	 */
	public function test_an_address_with_more_than_a_page_of_orders_is_read_to_the_last_page(): void {
		for ( $n = 0; $n < BoardForExport::PAGE; $n++ ) {
			$this->answered();
		}
		$first = $this->export( self::EMAIL, 1 );
		self::assertCount( BoardForExport::PAGE, $first['data'] );
		self::assertFalse( $first['done'], 'a full page may be followed by another' );
		self::assertSame( array( 'data' => array(), 'done' => true ), $this->export( self::EMAIL, 2 ) );

		$this->answered();
		$second = $this->export( self::EMAIL, 2 );
		self::assertCount( 1, $second['data'] );
		self::assertTrue( $second['done'] );
	}

	/**
	 * A build's order billed to the address, its kit's line given the answer as 1.13.0's checkout gave it.
	 *
	 * @param string $answer The answer.
	 */
	private function placedOn1130( string $answer ): \WC_Order {
		$this->addBuild();
		$order = $this->classic();
		$kit   = self::orderKitLine( $order );
		$kit->update_meta_data( BoardForKeys::ORDER, $answer );
		$kit->save();
		$placed = wc_get_order( $order->get_id() );
		self::assertInstanceOf( \WC_Order::class, $placed );
		return $placed;
	}

	/**
	 * An order billed to the address, its one line answered "A gift", placed as the checkout keeps the answer.
	 */
	private function answered(): void {
		$order = wc_create_order();
		$item  = (int) $order->add_product( wc_get_product( self::looseProduct( 'Board', '80' ) ), 1 );
		$order->set_billing_email( self::EMAIL );
		$order->save();
		$line = $order->get_item( $item );
		self::assertInstanceOf( \WC_Order_Item_Product::class, $line );
		$line->update_meta_data( BoardForKeys::ORDER, 'gift' );
		$line->save();
	}

	/**
	 * The exporter's answer, as Tools > Export Personal Data asks it.
	 *
	 * @param string $email The address.
	 * @param int    $page  The page, from 1.
	 * @return array{data: list<array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}>, done: bool}
	 */
	private function export( string $email, int $page ): array {
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		return call_user_func( $exporters[ BoardForExporter::ID ]['callback'], $email, $page );
	}
}
