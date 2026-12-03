<?php
/**
 * Where a kit's builder is, whichever release's container built the caller.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The builder's address for a kit, with no build in it: where its Build tab chose (`BuilderAddress`, 1.2.0), or, in a
 * copy an earlier release's container built, which holds no address, `BuilderUrl::of()`, as 1.1.0 had it (D-208).
 * The one place that fallback is written (the cohesion review's C-82): My builds' Open, the start button, the kit's
 * page, the cart's Edit build and the state route's links each ask here. A class of its own, as 1.6.0's
 * `BuilderAddress`, which a request that began on 1.6.0 can hold, has no such method (D-1352).
 *
 * @since 1.7.0
 */
final class KitAddress {

	/**
	 * The builder's address for a kit.
	 *
	 * @since 1.7.0
	 *
	 * @param BuilderAddress|null $address Where each kit's builder is, or null in a copy an earlier release's container
	 *                                     built.
	 * @param int                 $kit     The kit product's ID.
	 * @param Kit|null            $read    The kit, where the caller has read it already.
	 */
	public static function of( ?BuilderAddress $address, int $kit, ?Kit $read = null ): string {
		return null === $address ? BuilderUrl::of( $kit ) : $address->of( $kit, $read );
	}
}
