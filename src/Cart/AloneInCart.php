<?php
/**
 * Whether the cart holds a deck bought alone with a graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #415 (D-4077): a complete added with a graphic takes over the lines of decks bought alone with it (D-3810,
 * `DeckAloneTakeOver`), and the builder says so as the add is done, where the cart holds one. A class of its own, as
 * the classes that shipped before it gain no member (D-1351). Named `AloneHeld` until the 1.14.0 whole read's SRV-66, as
 * "held" in the cart's classes means a build held back. The builder is given `of()` by the container (SRV-86).
 *
 * @since 1.14.0
 */
final class AloneInCart {

	/**
	 * Whether the cart holds a deck bought alone with the graphic.
	 *
	 * @since 1.14.0
	 *
	 * @param string $token The graphic's token.
	 */
	public static function of( string $token ): bool {
		return array() !== self::lines( $token, '' );
	}

	/**
	 * The cart's lines of decks bought alone with the graphic, but the one named: what `of()` announces and what
	 * `DeckAloneTakeOver` takes over, read in one place (the 1.14.0 whole read's SRV-6).
	 *
	 * @since 1.14.0
	 *
	 * @param string $token  The graphic's token.
	 * @param string $except The line to leave, or ''.
	 * @return list<string>
	 */
	public static function lines( string $token, string $except ): array {
		$alone = array();
		foreach ( ShopCart::items() as $at => $line ) {
			if ( (string) $at !== $except && AloneLine::graphic( $line )?->token === $token ) {
				$alone[] = (string) $at;
			}
		}
		return $alone;
	}

	/**
	 * Whether an add that took lines over says so in the shop's notices: a complete's deck line does, once; a deck
	 * bought alone again is the same deck, and says nothing (#415, D-4077). `DeckAloneHooks::added()` decided it
	 * itself (the 1.14.0 whole read's SRV-65).
	 *
	 * @since 1.14.0
	 *
	 * @param list<string>     $over  The lines the add took over.
	 * @param GraphicLine|null $alone The added line's graphic where it is a deck bought alone, or null.
	 */
	public static function told( array $over, ?GraphicLine $alone ): bool {
		return array() !== $over && null === $alone;
	}
}
