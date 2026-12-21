<?php
/**
 * Who a board was for, in the plugin's personal data export.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\BoardForHooks;
use CreativeBranding\SkateboardBuilder\Privacy\BoardForExporter;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\ChequeCheckout;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitOrderLine;

/**
 * D-3958: `_cbuild_line_for` (#380, D-3891) is personal data once an order holds it, so Tools > Export Personal Data
 * lists it on each kit line of the orders billed to the address, as WooCommerce finds that person's orders. It goes
 * with the order: once the order is gone, so is the item. The suite's HPOS variants run these with orders in posts, in
 * their own tables, and in both.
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
		$this->addBuild( array( 'for' => 'gift' ) );
		$order = $this->classic();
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
		$this->addBuild( array( 'for' => 'first' ) );
		$order = $this->classic();
		self::assertCount( 1, $this->export( self::EMAIL, 1 )['data'] );

		$order->delete( true );

		self::assertSame( array(), $this->export( self::EMAIL, 1 )['data'] );
	}

	public function test_the_exporter_is_named_for_the_privacy_tools(): void {
		$exporters = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		self::assertSame( 'Who ordered boards are for', $exporters[ BoardForExporter::ID ]['exporter_friendly_name'] ?? null );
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
