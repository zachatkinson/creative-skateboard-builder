<?php
/**
 * A kit's line's assembly, its Edit build link and the engine's warnings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\CartWarnings;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit's line's item data: what it charges for assembly, and Edit build, which opens its builder at the review with
 * the build in its address and the build it replaces, so that the add there takes this one's place (spec: Review and
 * add to cart; D-157; the 1.6.0 audit's S4-4 and S4-15, D-1217). It places both entries for each cart that prints
 * them, so it is named for the line's data, not for the link alone (the cohesion review's C-75). What it adds is
 * BuildLineEntries', from the product's name and price this reads through WooCommerce (TEST-1, D-2141). Where the cart
 * holds more than one build of the kit, the name Edit build is said by has the build's place among them, "Complete
 * skateboard (1 of 2)", as the line's own name has (#412, D-4083). From 1.13.0 to its replacement in 1.14.0, the line
 * said the place in an entry of its own, "Build: 1 of 2" (#388, D-3845). From 1.14.0 the line also carries what the engine
 * warns of, as the step and the review say it, with Choose risers where the wheels need them (`KitLineFits`, #410,
 * D-4095).
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `ShowHooks`.
 */
final class KitLineData {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): Kits                $kits    The shop's kits.
	 * @param BuilderAddress|null            $address Where each kit's builder is; none in a copy an earlier release's
	 *                                                container built, which asks `BuilderUrl::of()` as 1.1.0 did (D-208).
	 * @param (Closure(): CartWarnings)|null $builds  The cart's builds, for the engine's warnings on the line (1.14.0,
	 *                                             #410); none in a copy an earlier release's container built.
	 */
	public function __construct( private Closure $kits, private ?BuilderAddress $address = null, private ?Closure $builds = null ) {}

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
		$name    = KitPlace::named( (string) $product?->get_name(), $item );
		$build   = LineRoles::build( $item );
		$kit     = null === $build ? null : ( $this->kits )()->kit( $build->kit );
		if ( null === $build || null === $kit ) {
			return $data;
		}
		// Read once, for the entries and the warnings (the 1.14.0 whole read's SRV-63).
		$entries = BuildLineEntries::of( $data, $build, $kit, $this->address, $name, (float) $product?->get_price() > 0, null === $product ? '' : (string) ShopCart::held()?->get_product_price( $product ) );
		if ( null === $this->builds ) {
			return $entries;
		}
		// What the engine warns of, as the step and the review say it (#410, D-4095).
		return array_merge( $entries, KitLineFits::of( $build, $kit, $this->address, $name, ( $this->builds )()->of( $build ) ) );
	}
}
