<?php
/**
 * The lines of decks bought alone that a deck's line with the same graphic takes over.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The takeover (#374, D-3810): the cart never holds a graphic printed twice, so a complete's deck line added with a
 * graphic, or a deck added alone again with it, takes the place of the lines bought alone with the same graphic. It
 * reads the cart's lines to choose what goes, which changes for other reasons than judging an add, so it left
 * `DeckAloneAnswer` (the 1.13.0 release audit's SRV-7, D-3872).
 *
 * @since 1.13.0
 */
final class DeckAloneTakeOver {

	/**
	 * The lines of decks bought alone that a line just added with a graphic takes over: those with the same graphic and
	 * no build, but the line itself. The line is a complete's deck line, or a deck alone again, which WooCommerce may
	 * have added to the earlier line itself (the M23 audit's F7, D-4016).
	 *
	 * @since 1.13.0
	 *
	 * @param string $key  The line just added.
	 * @param mixed  $item Its data.
	 * @return list<string>
	 */
	public static function over( string $key, mixed $item ): array {
		$item  = Cast::map( $item );
		$token = SlotKey::DECK === ( $item[ Options::CART_SLOT ] ?? null ) ? GraphicLine::read( $item[ GraphicLineKeys::CART ] ?? null )?->token : AloneLine::graphic( $item )?->token;
		return null === $token ? array() : self::alone( $token, $key );
	}

	/**
	 * The lines a deck added alone again with the same graphic replaces, so the cart holds it once, one deck: WooCommerce
	 * would otherwise add one to that line's quantity.
	 *
	 * @since 1.13.0
	 *
	 * @param GraphicLine $line What the deck just judged carries.
	 * @return list<string>
	 */
	public static function again( GraphicLine $line ): array {
		return self::alone( $line->token, '' );
	}

	/**
	 * The cart's lines of decks bought alone with the graphic, but the one named.
	 *
	 * @param string $token  The graphic's token.
	 * @param string $except The line to leave.
	 * @return list<string>
	 */
	private static function alone( string $token, string $except ): array {
		$alone = array();
		foreach ( ShopCart::items() as $at => $line ) {
			if ( (string) $at !== $except && AloneLine::graphic( $line )?->token === $token ) {
				$alone[] = (string) $at;
			}
		}
		return $alone;
	}
}
