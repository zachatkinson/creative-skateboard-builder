<?php
/**
 * A kit's line's assembly and its Edit build link.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;
use CreativeBranding\SkateboardBuilder\Words\BuildCountWords;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit's line's item data: what it charges for assembly, and Edit build, which opens its builder at the review with
 * the build in its address and the build it replaces, so that the add there takes this one's place (spec: Review and
 * add to cart; D-157; the 1.6.0 audit's S4-4 and S4-15, D-1217). It places both entries for each cart that prints
 * them, so it is named for the line's data, not for the link alone (the cohesion review's C-75). What it adds is
 * KitLineEntries', from the product's name and price this reads through WooCommerce (TEST-1, D-2141), and from 1.13.0
 * the build's place among its kit's builds, "1 of 2", which it adds itself from the cart's lines (#388, D-3845).
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `ShowHooks`.
 */
final class KitLineData {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): Kits     $kits    The shop's kits.
	 * @param BuilderAddress|null $address Where each kit's builder is; none in a copy an earlier release's container
	 *                                     built, which asks `BuilderUrl::of()` as 1.1.0 did (D-208).
	 */
	public function __construct( private Closure $kits, private ?BuilderAddress $address = null ) {}

	/**
	 * A kit's line's item data with its assembly and Edit build. The Cart and Checkout blocks and the Mini-Cart print
	 * a line's item data through `sanitizeHTML`, which keeps a link (WooCommerce 11.3.0, assets/client/blocks/cart.js
	 * and mini-cart-contents.js), as a classic cart does through `wp_kses_post` (templates/cart/cart-item-data.php:24).
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed>        $data The line's item data so far.
	 * @param array<mixed, mixed> $item The cart item.
	 * @return array<mixed>
	 */
	public function entries( array $data, array $item ): array {
		$line    = $item['data'] ?? null;
		$product = $line instanceof WC_Product ? $line : null;
		return KitLineEntries::of( self::placed( $data, $item ), $item, ( $this->kits )(), $this->address, (string) $product?->get_name(), (float) $product?->get_price() > 0, null === $product ? '' : (string) ShopCart::held()?->get_product_price( $product ) );
	}

	/**
	 * The line's item data with the build's place among its kit's builds in the cart, where it holds more than one,
	 * so a held build's notice and its line say the same "1 of 2" (Cowork's 1.12.0 review, #388, D-3845).
	 *
	 * @param array<mixed>        $data The line's item data so far.
	 * @param array<mixed, mixed> $item The cart item.
	 * @return array<mixed>
	 */
	private static function placed( array $data, array $item ): array {
		$kits           = BuildCount::items( ShopCart::items() );
		$key            = is_string( $item['key'] ?? null ) ? $item['key'] : '';
		[ $place, $of ] = BuildCount::of( $kits, $key );
		if ( $of < 2 ) {
			return $data;
		}
		$data[] = array(
			'key'     => __( 'Build', 'creative-skateboard-builder' ),
			'value'   => BuildCountWords::place( $place, $of ),
			'raw_key' => 'cbuild_build_place',
		);
		return $data;
	}
}
