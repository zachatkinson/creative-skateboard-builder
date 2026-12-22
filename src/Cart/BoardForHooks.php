<?php
/**
 * Who the board is for, carried from the review's add onto the build's cart line and its order line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Front\BoardFor;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Order\BoardForOrder;
use CreativeBranding\SkateboardBuilder\Privacy\BoardForExporter;
use CreativeBranding\SkateboardBuilder\Support\BoardForKeys;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #380 (D-3891): the answer to "Who's this board for?" goes with the review's add, `cbuild[for]`, on the plain form and
 * the Store API's, and is kept on the kit's cart line under `cbuild_for`, for `Order\BoardForOrder` to put on its order
 * line. Only an answer: `skate`, `first` or `gift`. Skip, Ask and anything else keep nothing. It is never judged, and
 * changes no price or fit; it is read only after the build is taken, so a line without a build never gets it. It also
 * hooks `BoardForOrder`'s static callbacks and the export's (`Privacy\BoardForExporter`, D-3958), so the answer adds one
 * hookable to the boot (D-3891), and is named for the hooks of both lines, not the cart's alone (the 1.13.0 release audit's SRV-5; `BoardForCart` until then, a 1.13.0
 * class).
 *
 * @since 1.13.0
 */
final class BoardForHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param BoardForExporter $exporter The answer in the personal data export (D-3958).
	 */
	public function __construct( private BoardForExporter $exporter ) {}

	/**
	 * Attach hooks: the cart's each after `CartHooks`, which takes the build at 10, and the order line's.
	 *
	 * @since 1.13.0
	 */
	public function register(): void {
		// src/StoreApi/Routes/V1/CartAddItem.php:118.
		add_filter( 'woocommerce_store_api_add_to_cart_data', array( $this, 'sent' ), 11, 2 );
		// includes/class-wc-cart.php:1331, src/StoreApi/Utilities/CartController.php:1232.
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'posted' ), 11, 1 );
		// The order's side, `Order\BoardForOrder`: includes/class-wc-checkout.php:612, which
		// src/StoreApi/Utilities/OrderController.php:845 also runs; and includes/class-wc-order-item.php:372 and :373, a
		// key and its value as a line's meta is listed.
		add_action( 'woocommerce_checkout_create_order_line_item', array( BoardForOrder::class, 'item' ), 10, 3 );
		add_filter( 'woocommerce_order_item_display_meta_key', array( BoardForOrder::class, 'key' ), 10, 2 );
		add_filter( 'woocommerce_order_item_display_meta_value', array( BoardForOrder::class, 'value' ), 10, 2 );
		// The answer in Tools > Export Personal Data, once an order holds it (D-3958).
		add_filter( 'wp_privacy_personal_data_exporters', array( $this->exporter, 'exporters' ) );
	}

	/**
	 * The Store API's add of a build: its answer onto the line's data.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $data    What the route will add, with the build `CartHooks` took.
	 * @param mixed $request The request.
	 */
	public function sent( mixed $data, mixed $request ): mixed {
		if ( ! is_array( $data ) || ! $request instanceof WP_REST_Request ) {
			return $data;
		}
		$item = Cast::map( $data['cart_item_data'] ?? null );
		$sent = Cast::map( $request->get_param( CartHooks::REQUEST ) );
		if ( isset( $item[ Options::CART_BUILD ] ) ) {
			$data['cart_item_data'] = self::with( $item, $sent[ BoardForKeys::REQUEST ] ?? null );
		}
		return $data;
	}

	/**
	 * The plain form's add of a build: its answer onto the line's data. The Store API's has it already.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $item The cart item data, with the build `CartHooks` took.
	 */
	public function posted( mixed $item ): mixed {
		if ( ! is_array( $item ) || ! isset( $item[ Options::CART_BUILD ] ) || isset( $item[ BoardForKeys::CART ] ) ) {
			return $item;
		}
		return self::with( $item, Cast::map( PostedBuild::sent() )[ BoardForKeys::REQUEST ] ?? null );
	}

	/**
	 * The line's data with the answer, where one is sent.
	 *
	 * @param array<array-key, mixed> $item The line's data.
	 * @param mixed                   $sent What was sent.
	 * @return array<array-key, mixed>
	 */
	private static function with( array $item, mixed $sent ): array {
		$answer = BoardFor::kept( $sent );
		if ( '' !== $answer ) {
			$item[ BoardForKeys::CART ] = $answer;
		}
		return $item;
	}
}
