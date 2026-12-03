<?php
/**
 * A build ordered again.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\BuildAgain;
use CreativeBranding\SkateboardBuilder\Service\BuildCart;
use CreativeBranding\SkateboardBuilder\Service\Verdict;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order_Item_Product;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce's Order again, on an order with a build (D-137). WooCommerce fills the cart from the order's items
 * itself, one by one, and writes the lines without adding them (includes/class-wc-cart-session.php:632). So the
 * build is judged again here from the order's snapshot, as the shop is now, and its lines are given the keys that
 * make them one build. A build the shop would no longer sell, or one WooCommerce left a line out of, is not put
 * back at all, and the shopper is told once, by the kit's name and the part that stopped it (D-1222).
 *
 * @since 0.5.0
 */
final class AgainHooks implements Hookable {

	/**
	 * On a line while WooCommerce fills the cart, and on none after: the order's identifier of its build, or false
	 * for a line that is not to be put back.
	 */
	private const AGAIN = 'cbuild_again';

	/**
	 * Constructor.
	 *
	 * @since 0.5.0
	 *
	 * @since 1.7.0 The refusals' words, to name the part that stops a build (the 1.6.0 audit's S11-19).
	 *
	 * @param Closure(): BuildCart $builds    Builds the service, when an order is ordered again.
	 * @param Refusals|null        $refusals Why a build is refused, as sentences; none says only that it is.
	 */
	public function __construct( private Closure $builds, private ?Refusals $refusals = null ) {}

	/**
	 * The order's identifiers of the builds refused while WooCommerce filled the cart, each told already.
	 *
	 * @var array<string, true>
	 */
	private array $refused = array();

