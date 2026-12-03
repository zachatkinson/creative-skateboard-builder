<?php
/**
 * How a build's lines on an order are shown.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\LineWords;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order;
use WC_Order_Item_Product;
use stdClass;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows a build's lines wherever an order's items are listed: the order screen, the order received page, My account
 * and the emails. It words the kit's line's keys and assembly, names a part with its slot, and keeps the plugin's own
 * keys off the order screen's list (the cohesion review's C-89, D-1225).
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `OrderHooks`.
 */
final class OrderLineWords {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): Kits $kits The shop's kits, for a slot's label.
	 */
	public function __construct( private Closure $kits ) {}

	/**
	 * The keys the order screen neither lists nor lets be edited: the plugin's own.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $keys The keys hidden so far.
	 * @return list<string>
	 */
	public static function hidden( mixed $keys ): array {
		return array_values( array_unique( array_merge( Cast::strings( $keys ), Options::orderItemKeys() ) ) );
	}

	/**
	 * The words of a key the kit's item stores as a code: Assembly and Build, in the language the order is read in.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $key  The key's words so far.
	 * @param mixed $meta The meta, with its stored key.
	 */
	public static function displayKey( mixed $key, mixed $meta = null ): mixed {
		return self::words()[ is_object( $meta ) && isset( $meta->key ) ? Cast::str( $meta->key ) : '' ] ?? $key;
	}

	/**
	 * The words of the kit's assembly line, stored as `yes` or `no`: Yes or No, in the language the order is read in.
	 * The order screen words it after, by what was charged (`meta()`).
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $value The value's words so far.
	 * @param mixed $meta  The meta, with its stored key.
	 */
	public static function displayValue( mixed $value, mixed $meta = null ): mixed {
		if ( ! is_object( $meta ) || ! isset( $meta->key ) || Options::ORDER_ASSEMBLY !== $meta->key ) {
			return $value;
		}
		return 'yes' === $value ? __( 'Yes', 'creative-skateboard-builder' ) : __( 'No', 'creative-skateboard-builder' );
	}

	/**
	 * A kit's subtotal on an order, said with what it is for: "Assembly: $15.00", "Assembly: free" or "Assembly: not
	 * added" (Cowork's review, should-fix 3); nothing for a kit that never assembles, as the review says nothing
	 * (#204). Any other line is given back as it came.
	 *
	 * @since 0.6.0
	 * @since 1.6.0 Empty for a kit sold as never assembled.
	 *
	 * @param mixed $subtotal The line's subtotal, as WooCommerce formatted it.
	 * @param mixed $item     The order item.
	 */
	public static function subtotal( mixed $subtotal, mixed $item = null ): mixed {
		if ( ! is_string( $subtotal ) || ! $item instanceof WC_Order_Item_Product || Options::ROLE_KIT !== $item->get_meta( Options::ORDER_ROLE ) ) {
			return $subtotal;
		}
		return LineWords::assemblyLine( self::assembled( $item ), $subtotal );
	}

	/**
	 * What a kit's line lists of its meta (Cowork's recheck, N2 to N4). The customer, on the order received page, in
	 * My account and in the emails, reads neither the assembly, which the line's total says, nor the build, whose
	 * parts are the lines below it. The order screen keeps both for the workshop, with the assembly worded as
	 * everywhere else: "free", "$15.00" or "not added", and left out for a kit that never assembles (#204). The order screen asks for every key, the plugin's underscored
	 * ones too (includes/admin/meta-boxes/views/html-order-item-meta.php:16), where wc_display_item_meta() leaves
	 * those out (includes/wc-template-functions.php:4165): that is how the two are told apart (D-181).
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $listed The line's meta, as WooCommerce formatted it, by meta ID.
	 * @param mixed $item   The order item.
	 */
	public static function meta( mixed $listed, mixed $item = null ): mixed {
		if ( ! is_array( $listed ) || ! $item instanceof WC_Order_Item_Product || Options::ROLE_KIT !== $item->get_meta( Options::ORDER_ROLE ) ) {
			return $listed;
		}
		$keys   = array_map( static fn( mixed $meta ): string => is_object( $meta ) && isset( $meta->key ) ? Cast::str( $meta->key ) : '', $listed );
		$screen = in_array( Options::ORDER_ROLE, $keys, true );
		$said   = self::assembled( $item );
		foreach ( $listed as $id => $meta ) {
			$key = $keys[ $id ];
			if ( self::leftOut( $key, $screen, $said ) ) {
				unset( $listed[ $id ] );
			} elseif ( $screen && self::named( $key, 'Assembly' ) && $meta instanceof stdClass ) {
				$meta->display_value = LineWords::assembly( $said, self::price( $item ) );
			}
		}
		return $listed;
	}

	/**
	 * Whether a kit line's meta is left out: the build, but on the order screen; and the assembly, but on the order
	 * screen for a kit that assembles.
	 *
	 * @param string $key    The meta's key.
	 * @param bool   $screen Whether the order screen lists it.
	 * @param string $said   How the line's assembly is worded.
	 */
	private static function leftOut( string $key, bool $screen, string $said ): bool {
		return ( ! $screen && self::named( $key, 'Build' ) ) || ( ( ! $screen || 'unsaid' === $said ) && self::named( $key, 'Assembly' ) );
	}

	/**
	 * The kit line's subtotal as a price in the order's currency.
	 *
	 * @param WC_Order_Item_Product $item The kit's order item.
	 */
	private static function price( WC_Order_Item_Product $item ): string {
		$order = $item->get_order();
		return wc_price( (float) $item->get_subtotal(), array( 'currency' => $order instanceof WC_Order ? $order->get_currency() : '' ) );
	}

	/**
	 * An order item's name, wherever an order's items are listed: a part is named with the slot it fills.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $name The item's name, which may be a link.
	 * @param mixed $item The order item.
	 */
	public function name( mixed $name, mixed $item = null ): mixed {
		if ( ! is_string( $name ) || ! $item instanceof WC_Order_Item_Product || Options::ROLE_PART !== $item->get_meta( Options::ORDER_ROLE ) ) {
			return $name;
		}
		$kit   = OrderLines::kitOf( $item );
		$sold  = null === $kit ? array() : Cast::map( $kit->get_meta( Options::ORDER_SNAPSHOT ) );
		$slot  = Cast::str( $item->get_meta( Options::ORDER_SLOT ) );
		$label = Cast::str( Cast::map( Cast::map( $sold['picks'] ?? null )[ $slot ] ?? null )['label'] ?? null );
		if ( '' === $label ) {
			return $name;
		}
		// The label the build's description gives the slot, in the language the order is shown in (S4-1).
		$label = WorkshopView::label( ( $this->kits )(), Cast::int( $sold['kit'] ?? null ), $slot, $label );
		return LineWords::named( esc_html( $label ), $name );
	}

	/**
	 * Whether a meta key is one the plugin wrote to a kit's line: its code from 1.7.0 (D-1177), or, on an order placed
	 * before, the word as the shop's language has it now, or as written in English. Those keys are the word in the
	 * language the order was placed in (D-181).
	 *
	 * @param string             $key  The meta key.
	 * @param 'Assembly'|'Build' $word The key's word in English.
	 */
	private static function named( string $key, string $word ): bool {
		$code = 'Build' === $word ? Options::ORDER_TOLD : Options::ORDER_ASSEMBLY;
		return in_array( $key, array( $word, $code, self::words()[ $code ] ), true );
	}

	/**
	 * The words of the two keys the kit's item stores as codes, in the language the order is read in.
	 *
	 * @return array<string, string>
	 */
	private static function words(): array {
		return array(
			Options::ORDER_ASSEMBLY => __( 'Assembly', 'creative-skateboard-builder' ),
			Options::ORDER_TOLD     => __( 'Build', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * What a kit's line says of assembly, by the kit's rule as it was sold: nothing for a kit that never assembles;
	 * otherwise not added, free, or a fee. A snapshot made before 1.6.0 has no `assembly_choice` and reads as the
	 * shopper's, as every kit's was before 1.5.0, so it says what it said when it was placed (#204).
	 *
	 * @param WC_Order_Item_Product $item The kit's order item.
	 * @return 'unsaid'|'none'|'free'|'fee'
	 */
	private static function assembled( WC_Order_Item_Product $item ): string {
		$snapshot = Cast::map( $item->get_meta( Options::ORDER_SNAPSHOT ) );
		$choice   = AssemblyChoice::tryFrom( Cast::str( $snapshot['assembly_choice'] ?? null ) ) ?? AssemblyChoice::Shopper;
		return $choice->said( true === ( $snapshot['assembly'] ?? null ), (float) $item->get_subtotal() <= 0 );
	}
}
