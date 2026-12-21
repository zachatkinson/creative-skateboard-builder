<?php
/**
 * A shop with a kit, and a cart to put its builds in.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use Automattic\WooCommerce\StoreApi\Utilities\SessionConcurrencyGuard;
use CreativeBranding\SkateboardBuilder\Cart\AgainHooks;
use CreativeBranding\SkateboardBuilder\Cart\CartHooks;
use CreativeBranding\SkateboardBuilder\Cart\ExpressHooks;
use CreativeBranding\SkateboardBuilder\Cart\LineHooks;
use CreativeBranding\SkateboardBuilder\Cart\PriceHooks;
use CreativeBranding\SkateboardBuilder\Cart\ShipHooks;
use CreativeBranding\SkateboardBuilder\Cart\ShowHooks;
use CreativeBranding\SkateboardBuilder\Hooks\CardHooks;
use CreativeBranding\SkateboardBuilder\Order\OrderHooks;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use WC_Form_Handler;
use WC_Order;
use WC_Order_Item_Product;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The fixture the cart's integration tests share: a published kit whose every slot has one part that fits, the
 * plugin's cart hooks registered, an empty cart, and both ways of adding a build.
 */
abstract class CartTestCase extends IntegrationTestCase {

	use StocksDecksAndTrucks {
		// The graphics' support makes another deck through it (the 1.13.0 audit's T1-15).
		part as protected;
	}

	/**
	 * Each slot's part's specs, and its price.
	 */
	private const PARTS = array(
		'deck'     => array( '70', array( 'deck_width' => '8.5000', 'deck_length' => '32.0000', 'hole_pattern' => 'new_school' ) ),
		'trucks'   => array( '27', array( 'axle_width' => '8.5000', 'deck_min' => '8.3750', 'deck_max' => '8.6000', 'baseplate' => 'new_school', 'max_wheel' => '56.0000', 'axle_diameter' => '8.0000', 'set_size' => '1' ) ),
		'wheels'   => array( '32', array( 'wheel_diameter' => '54.0000', 'set_size' => '4' ) ),
		'risers'   => array( '5', array( 'riser_thickness' => '0.1250', 'set_size' => '2' ) ),
		'bearings' => array( '15', array( 'bearing_bore' => '8.0000', 'set_size' => '8' ) ),
		'hardware' => array( '4', array( 'bolt_length' => '1.0000', 'set_size' => '8' ) ),
		'grip'     => array( '8', array( 'grip_width' => '9.0000', 'grip_length' => '33.0000' ) ),
	);

	protected int $kit;

	/**
	 * The parts' IDs, by slot.
	 *
	 * @var array<string, int>
	 */
	protected array $parts = array();

	public function set_up(): void {
		parent::set_up();
		$this->service( CardHooks::class )->register();
		$this->service( CartHooks::class )->register();
		$this->service( LineHooks::class )->register();
		$this->service( PriceHooks::class )->register();
		$this->service( OrderHooks::class )->register();
		$this->service( ShowHooks::class )->register();
		$this->service( ShipHooks::class )->register();
		$this->service( ExpressHooks::class )->register();
		$this->service( AgainHooks::class )->register();
		add_filter( 'woocommerce_store_api_disable_nonce_check', '__return_true' );
		rest_get_server();
		// The state route the tests ask, registered here: the plugin adds its own once a process, and a server an earlier
		// test left is not this one's to lean on (D-2443).
		$this->service( StateRoute::class )->register();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, to build the routes.
		do_action( 'rest_api_init', rest_get_server() );

		$slots = KitDocuments::slots();
		foreach ( $slots['slots'] as $at => $slot ) {
			$category                          = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
			$slots['slots'][ $at ]['sources']   = array( 'categories' => array( $category ) );
			[ $price, $specs ]                 = self::PARTS[ $slot['key'] ];
			$this->parts[ $slot['key'] ]       = $this->part( ucfirst( $slot['key'] ), $price, $specs, $category );
		}
		$this->kit = KitFactory::kit(
			'Complete',
			array(
				Options::META_KIT_SLOTS    => $slots,
				Options::META_KIT_PRESETS  => array(
					'schema_version' => 1,
					'presets'        => array(),
				),
				Options::META_KIT_ASSEMBLY => array(
					'schema_version' => 1,
					'default_on'     => false,
					'fee'            => '15',
					'lead_time'      => '',
					'returns_notice' => '',
				),
			)
		)->get_id();

		wc_load_cart();
		WC()->cart->empty_cart();
		wc_clear_notices();
		// The session handler is the process's, shared by every test, and the database is rolled back under it. A
		// build's add keeps the session before it answers (issue #108), so the handler can remember a session an
		// earlier test saved and the rollback took away, and WooCommerce's checkout would answer that the cart
		// changed (src/StoreApi/Routes/V1/Checkout.php:1253). It remembers what is stored now. WooCommerce 11.3.
		if ( class_exists( SessionConcurrencyGuard::class ) ) {
			SessionConcurrencyGuard::capture( WC()->session, WC()->session->get_session_data() );
		}
	}

