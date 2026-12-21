<?php
/**
 * A shop that takes cheques and ships nowhere, as the order tests check out with the classic checkout.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * For a CartTestCase whose orders are placed: the cheque gateway on, no shipping, and one part with a SKU for the
 * order's snapshot, the rest with none.
 */
trait ChequeCheckout {

	/**
	 * Turns the cheque gateway on and shipping off, and gives the trucks their SKU.
	 */
	private function takeCheques(): void {
		$this->chequesOn();
		$trucks = wc_get_product( $this->parts['trucks'] );
		$trucks->set_sku( 'TRK-149' );
		$trucks->save();
	}

	/**
	 * Turns the cheque gateway on and shipping off, for a class whose parts keep their SKUs as they are.
	 */
	private function chequesOn(): void {
		update_option( 'woocommerce_ship_to_countries', 'disabled' );
		update_option( 'woocommerce_cheque_settings', array( 'enabled' => 'yes' ) );
		WC()->payment_gateways()->init();
	}

	/**
	 * Puts the gateways and shipping back as the site had them.
	 */
	private function stopCheques(): void {
		delete_option( 'woocommerce_ship_to_countries' );
		delete_option( 'woocommerce_cheque_settings' );
		WC()->payment_gateways()->init();
	}

	/**
	 * Places the cart's order by the classic checkout, and reads it afresh.
	 *
	 * @param array<string, string> $more More of the checkout's fields, an order note for one.
	 */
	private function classic( array $more = array() ): \WC_Order {
		$id = WC()->checkout()->create_order(
			$more + array(
				'billing_first_name' => 'Sam',
				'billing_last_name'  => 'Shopper',
				'billing_email'      => 'shopper+1@example.com',
				'payment_method'     => 'cheque',
			)
		);
		self::assertIsInt( $id, is_wp_error( $id ) ? $id->get_error_message() : '' );
		$order = wc_get_order( $id );
		self::assertInstanceOf( \WC_Order::class, $order );
		return $order;
	}
}
