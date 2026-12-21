<?php
/**
 * A build written to the order's items.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\OrderBuilds as KeptBuilds;
use CreativeBranding\SkateboardBuilder\Service\SoldBuild;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;
use CreativeBranding\SkateboardBuilder\Words\OwnerWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes a build to the order (spec: Cart, checkout and orders, Orders). Both checkouts make an order's items
 * with `WC_Checkout::create_order_line_items()`, so one hook copies the build's keys to each item. Once the items
 * are saved and have IDs, each part is tied to its kit's item and the kit's to its parts (the cohesion review's C-89,
 * D-1225).
 *
 * Every write is to an order item through WooCommerce's CRUD, so it is the same with HPOS on, off or syncing.
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `OrderHooks`.
 */
final class BuildWriter {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): KeptBuilds $orders Builds the service, when an order has a build in it.
	 * @param Closure(): Kits       $kits   The shop's kits, for the build as it is sold.
	 */
	public function __construct( private Closure $orders, private Closure $kits ) {}

	/**
	 * An order item is made from a cart line: a line of a build gets the build's keys.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $item   The order item.
	 * @param mixed $key    The line's cart key.
	 * @param mixed $values The cart item.
	 */
	public function item( mixed $item, mixed $key = '', mixed $values = null ): void {
		unset( $key );
		if ( ! $item instanceof WC_Order_Item_Product || ! is_array( $values ) ) {
			return;
		}
		$build  = Build::read( $values[ Options::CART_BUILD ] ?? null );
		$parent = $values[ Options::CART_PARENT ] ?? null;
		if ( null === $build && ! is_string( $parent ) ) {
			return;
		}
		// Only now the cart, and as it is: a plugin may make an order's items with no cart at all, and WooCommerce
		// declares a cart where the property is null.
		$cart = ShopCart::items();
		if ( null !== $build ) {
			$this->kit( $item, $build, $values, $cart );
			return;
		}
		$slot = $values[ Options::CART_SLOT ] ?? null;
		$of   = is_string( $parent ) ? Build::read( $cart[ $parent ][ Options::CART_BUILD ] ?? null ) : null;
		if ( null !== $of && is_string( $slot ) ) {
			$item->update_meta_data( Options::ORDER_BUILD, $of->id );
			$item->update_meta_data( Options::ORDER_ROLE, Options::ROLE_PART );
			$item->update_meta_data( Options::ORDER_SLOT, $slot );
		}
	}

	/**
	 * Tie an order's builds together by their items' IDs: each part's `_cbuild_parent` is its kit's item, and the
	 * kit's `_cbuild_children` its parts' items, in step order. An item is saved only where its tie changes, so
	 * asking again costs nothing.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $order The order.
	 */
	public function tie( mixed $order ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$items = array();
		$found = array();
		foreach ( $order->get_items() as $id => $item ) {
			$build = $item->get_meta( Options::ORDER_BUILD );
			if ( is_string( $build ) && '' !== $build ) {
				$found[ $id ] = $item;
				$items[ $id ] = array(
					'build'    => $build,
					'kit'      => ItemRole::kit( $item ),
					'parent'   => Cast::int( $item->get_meta( Options::ORDER_PARENT ) ),
					'children' => $item->get_meta( Options::ORDER_CHILDREN ),
				);
			}
		}
		$ties = KeptBuilds::ties( $items );
		foreach ( $ties['parents'] as $part => $kit ) {
			$found[ $part ]->update_meta_data( Options::ORDER_PARENT, (string) $kit );
			$found[ $part ]->save();
		}
		foreach ( $ties['children'] as $kit => $children ) {
			$found[ $kit ]->update_meta_data( Options::ORDER_CHILDREN, $children );
			$found[ $kit ]->save();
		}
	}

	/**
	 * Write the kit's item: the build's keys, the snapshot, and what the customer and the workshop read.
	 *
	 * @param WC_Order_Item_Product               $item   The order item.
	 * @param Build                               $build  The build.
	 * @param array<array-key, mixed>             $values The kit's line.
	 * @param array<string, array<string, mixed>> $cart   The cart's lines.
	 */
	private function kit( WC_Order_Item_Product $item, Build $build, array $values, array $cart ): void {
		$products = array();
		foreach ( is_array( $values[ Options::CART_CHILDREN ] ?? null ) ? $values[ Options::CART_CHILDREN ] : array() as $child ) {
			$line    = is_string( $child ) ? ( $cart[ $child ] ?? array() ) : array();
			$product = $line['data'] ?? null;
			$slot    = $line[ Options::CART_SLOT ] ?? null;
			if ( $product instanceof WC_Product && is_string( $slot ) ) {
				$products[ $slot ] = array(
					'name' => $product->get_name(),
					'sku'  => $product->get_sku(),
				);
			}
		}
		$said     = static fn( string $text, string $field, string $of ): string => 'label' === $field ? OwnerWords::label( $text, $of, $build->kit ) : OwnerWords::text( $text, $field, $build->kit );
		$snapshot = ( new SoldBuild( ( $this->kits )(), ( $this->orders )() ) )->of( $build, $products, $said );
		$told     = array();
		foreach ( $snapshot['picks'] as $pick ) {
			/* translators: 1: a slot's label, such as Trucks; 2: the part's name; 3: how many of it a build takes. */
			$told[] = sprintf( __( '%1$s: %2$s × %3$s', 'creative-skateboard-builder' ), $pick['label'], $pick['name'], PlainNumber::of( $pick['quantity'] ) );
		}
		$item->update_meta_data( Options::ORDER_BUILD, $build->id );
		$item->update_meta_data( Options::ORDER_ROLE, Options::ROLE_KIT );
		$item->update_meta_data( Options::ORDER_SNAPSHOT, $snapshot );
		$item->update_meta_data( LineKeys::ASSEMBLY, $build->assembly ? 'yes' : 'no' );
		$item->update_meta_data( LineKeys::TOLD, implode( wp_get_list_item_separator(), $told ) );
	}
}
