<?php
/**
 * A payment gateway that refunds, for the review's refund tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use WC_Payment_Gateway;
use WP_Error;

/**
 * Says it refunds, and records each refund it is asked for; or refuses each where told to.
 */
final class RefundingGateway extends WC_Payment_Gateway {

	/**
	 * Each refund asked for: the order, the amount and the reason.
	 *
	 * @var list<array{int, string, string}>
	 */
	public static array $refunds = array();

	/**
	 * Whether it refuses.
	 */
	public static bool $refusing = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = 'cbuild_refunding';
		$this->method_title       = 'Refunding';
		$this->title              = 'Refunding';
		$this->enabled            = 'yes';
		$this->supports           = array( 'products', 'refunds' );
		$this->method_description = 'Refunds, for tests.';
	}

	/**
	 * Refund, or refuse.
	 *
	 * @param int        $order_id The order.
	 * @param float|null $amount   The amount.
	 * @param string     $reason   Why.
	 * @return bool|WP_Error
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		if ( self::$refusing ) {
			return new WP_Error( 'refused', 'The gateway refused.' );
		}
		self::$refunds[] = array( (int) $order_id, (string) $amount, (string) $reason );
		return true;
	}
}
