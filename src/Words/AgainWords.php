<?php
/**
 * What Order again says of a build it could not put back.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The lead of the notice WooCommerce's Order again gives where a build from the order can't be bought as it was (spec:
 * Order again). `Cart\AgainHooks` wrote its sentences itself (the 1.13.0 walkthrough's W4-20; the 1.14.0 whole read's
 * SRV-62). A class of its own, as `AgainHooks` is an earlier release's (D-1351).
 *
 * @since 1.14.0
 */
final class AgainWords {

	/**
	 * The lead, by the kit's name where it is known.
	 *
	 * @since 1.14.0
	 *
	 * @param string $kit The kit's name; empty where it is not known.
	 */
	public static function lead( string $kit ): string {
		if ( '' === $kit ) {
			return __( 'A build from that order cannot be bought as it was, so none of it was added. Build it again to order it.', 'creative-skateboard-builder' );
		}
		/* translators: %s: a kit's name, such as Build a complete. */
		return sprintf( __( '%s from that order cannot be bought as it was, so none of it was added. Build it again to order it.', 'creative-skateboard-builder' ), $kit );
	}
}
