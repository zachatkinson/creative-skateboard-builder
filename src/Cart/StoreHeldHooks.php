<?php
/**
 * A build the shop would no longer sell as it is, said in the Store API's cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Cart block's answer to a build that has changed since it was carted (Cowork's 1.7.0 review, F2, #240, D-2007).
 *
 * The Store API checks each line before it runs `woocommerce_check_cart_items`, where `LineHooks` says it for the
 * classic cart, and stops at a part's stock with WooCommerce's own "Please remove it", of a line that has no remove
 * button. The notices that hook adds all become errors of one code, and the Cart block keys its notices by code, so
 * it showed the last alone. This answers the per-line check instead, whose errors WooCommerce reports in place of its
 * stock errors: one error of `cbuild_build_refused`, raised on the first such build's kit line, says every build the
 * shop would no longer sell, in the classic cart's sentences one after another (the kit, Edit build or remove it,
 * each part that changed). A build that came apart is taken out by the first kit's line checked, which says so first,
 * as `cbuild_build_incomplete` where no build is refused. The hook holds no rule: `HeldSentences` decides which line
 * says what, from one look over the cart a request while its lines stay as they are (D-2012), the service judges
 * each build, and `EditedBuild`, given the request's edited build by the wiring, gives the code the edited build's
 * line raises (D-3750).
 *
 * @since 1.8.0
 */
final class StoreHeldHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @since 1.12.0 The edited build, optional as 1.11.0's wiring passes none.
	 *
	 * @param HeldSentences    $said   Decides what a kit's line says, and puts it in words.
	 * @param EditedBuild|null $edited The build the request's page edits, left out of the page drawn (#362, D-3701).
	 */
	public function __construct( private HeldSentences $said, private ?EditedBuild $edited = null ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.8.0
	 */
	public function register(): void {
		// src/StoreApi/Utilities/CartController.php:754 (WooCommerce 11.3.1), in validate_cart_item() after the line's
		// stock checks, from validate_cart_items() (:581), which reports a RouteException in place of every stock
		// error (:595-606), before validate_cart() runs woocommerce_check_cart_items (:531).
		add_action( 'woocommerce_store_api_validate_cart_item', array( $this, 'check' ), 10, 2 );
		// Each REST request looks the cart over afresh: the shop may have changed since the last (D-2012).
		add_filter( 'rest_pre_dispatch', array( $this, 'fresh' ), 10, 1 );
		// src/Blocks/Domain/Services/Hydration.php:211 (WooCommerce 11.3.1): the Store API's answer a page is drawn with,
		// the Mini-Cart's among them (src/Blocks/Utils/BlocksSharedState.php:107), whose errors it draws once (#362).
		add_filter( 'woocommerce_hydration_request_after_callbacks', array( $this, 'drawn' ), 10, 1 );
	}

	/**
	 * A page is drawn with a Store API answer: the refusal of the build the page edits is left out, which the
	 * Mini-Cart would go on showing once Save changes has replaced the build (#362, D-3701).
	 *
	 * @since 1.12.0
	 *
	 * @param mixed $response The answer.
	 */
	public function drawn( mixed $response ): mixed {
		if ( $response instanceof WP_REST_Response ) {
			$response->set_data( EditedBuild::unsaid( $response->get_data() ) );
		}
		return $response;
	}

	/**
	 * A REST request is about to be served: the last look over the cart is forgotten.
	 *
	 * @since 1.8.0
	 *
	 * @param mixed $result What the request is answered with so far, passed on as it is.
	 */
	public function fresh( mixed $result ): mixed {
		$this->said->forget();
		return $result;
	}

	/**
	 * A line of the Store API's cart is checked: on the first kit's line whose build the shop would no longer sell,
	 * every such build is said.
	 *
	 * @since 1.8.0
	 *
	 * @param mixed $product The line's product.
	 * @param mixed $item    The cart item.
	 *
	 * @throws RouteException When a build in the cart cannot be bought as it is.
	 */
	public function check( mixed $product, mixed $item = null ): void {
		unset( $product );
		if ( ! is_array( $item ) || ! isset( $item[ Options::CART_BUILD ] ) || ! is_string( $item['key'] ?? null ) ) {
			return;
		}
		// The build the page edits raises a refusal of its own, which the page drawn leaves out, and the others leave it
		// out of their words (#362, D-3701). The services decide; the hook raises what they give (AP-1, D-3750).
		$own = $this->edited?->raised( $item['key'] );
		if ( null !== $own ) {
			throw new RouteException( esc_html( $own ), '', 409 );
		}
		$held = $this->said->refusal( $item['key'], $this->edited?->edits() ?? '' );
		if ( null === $held ) {
			return;
		}
		$refusal = new RouteException(
			esc_html( $held->code->value ),
			esc_html( $held->message ),
			409,
			array(
				'problems' => $held->problems,
			) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- codes, slot keys and IDs, sent as JSON.
		);
		throw $refusal;
	}
}
