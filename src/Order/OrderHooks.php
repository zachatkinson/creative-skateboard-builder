<?php
/**
 * A build on an order, hooked into WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\OrderBuilds as KeptBuilds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks a build on an order into WooCommerce, each callback one call: `BuildWriter` writes it to the order's items,
 * `OrderLineWords` shows its lines wherever they are listed, and `KitByHand` refuses a kit on the order screen's Add
 * products (spec: Cart, checkout and orders, Orders; the cohesion review's C-89, D-1225). The callbacks keep 1.6.0's
 * names, which the previous release's container is checked for (D-208).
 *
 * @since 0.5.0
 */
final class OrderHooks implements Hookable {

	/**
	 * Writes the build to the order's items.
	 *
	 * @var BuildWriter
	 */
	private BuildWriter $writer;

	/**
	 * Shows the build's lines.
	 *
	 * @var OrderLineWords
	 */
	private OrderLineWords $words;

	/**
	 * Constructor.
	 *
	 * @since 0.5.0
	 *
	 * @param Closure(): KeptBuilds $orders Builds the service, when an order has a build in it.
	 * @param Closure(): Kits       $kits   The shop's kits, for a slot's label.
	 */
	public function __construct( Closure $orders, Closure $kits ) {
		$this->writer = new BuildWriter( $orders, $kits );
		$this->words  = new OrderLineWords( $kits );
	}

	/**
	 * Attach hooks.
	 *
	 * @since 0.5.0
	 */
	public function register(): void {
		// includes/class-wc-checkout.php:612, which src/StoreApi/Utilities/OrderController.php:845 also runs.
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'item' ), 10, 3 );
		// The order is saved, and its items have IDs: includes/class-wc-checkout.php:522 for the classic checkout;
		// src/StoreApi/Routes/V1/Checkout.php:871 and :708 for the Store API's, which makes a draft's items again
		// each time the cart changes, so the tie is made again on each (D-131).
		add_action( 'woocommerce_checkout_order_created', array( $this, 'tie' ), 10, 1 );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'tie' ), 10, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'tie' ), 10, 1 );
		// templates/order/order-details-item.php:33, templates/emails/email-order-items.php:92 and :176,
		// includes/admin/meta-boxes/views/html-order-item.php:30.
		add_filter( 'woocommerce_order_item_name', array( $this, 'name' ), 10, 2 );
		// includes/class-wc-order.php's get_formatted_line_subtotal(), which the order received page, the emails and
		// My account print a line's subtotal by.
		add_filter( 'woocommerce_order_formatted_line_subtotal', array( $this, 'subtotal' ), 10, 2 );
		// includes/class-wc-order-item.php:377: what the order screen, and wc_display_item_meta() for the customer,
		// list of a line.
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'meta' ), 10, 2 );
		// src/Internal/Utilities/OrderItemMetaUtil.php:30: the order screen lists every key but these, underscore
		// or not, and lets a manager edit what it lists.
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hidden' ) );
		// includes/class-wc-order-item.php:372 and :373: a key and its value as a line's meta is listed. The kit's two
		// lines for people are stored under codes and worded here, in the language they are read in (S10-5).
		add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'displayKey' ), 10, 2 );
		add_filter( 'woocommerce_order_item_display_meta_value', array( $this, 'displayValue' ), 10, 2 );
		// includes/class-wc-ajax.php:1292: a manager adds a product to an order on the order's screen. A kit added
		// there would be a kit's line with no build behind it (D-139).
		add_filter( 'woocommerce_ajax_add_order_item_validation', array( $this, 'byHand' ), 10, 2 );
	}

	/**
	 * A kit is refused on the order screen's Add products, as `KitByHand` refuses it.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $error   WooCommerce's error.
	 * @param mixed $product The product being added.
	 */
	public function byHand( mixed $error, mixed $product = null ): mixed {
		return KitByHand::byHand( $error, $product );
	}

	/**
	 * The keys the order screen neither lists nor lets be edited, as `OrderLineWords` says.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $keys The keys hidden so far.
	 * @return list<string>
	 */
	public function hidden( mixed $keys ): array {
		return OrderLineWords::hidden( $keys );
	}

	/**
	 * A stored key's words, as `OrderLineWords` says them.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $key  The key's words so far.
	 * @param mixed $meta The meta, with its stored key.
	 */
	public function displayKey( mixed $key, mixed $meta = null ): mixed {
		return OrderLineWords::displayKey( $key, $meta );
	}

	/**
	 * A stored value's words, as `OrderLineWords` says them.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $value The value's words so far.
	 * @param mixed $meta  The meta, with its stored key.
	 */
	public function displayValue( mixed $value, mixed $meta = null ): mixed {
		return OrderLineWords::displayValue( $value, $meta );
	}

	/**
	 * An order item made from a cart line, written as `BuildWriter` writes it.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $item   The order item.
	 * @param mixed $key    The line's cart key.
	 * @param mixed $values The cart item.
	 */
	public function item( mixed $item, mixed $key = '', mixed $values = null ): void {
		$this->writer->item( $item, $key, $values );
	}

	/**
	 * An order's builds tied by their items' IDs, as `BuildWriter` ties them.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $order The order.
	 */
	public function tie( mixed $order ): void {
		$this->writer->tie( $order );
	}

	/**
	 * A kit's subtotal on an order, as `OrderLineWords` says it.
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $subtotal The line's subtotal, as WooCommerce formatted it.
	 * @param mixed $item     The order item.
	 */
	public function subtotal( mixed $subtotal, mixed $item = null ): mixed {
		return OrderLineWords::subtotal( $subtotal, $item );
	}

	/**
	 * What a kit's line lists of its meta, as `OrderLineWords` says.
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $listed The line's meta, as WooCommerce formatted it, by meta ID.
	 * @param mixed $item   The order item.
	 */
	public function meta( mixed $listed, mixed $item = null ): mixed {
		return OrderLineWords::meta( $listed, $item );
	}

	/**
	 * An order item's name, as `OrderLineWords` says it.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $name The item's name, which may be a link.
	 * @param mixed $item The order item.
	 */
	public function name( mixed $name, mixed $item = null ): mixed {
		return $this->words->name( $name, $item );
	}
}
