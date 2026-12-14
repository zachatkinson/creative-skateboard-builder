<?php
/**
 * A build with the shopper's own graphic goes to the cart confirmed, and its deck's line carries the graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\SameOrigin;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Service\GraphicLead;
use CreativeBranding\SkateboardBuilder\Service\PlacedGraphic;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNoteClass;
use CreativeBranding\SkateboardBuilder\Support\GraphicSoftKey;
use CreativeBranding\SkateboardBuilder\Support\KitType;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;
use WP_REST_Request;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From 1.9.0 a kit whose deck held the shopper's own graphic waited out of the cart (D-2156). From 1.10.0 it goes in
 * once the shopper confirms, in words, that they checked the proof and that they own the graphic or may print it, on a
 * deck that takes it and sharp enough to print (spec: Proof, rights, approval and the print file (A3); D-2204). It is
 * judged where each route first has the build, before the build's own check: the form's and wc-ajax's validation, and
 * the Store API's request. Then the deck's own line carries the graphic (D-2205) and says the one-off deck's terms.
 *
 * @since 1.9.0
 * @since 1.10.0 Takes a confirmed graphic, on the deck's line.
 */
final class GraphicCartHooks implements Hookable {

	/**
	 * What each kit's add confirmed in this request, by kit: what its deck's line carries. The deck's line, added after
	 * the kit's, carries the graphic only then, as it was judged, with no build worked out again (PERF-5, D-3054).
	 *
	 * @var array<int, GraphicLine>
	 */
	private array $confirmed = array();

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 * @since 1.10.0 Takes A3's checkout.
	 *
	 * @param Closure(): GraphicCheckout $checkout Judges a build with a graphic, and makes its deck's line.
	 */
	public function __construct( private Closure $checkout ) {}

	/**
	 * Knows the days a one-off deck adds, since 1.10.0's audit, given by the container through `withLead()`. Without
	 * it the deck's line says none.
	 *
	 * @var (Closure(): GraphicLead)|null
	 */
	private ?Closure $lead = null;

	/**
	 * These hooks, with the deck's cart line saying the days its graphic adds (ALL-S-1, D-2904).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicLead $lead Knows the days, asked only where a line is shown.
	 */
	public function withLead( Closure $lead ): self {
		$hooks       = clone $this;
		$hooks->lead = $lead;
		return $hooks;
	}

	/**
	 * Attach hooks.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		// includes/class-wc-form-handler.php:1094, src/StoreApi/Utilities/CartController.php:338 (WooCommerce 11.3.1), before CartHooks (10).
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 4, 6 );
		// src/StoreApi/Routes/V1/CartAddItem.php:118, after CartHooks has judged the build (10).
		add_filter( 'woocommerce_store_api_add_to_cart_data', array( $this, 'sent' ), 20, 2 );
		// includes/class-wc-cart.php:1331: the deck's line, which BuildAttach adds after the kit's.
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'itemData' ), 20, 3 );
		// includes/wc-template-functions.php's wc_get_formatted_cart_item_data(), and the Store API's cart item schema.
		add_filter( 'woocommerce_get_item_data', array( $this, 'shown' ), 20, 2 );
		// includes/class-wc-checkout.php:367 and the cart's shortcode: the classic checkout's look over the cart, after
		// WooCommerce's own, at 1 (A4's audit, A-1, D-2684).
		add_action( 'woocommerce_check_cart_items', array( $this, 'checked' ), 10, 0 );
		// src/StoreApi/Utilities/CartController.php:754 (WooCommerce 11.3.1): the Store API's check of each line.
		add_action( 'woocommerce_store_api_validate_cart_item', array( $this, 'validated' ), 10, 2 );
	}

	/**
	 * The classic checkout looks the cart over: a deck's line whose graphic is gone since it was carted is said in the
	 * cart's words, which stops the order (D-2684).
	 *
	 * @since 1.10.0
	 */
	public function checked(): void {
		foreach ( ShopCart::items() as $item ) {
			if ( isset( $item[ GraphicLineKeys::CART ] ) && ( $this->checkout )()->gone( $item[ GraphicLineKeys::CART ] ) ) {
				wc_add_notice( esc_html( ProofWords::refused( OrderRefusal::NotOnDeck ) ), 'error' );
				return;
			}
		}
	}