	public function tear_down(): void {
		WC()->cart->empty_cart();
		wc_clear_notices();
		unset( $_POST['cbuild'], $_POST['quantity'], $_REQUEST['add-to-cart'], $_REQUEST['quantity'] );
		parent::tear_down();
	}

	/**
	 * Keeps what each delivery filter is given, by the filter's name, and answers each with nothing.
	 *
	 * @param array<string, array<string, mixed>> $given Filled as each filter runs.
	 */
	protected static function hearDelivery( array &$given ): void {
		foreach ( array( 'cbuild_arrival_estimate', 'cbuild_delivery_line' ) as $filter ) {
			add_filter(
				$filter,
				static function ( string $said, array $context ) use ( &$given, $filter ): string {
					$given[ $filter ] = $context;
					return '';
				},
				10,
				2
			);
		}
	}

	/**
	 * The picks of a build that fits, with no risers: they are optional.
	 *
	 * @return array<string, int>
	 */
	protected function picks(): array {
		return array_diff_key( $this->parts, array( 'risers' => 0 ) );
	}

	/**
	 * Add through the Store API, as the builder's script will.
	 *
	 * @param array<string, mixed> $body The request's body.
	 */
	protected function store( array $body ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/wc/store/v1/cart/add-item' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( (string) wp_json_encode( $body ) );
		return rest_get_server()->dispatch( $request );
	}

