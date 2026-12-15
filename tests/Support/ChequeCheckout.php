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
		update_option( 'woocommerce_ship_to_countries', 'disabled' );
		update_option( 'woocommerce_cheque_settings', array( 'enabled' => 'yes' ) );
		WC()->payment_gateways()->init();
		$trucks = wc_get_product( $this->parts['trucks'] );
		$trucks->set_sku( 'TRK-149' );
		$trucks->save();
	}

	/**
	 * Puts the gateways and shipping back as the site had them.
	 */
	private function stopCheques(): void {
		delete_option( 'woocommerce_ship_to_countries' );
		delete_option( 'woocommerce_cheque_settings' );
		WC()->payment_gateways()->init();
	}
}