	/**
	 * The Store API checks a line: a deck's line whose graphic is gone since it was carted is refused with the route's
	 * own kind of error, as a build no longer sold is (D-2684).
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $product The line's product.
	 * @param mixed $item    The cart item.
	 * @throws RouteException When the line's graphic is gone.
	 */
	public function validated( mixed $product, mixed $item = null ): void {
		unset( $product );
		if ( is_array( $item ) && isset( $item[ GraphicLineKeys::CART ] ) && ( $this->checkout )()->gone( $item[ GraphicLineKeys::CART ] ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The status is an integer of GraphicRefusalStatus's map, no output.
			throw new RouteException( esc_html( OrderRefusal::NotOnDeck->value ), esc_html( ProofWords::refused( OrderRefusal::NotOnDeck ) ), GraphicRefusalStatus::of( OrderRefusal::NotOnDeck ) );
		}
	}

	/**
	 * The form's add, or the Store API's judged already: a kit whose deck holds a graphic, read from the build the Store
	 * API put on the line or the picks the form posted, as the build's own check reads them, is refused in words unless
	 * it may be ordered.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $passed    Whether it may be added so far.
	 * @param mixed $product   The product's ID.
	 * @param mixed $quantity  How many.
	 * @param mixed $variation The variation's ID.
	 * @param mixed $chosen    The variation's attributes.
	 * @param mixed $item      The line's data, which the Store API fills before it asks.
	 */
	public function validate( mixed $passed, mixed $product, mixed $quantity = 1, mixed $variation = 0, mixed $chosen = array(), mixed $item = array() ): mixed {
		unset( $quantity, $variation, $chosen );
		$id       = is_numeric( $product ) ? (int) $product : 0;
		$checkout = ( $this->checkout )();
		if ( true !== $passed || ! KitType::is( $id ) || isset( $this->confirmed[ $id ] ) ) {
			return $passed;
		}
		$placed = $checkout->placed( $id, self::picks( $id, $item ) );
		if ( null === $placed ) {
			return $passed;
		}
		// The Store API's request carries its own nonce; the classic form's has none, and a visitor's session cookie
		// goes with a form another site posts, so its ticks count only from the shop's own pages (the release audit's
		// SEC-9, D-2838).
		$sent    = null !== LineRoles::build( $item ) || SameOrigin::is() ? PostedBuild::sent() : self::unticked( PostedBuild::sent() );
		$refusal = $this->judge( $checkout, $placed, $sent );
		if ( null === $refusal ) {
			return true;
		}
		wc_add_notice( esc_html( ProofWords::refused( $refusal ) ), 'error' );
		return false;
	}

	/**
	 * The Store API's add-item: a kit whose deck holds a graphic is refused with the route's own kind of error unless it
	 * may be ordered, each refusal with its one status (`GraphicRefusalStatus`, ALL-F-2, D-3024).
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $data    What the route will add.
	 * @param mixed $request The request.
	 *
	 * @throws RouteException When the graphic may not be ordered.
	 */
	public function sent( mixed $data, mixed $request ): mixed {
		$id       = is_array( $data ) && is_numeric( $data['id'] ?? null ) ? (int) $data['id'] : 0;
		$checkout = ( $this->checkout )();
		if ( ! $request instanceof WP_REST_Request || ! KitType::is( $id ) ) {
			return $data;
		}
		$sent   = $request->get_param( CartHooks::REQUEST );
		$placed = $checkout->placed( $id, Cast::map( Cast::map( $sent )['picks'] ?? null ) );
		if ( null === $placed ) {
			return $data;
		}
		$refusal = $this->judge( $checkout, $placed, $sent );
		if ( null !== $refusal ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- The status is an integer of GraphicRefusalStatus's map, no output.
			throw new RouteException( esc_html( $refusal->value ), esc_html( ProofWords::refused( $refusal ) ), GraphicRefusalStatus::of( $refusal ) );
		}
		return $data;
	}

	/**
	 * The deck's line, as BuildAttach adds it after a confirmed kit's: it carries the graphic placed on it.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $item      The cart item data.
	 * @param mixed $product   The product's ID.
	 * @param mixed $variation The variation's ID, or 0.
	 */
	public function itemData( mixed $item, mixed $product, mixed $variation = 0 ): mixed {
		$part = Cast::int( $variation ) > 0 ? Cast::int( $variation ) : Cast::int( $product );
		$line = array_find( $this->confirmed, static fn( GraphicLine $line ): bool => $line->deck === $part );
		if ( ! is_array( $item ) || null === $line || SlotKey::DECK !== ( $item[ Options::CART_SLOT ] ?? null ) ) {
			return $item;
		}
		$item[ GraphicLineKeys::CART ] = $line->toArray();
		return $item;
	}

	/**
	 * What the deck's line says in the cart, the mini-cart and the checkout: that the graphic is the shopper's own and
	 * printed once the shop approves it, the one-off deck's returns notice, before checkout (D-2202), and the days it
	 * adds, as the proof and the order's line say them (ALL-S-1, D-2904).
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $data What the line lists so far.
	 * @param mixed $item The cart item.
	 * @return mixed
	 */
	public function shown( mixed $data, mixed $item = null ): mixed {
		if ( ! is_array( $data ) || ! is_array( $item ) || null === GraphicLine::read( $item[ GraphicLineKeys::CART ] ?? null ) ) {
			return $data;
		}
		$note   = ProofWords::line( null === $this->lead ? 0 : ( $this->lead )()->shop() );
		$data[] = array(
			'key'     => ProofWords::own(),
			'value'   => $note,
			// Marked up with a class of the builder's own, which a theme or Creative Checkout may style whatever the
			// label's language: the classic cart and the Store API keep a span with its class (#352, D-3257).
			'display' => '<span class="' . GraphicNoteClass::NOTE . '">' . esc_html( $note ) . '</span>',
		);
		return $data;
	}

	/**
	 * Why the build sent can't go to the cart with its graphic, or null where it can, what its deck's line carries kept
	 * for that line.
	 *
	 * @param GraphicCheckout $checkout Judges it.
	 * @param PlacedGraphic   $placed   The graphic as placed on the deck the build counts, worked out once.
	 * @param mixed           $sent     The build sent: its picks and its confirmations.
	 */
	private function judge( GraphicCheckout $checkout, PlacedGraphic $placed, mixed $sent ): ?OrderRefusal {
		$sent    = Cast::map( $sent );
		$deck    = Cast::int( Cast::map( $sent['picks'] ?? null )[ SlotKey::DECK ] ?? null );
		$refusal = $checkout->refusal( $placed, $deck, Cast::bool( $sent[ GraphicLineKeys::PROOF ] ?? null ), Cast::bool( $sent[ GraphicLineKeys::RIGHTS ] ?? null ), Cast::bool( $sent[ GraphicSoftKey::SOFT ] ?? null ) );
		if ( null === $refusal ) {
			$this->confirmed[ $placed->kit ] = $checkout->line( $placed );
		}
		return $refusal;
	}

	/**
	 * The build sent with no confirmation, as a form that did not come from the shop's own pages is read: from 1.11.0
	 * the third too (#323).
	 *
	 * @param mixed $sent The build sent.
	 * @return array<string, mixed>
	 */
	private static function unticked( mixed $sent ): array {
		$sent = Cast::map( $sent );
		unset( $sent[ GraphicLineKeys::PROOF ], $sent[ GraphicLineKeys::RIGHTS ], $sent[ GraphicSoftKey::SOFT ] );
		return $sent;
	}

	/**
	 * The build's picks: the Store API's line's where its build is this kit's, as `CartHooks::validate()` takes it, or
	 * the form's, each by its one reader (COH-9, D-2288).
	 *
	 * @param int   $kit  The kit's ID.
	 * @param mixed $item The line's data.
	 * @return array<mixed>
	 */
	private static function picks( int $kit, mixed $item ): array {
		$built = LineRoles::build( $item );
		return null !== $built && $kit === $built->kit ? $built->picks : PostedBuild::picks();
	}
}