	/**
	 * A part's line on an order, by its slot.
	 *
	 * @param WC_Order $order The order.
	 * @param string   $slot  The part's slot.
	 */
	protected static function orderLine( WC_Order $order, string $slot ): WC_Order_Item_Product {
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof WC_Order_Item_Product && $slot === $item->get_meta( Options::ORDER_SLOT ) ) {
				return $item;
			}
		}
		self::fail( 'No ' . $slot . ' line on the order.' );
	}

	/**
	 * Add the usual build through the Store API, and hold the add to its 201.
	 *
	 * @param array<string, mixed> $build    Fields of `cbuild` beside the usual picks, as assembly or replace.
	 * @param int                  $quantity How many, or 0 to send none and take the Store API's one.
	 * @param string               $why      What the add says, where it is not plain.
	 */
	protected function addBuild( array $build = array(), int $quantity = 0, string $why = '' ): WP_REST_Response {
		$body = array( 'id' => $this->kit );
		if ( 0 < $quantity ) {
			$body['quantity'] = $quantity;
		}
		$body['cbuild'] = array( 'picks' => $this->picks() ) + $build;
		$response       = $this->store( $body );
		self::assertSame( 201, $response->get_status(), ( '' === $why ? '' : $why . ': ' ) . wp_json_encode( $response->get_data() ) );
		return $response;
	}

	/**
	 * Add the usual build through the Store API, and give its new kit line's key (the 1.13.0 audit's T1-20: two classes
	 * wrote it).
	 *
	 * @param array<string, mixed> $build    The build's other fields, such as `assembly`.
	 * @param int                  $quantity How many.
	 */
	protected function kitLine( array $build = array(), int $quantity = 1 ): string {
		$before = array_keys( WC()->cart->get_cart() );
		$this->addBuild( $build, $quantity );
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( isset( $item[ Options::CART_BUILD ] ) && ! in_array( $key, $before, true ) ) {
				return $key;
			}
		}
		self::fail( 'no kit line was added' );
	}

	/**
	 * Tax at 10 % in the shop's own country and 20 % in another, France or Germany.
	 *
	 * @return string The other country.
	 */
	protected static function taxRates(): string {
		$base   = WC()->countries->get_base_country();
		$abroad = 'FR' === $base ? 'DE' : 'FR';
		foreach ( array( $base => '10.0000', $abroad => '20.0000' ) as $country => $rate ) {
			\WC_Tax::_insert_tax_rate(
				array(
					'tax_rate_country' => $country,
					'tax_rate'         => $rate,
					'tax_rate_name'    => 'Tax ' . $country,
					'tax_rate_class'   => '',
				)
			);
		}
		return $abroad;
	}

	/**
	 * A published product that is no part, to sit in the cart beside a build.
	 *
	 * @param string $name  Its name.
	 * @param string $price Its price.
	 */
	protected static function looseProduct( string $name, string $price ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_regular_price( $price );
		$product->save();
		return $product->get_id();
	}

	/**
	 * Add a build of these picks through the Store API, and hold it to the refusal of a build: a 400 under the plugin's
	 * code.
	 *
	 * @param array<string, int> $picks The picks.
	 * @return array<string, mixed> The refusal's body.
	 */
	protected function refusedBuild( array $picks ): array {
		$response = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $picks ),
			)
		);
		self::assertSame( 400, $response->get_status() );
		$data = $response->get_data();
		self::assertSame( 'cbuild_build_refused', $data['code'] );
		return $data;
	}

	/**
	 * Add through WooCommerce's own form, as a page with no script does.
	 *
	 * @param mixed $build    The field `cbuild`, or null for none.
	 * @param int   $quantity The field `quantity`.
	 */
	protected function form( mixed $build, int $quantity = 1 ): void {
		$_REQUEST['add-to-cart'] = (string) $this->kit;
		$_REQUEST['quantity']    = (string) $quantity;
		$_POST['quantity']       = (string) $quantity;
		if ( null !== $build ) {
			$_POST['cbuild'] = wp_slash( $build );
		}
		WC_Form_Handler::add_to_cart_action();
	}

	/**
	 * The cart's lines as the plugin's keys tell them: each kit's line with its build, and its parts by slot.
	 *
	 * @return list<array{key: string, build: Build, quantity: int, price: string, parts: array<string, array{int, int}>}>
	 */
	protected static function builds(): array {
		$cart   = WC()->cart->get_cart();
		$builds = array();
		foreach ( $cart as $key => $item ) {
			$build = Build::read( $item[ Options::CART_BUILD ] ?? null );
			if ( null === $build ) {
				continue;
			}
			$parts = array();
			foreach ( $item[ Options::CART_CHILDREN ] ?? array() as $child ) {
				self::assertSame( $key, $cart[ $child ][ Options::CART_PARENT ], 'each part names its kit' );
				$parts[ $cart[ $child ][ Options::CART_SLOT ] ] = array( $cart[ $child ]['product_id'], $cart[ $child ]['quantity'] );
			}
			$builds[] = array(
				'key'      => $key,
				'build'    => $build,
				'quantity' => $item['quantity'],
				'price'    => $item['data']->get_price(),
				'parts'    => $parts,
			);
		}
		return $builds;
	}

	/**
	 * The error notices waiting, as text.
	 *
	 * @return list<string>
	 */
	protected static function errors(): array {
		return array_map( static fn( array $notice ): string => wp_strip_all_tags( $notice['notice'] ), wc_get_notices( 'error' ) );
	}
}
