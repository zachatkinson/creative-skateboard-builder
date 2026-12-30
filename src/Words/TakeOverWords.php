<?php
/**
 * What is said where a complete takes over the deck bought alone.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #415 (D-4077): a complete added with the graphic of a deck already in the cart on its own takes that deck's line
 * over (D-3810), and says so: with the script in the builder's status as the add is done, without it in the shop's
 * notices by the plain form's add (#432, D-4238).
 *
 * @since 1.14.0
 */
final class TakeOverWords {

	/**
	 * The cart's notice.
	 *
	 * @since 1.14.0
	 */
	public static function notice(): string {
		return __( 'The deck already in your cart is now part of this build.', 'creative-skateboard-builder' );
	}

	/**
	 * The cart's notice for an add that took lines over, or null where it says nothing: a complete's deck line says so,
	 * once; a deck bought alone again is the same deck (#415, D-4077). Decided in `AloneInCart`, which reads the cart,
	 * until the 1.14.0 re-read's RR-F-4.
	 *
	 * @since 1.14.0
	 *
	 * @param list<string> $over  The lines the add took over.
	 * @param bool         $again Whether the line added is a deck bought alone.
	 */
	public static function said( array $over, bool $again ): ?string {
		return array() === $over || $again ? null : self::notice();
	}

	/**
	 * What the builder says, and focuses, once the add is done (D-155): the review's own words for the add, then the
	 * notice, each sentence its own string (the 1.14.0 whole read's SRV-74, D-4077).
	 *
	 * @since 1.14.0
	 *
	 * @param string $added What the review says once an add is done, "The build is in your cart.".
	 */
	public static function added( string $added ): string {
		return ListWords::sentences( $added, self::notice() );
	}
}