	/**
	 * Attach hooks.
	 *
	 * @since 0.5.0
	 */
	public function register(): void {
		// includes/class-wc-cart-session.php:660.
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'data' ), 10, 2 );
		// includes/class-wc-cart-session.php:688. Before the cart's own check of a kit.
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 5, 6 );
		// includes/class-wc-cart-session.php:731, with the cart by reference.
		add_action( 'woocommerce_ordered_again', array( $this, 'whole' ), 10, 3 );
	}

	/**
	 * An order item's cart item data. A kit's build is judged again and taken, or the line is marked to be left
	 * out; a part's line is marked with its build.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $data The data so far.
	 * @param mixed $item The order's item.
	 */
	public function data( mixed $data, mixed $item = null ): mixed {
		$id = $item instanceof WC_Order_Item_Product ? Cast::str( $item->get_meta( Options::ORDER_BUILD ) ) : '';
		if ( ! is_array( $data ) || ! $item instanceof WC_Order_Item_Product || '' === $id ) {
			return $data;
		}
		$data[ self::AGAIN ] = $id;
		if ( Options::ROLE_KIT !== $item->get_meta( Options::ORDER_ROLE ) ) {
			$data[ Options::CART_SLOT ] = Cast::str( $item->get_meta( Options::ORDER_SLOT ) );
			return $data;
		}
		$asked   = BuildAgain::asked( $item->get_meta( Options::ORDER_SNAPSHOT ) );
		$verdict = null === $asked ? null : ( $this->builds )()->consider( $item->get_product_id(), $asked, $item->get_quantity() );
		$build   = $verdict?->build;
		if ( null === $build ) {
			$data[ self::AGAIN ]  = false;
			$this->refused[ $id ] = true;
			$this->tell( $item->get_name(), null === $verdict ? array() : $this->why( $item->get_product_id(), $verdict ) );
			return $data;
		}
		$data[ Options::CART_BUILD ] = $build->toArray();
		return $data;
	}

	/**
	 * A line marked to be left out is left out, with nothing more said of it.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $passed    Whether it has passed so far.
	 * @param mixed $product   The product's ID.
	 * @param mixed $quantity  How many.
	 * @param mixed $variation The variation's ID.
	 * @param mixed $chosen    The variation's attributes.
	 * @param mixed $item      The cart item data.
	 */
	public function validate( mixed $passed, mixed $product = 0, mixed $quantity = 1, mixed $variation = 0, mixed $chosen = array(), mixed $item = array() ): mixed {
		unset( $product, $quantity, $variation, $chosen );
		return is_array( $item ) && false === ( $item[ self::AGAIN ] ?? null ) ? false : $passed;
	}

	/**
	 * WooCommerce has put back what it would: each whole build's lines are tied to one another, and every line of
	 * a build that is not whole is taken out.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $order The order's ID.
	 * @param mixed $items The order's items.
	 * @param mixed $cart  The cart's lines, which WooCommerce goes on with.
	 */
	public function whole( mixed $order, mixed $items, mixed &$cart ): void {
		unset( $order, $items );
		if ( ! is_array( $cart ) ) {
			return;
		}
		[ $lines, $ids ] = self::lines( $cart );
		$whole           = BuildAgain::whole( $lines );
		$this->tellDropped( $whole['dropped'], $lines, $ids, $cart );
		foreach ( $whole['dropped'] as $key ) {
			unset( $cart[ $key ], $lines[ $key ] );
		}
		$cart = self::tied( $cart, $lines, $whole['children'] );
	}

	/**
	 * The lines put back, by cart key, as BuildAgain reads them, and the past build each was put back from.
	 *
	 * @param array<mixed> $cart The cart's lines.
	 * @return array{array<string, array{build: Build|null, parent: string, slot: string}>, array<string, string>}
	 */
	private static function lines( array $cart ): array {
		$kits  = self::kits( $cart );
		$lines = array();
		$ids   = array();
		foreach ( $cart as $key => $line ) {
			$again = is_array( $line ) ? ( $line[ self::AGAIN ] ?? null ) : null;
			if ( ! is_array( $line ) || ! is_string( $again ) ) {
				continue;
			}
			$ids[ (string) $key ]   = $again;
			$build                  = LineRoles::build( $line );
			$lines[ (string) $key ] = array(
				'build'  => $build,
				'parent' => null === $build ? ( $kits[ $again ] ?? '' ) : '',
				'slot'   => Cast::str( $line[ Options::CART_SLOT ] ?? '' ),
			);
		}
		return array( $lines, $ids );
	}

	/**
	 * Each kit line put back, by the past build it was put back from.
	 *
	 * @param array<mixed> $cart The cart's lines.
	 * @return array<string, string> The kit's cart key, by build.
	 */
	private static function kits( array $cart ): array {
		$kits = array();
		foreach ( $cart as $key => $line ) {
			$again = is_array( $line ) ? ( $line[ self::AGAIN ] ?? null ) : null;
			if ( is_string( $again ) && null !== LineRoles::build( $line ) ) {
				$kits[ $again ] = (string) $key;
			}
		}
		return $kits;
	}

	/**
	 * Tell the shopper of each build taken out: a kit by its name, and a part of no kit, whose build was not refused
	 * already, without one.
	 *
	 * @param list<string>                                                          $dropped The cart keys taken out.
	 * @param array<string, array{build: Build|null, parent: string, slot: string}> $lines   The lines put back.
	 * @param array<string, string>                                                 $ids     The past build of each.
	 * @param array<mixed>                                                          $cart    The cart's lines.
	 */
	private function tellDropped( array $dropped, array $lines, array $ids, array $cart ): void {
		foreach ( $dropped as $key ) {
			$build = $lines[ $key ]['build'] ?? null;
			if ( null !== $build ) {
				$this->tell( self::name( $cart[ $key ] ?? null ), array() );
			} elseif ( '' === ( $lines[ $key ]['parent'] ?? '' ) && ! isset( $this->refused[ $ids[ $key ] ?? '' ] ) ) {
				$this->tell( '', array() );
			}
		}
	}

	/**
	 * The cart with each line kept tied: a part to its kit's line, a kit to its parts' lines, and the mark of
	 * a line put back taken off.
	 *
	 * @param array<mixed>                                                          $cart     The cart's lines.
	 * @param array<string, array{build: Build|null, parent: string, slot: string}> $lines    The lines kept.
	 * @param array<string, list<string>>                                           $children Each kit line's parts.
	 * @return array<mixed>
	 */
	private static function tied( array $cart, array $lines, array $children ): array {
		foreach ( $lines as $key => $line ) {
			$kept = Cast::map( $cart[ $key ] ?? null );
			unset( $kept[ self::AGAIN ] );
			if ( null === $line['build'] ) {
				$kept[ Options::CART_PARENT ] = $line['parent'];
			} else {
				$kept[ Options::CART_CHILDREN ] = $children[ $key ] ?? array();
			}
			$cart[ $key ] = $kept;
		}
		return $cart;
	}

	/**
	 * Why a kit's build is refused, as sentences naming each part a problem is about; none where nothing more is known.
	 *
	 * @param int     $kit     The kit product's ID.
	 * @param Verdict $verdict What was said of the build.
	 * @return list<string>
	 */
	private function why( int $kit, Verdict $verdict ): array {
		if ( null === $this->refusals || array() === $verdict->problems ) {
			return array();
		}
		$parts = array();
		foreach ( $verdict->problems as $problem ) {
			$product = null === $problem->part ? null : wc_get_product( $problem->part );
			if ( $product instanceof WC_Product ) {
				$parts[ $product->get_id() ] = $product->get_name();
			}
		}
		return $this->refusals->sentences( $kit, $verdict, $parts );
	}

	/**
	 * The name of a cart line's product, as WooCommerce read it from the order.
	 *
	 * @param mixed $line The cart's line.
	 */
	private static function name( mixed $line ): string {
		$product = is_array( $line ) ? ( $line['data'] ?? null ) : null;
		return $product instanceof WC_Product ? $product->get_name() : '';
	}

	/**
	 * Tell the shopper, once, that a build was not put back: by its kit's name where it is known, and why.
	 *
	 * @param string       $kit The kit's name; empty where it is not known.
	 * @param list<string> $why What stopped it, a sentence each.
	 */
	private function tell( string $kit, array $why ): void {
		$lead   = '' === $kit
			? __( 'A build from that order cannot be bought as it was, so none of it was added. Build it again to order it.', 'creative-skateboard-builder' )
			: sprintf( /* translators: %s: a kit's name, such as Build a complete. */ __( '%s from that order cannot be bought as it was, so none of it was added. Build it again to order it.', 'creative-skateboard-builder' ), $kit );
		$notice = esc_html( ListWords::sentencesOf( array( $lead, ...$why ) ) );
		if ( ! wc_has_notice( $notice, 'error' ) ) {
			wc_add_notice( $notice, 'error' );
		}
	}
}
