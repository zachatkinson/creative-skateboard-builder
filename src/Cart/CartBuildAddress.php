<?php
/**
 * Where a link from a build in the cart opens its builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\KitAddress;
use CreativeBranding\SkateboardBuilder\Service\Build;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The address a cart's link opens a build at: its picks and assembly at a step, taking that build's place in the cart
 * as the add there is made (D-157, D-1217). Edit build opens the review and Choose risers the risers step; each wrote
 * the link itself (the 1.14.0 whole read's SRV-5). A class of its own, as `KitLineEntries` was an earlier release's
 * (D-1351).
 *
 * @since 1.14.0
 */
final class CartBuildAddress {

	/**
	 * The address.
	 *
	 * @since 1.14.0
	 *
	 * @param Build               $build   The build in the cart.
	 * @param Kit                 $kit     Its kit.
	 * @param BuilderAddress|null $address Where each kit's builder is, or none.
	 * @param string              $step    The step it opens at: a slot's key, or `BuildLink::REVIEW`.
	 */
	public static function at( Build $build, Kit $kit, ?BuilderAddress $address, string $step ): string {
		// `BuildLink::address()` is the one writer of a build link's address (FRT-201, RR-F-2).
		return ( new BuildLink( $build->picks, null, $step, $build->assembly, replace: $build->id, cart: true ) )->address( KitAddress::of( $address, $build->kit, $kit ), $kit->slots );
	}
}
