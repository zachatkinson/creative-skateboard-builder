<?php
/**
 * What the Store API says of a cart line under the plugin's namespace.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Front\Words\LineWords;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives the Store API's cart items what each is of a build, under the plugin's namespace in `extensions`, for the
 * Cart and Checkout blocks to group a build by, and a part's parent line from WooCommerce 11.3.0 (the 1.6.0 audit's
 * S4-4 and S2-26, D-1217). The fields are `fields()`.
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `ShowHooks`.
 */
final class CartLineExtension {

	/**
	 * The plugin's namespace in the Store API's `extensions`, for WooCommerce's line filters, and the blocks'
	 * integration's name.
	 *
	 * @since 1.7.0 From 0.5.0, `ShowHooks::SPACE`.
	 */
	public const SPACE = 'creative-skateboard-builder';

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param BuildLine $line What a line is of a build.
	 */
	public function __construct( private BuildLine $line ) {}

	/**
	 * Every field the Store API gives of a cart item under the plugin's namespace in `extensions`: not stored, so
	 * here and not in `Options` (C-110).
	 *
	 * @since 1.7.0 From 0.5.0, `Options::cartItemFields()`.
	 * @api tools/api-surface.php calls it by name for the API snapshot.
	 *
	 * @return list<string>
	 */
	public static function fields(): array {
		return array( 'role', 'build', 'parent', 'slot', 'name', 'removed' );
	}

	/**
	 * Give the Store API's cart items the build's keys, under the plugin's namespace.
	 *
	 * @since 1.7.0
	 *
	 * @param callable $data The callback that answers for a line, `extension()` as the hooks class reaches it.
	 */
	public static function extend( callable $data ): void {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'cart-item',
				'namespace'       => self::SPACE,
				'data_callback'   => $data,
				'schema_callback' => array( self::class, 'schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * What the Store API says of a line under the plugin's namespace.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $item The cart item.
	 * @return array{role: string, build: string, parent: string, slot: string, name: string, removed: string}
	 */
	public function extension( mixed $item = null ): array {
		$told    = is_array( $item ) ? $this->line->told( $item ) : null;
		$product = is_array( $item ) ? ( $item['data'] ?? null ) : null;
		if ( null === $told ) {
			return array(
				'role'    => '',
				'build'   => '',
				'parent'  => '',
				'slot'    => '',
				'name'    => '',
				'removed' => '',
			);
		}
		$part = Options::ROLE_PART === $told['role'];
		return array(
			'role'    => $told['role'],
			'build'   => $told['build'],
			'parent'  => $told['parent'],
			'slot'    => $told['slot'],
			'name'    => $part && $product instanceof WC_Product ? wp_kses_post( LineWords::named( esc_html( $told['label'] ), $product->get_title() ) ) : '',
			// What the Cart block says once for the build, in place of a notice for each part: the kit's line, which the
			// shopper removed, gets none of WooCommerce's, and its parts each had one (Cowork's recheck, N5; D-182).
			/* translators: %s: the kit's name, such as Street complete. */
			'removed' => $part && '' !== $told['kit'] ? sprintf( __( '%s was removed from your cart.', 'creative-skateboard-builder' ), $told['kit'] ) : '',
		);
	}

	/**
	 * The schema of what `extension()` gives: each of `fields()`, described.
	 *
	 * @since 1.7.0 From 0.5.0, `ShowHooks::schema()`.
	 *
	 * @return array<string, array{description: string, type: string, context: list<string>, readonly: bool}>
	 */
	public static function schema(): array {
		$described = array(
			'role'    => __( 'The line\'s part in a build: kit, part, or empty for a line of no build.', 'creative-skateboard-builder' ),
			'build'   => __( 'The build\'s identifier.', 'creative-skateboard-builder' ),
			'parent'  => __( 'For a part, its kit\'s cart item key.', 'creative-skateboard-builder' ),
			'slot'    => __( 'For a part, the key of the slot it fills.', 'creative-skateboard-builder' ),
			'name'    => __( 'For a part, its name with its slot\'s label.', 'creative-skateboard-builder' ),
			'removed' => __( 'For a part, what the cart says when its build is removed.', 'creative-skateboard-builder' ),
		);
		$schema    = array();
		foreach ( self::fields() as $key ) {
			$schema[ $key ] = array(
				'description' => $described[ $key ] ?? '',
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			);
		}
		return $schema;
	}

	/**
	 * A Store API cart item's parent line, from WooCommerce 11.3.0: a part's is its kit's line. Any other line is
	 * given back as it came. WooCommerce itself drops a key that names no line in the cart.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $key  The parent's cart key so far.
	 * @param mixed $item The cart item.
	 */
	public static function parent( mixed $key, mixed $item = null ): mixed {
		$kit = is_array( $item ) ? ( $item[ Options::CART_PARENT ] ?? null ) : null;
		return is_string( $kit ) && '' !== $kit ? $kit : $key;
	}
}
