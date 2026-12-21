<?php
/**
 * Whether a deck added alone may go with the shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\SameOrigin;
use CreativeBranding\SkateboardBuilder\Service\ArtRequired;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicSoftKey;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The judging `DeckAloneHooks` asks for (#374, D-3810), as `GraphicCartAnswer` is the build's: the add's kit and
 * confirmations read from the plain form or the Store API's request, judged by the complete's own rule
 * (`GraphicCheckout::placed()` with the deck as the only pick, then `refusal()`), and the lines a complete's deck
 * line takes over.
 *
 * @since 1.13.0
 */
final class DeckAloneAnswer {

	/**
	 * The add's key under `cbuild` that names the kit whose graphic the deck carries.
	 *
	 * @since 1.13.0
	 */
	public const string ALONE = 'alone';

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param ArtRequired     $rule     Which kits offer a deck the shopper's artwork.
	 * @param GraphicCheckout $checkout Judges the graphic placed on a deck, and makes its line.
	 */
	public function __construct( private ArtRequired $rule, private GraphicCheckout $checkout ) {}

	/**
	 * The plain form's add: its ticks count only from the shop's own pages, as a build's do (SEC-9, D-2838).
	 *
	 * @since 1.13.0
	 *
	 * @param int $part The deck's product or variation ID.
	 */
	public function form( int $part ): GraphicLine|OrderRefusal|null {
		$sent = PostedBuild::sent();
		return $this->store( $part, SameOrigin::is() ? $sent : self::unticked( $sent ) );
	}

	/**
	 * The graphic's line for a deck added alone, why it may not go, or null for an add that is not one: no kit named,
	 * a kit that offers this deck no graphic, or no graphic placed on it, which artwork required refuses (D-3808).
	 *
	 * @since 1.13.0
	 *
	 * @param int   $part The deck's product or variation ID.
	 * @param mixed $sent The add's `cbuild`.
	 */
	public function store( int $part, mixed $sent ): GraphicLine|OrderRefusal|null {
		$sent = Cast::map( $sent );
		$kit  = Cast::int( $sent[ self::ALONE ] ?? null );
		if ( ! in_array( $kit, $this->rule->kits( $part ), true ) ) {
			return null;
		}
		$placed = $this->checkout->placed( $kit, array( SlotKey::DECK => $part ) );
		if ( null === $placed ) {
			return null;
		}
		return $this->checkout->refusal( $placed, $part, Cast::bool( $sent[ GraphicLineKeys::PROOF ] ?? null ), Cast::bool( $sent[ GraphicLineKeys::RIGHTS ] ?? null ), Cast::bool( $sent[ GraphicSoftKey::SOFT ] ?? null ) ) ?? $this->checkout->line( $placed );
	}

	/**
	 * The lines of decks bought alone that a complete's deck line, just added with a graphic, takes over: those with
	 * the same graphic and no build.
	 *
	 * @since 1.13.0
	 *
	 * @param string $key  The line just added.
	 * @param mixed  $item Its data.
	 * @return list<string>
	 */
	public static function over( string $key, mixed $item ): array {
		$item  = Cast::map( $item );
		$token = SlotKey::DECK === ( $item[ Options::CART_SLOT ] ?? null ) ? GraphicLine::read( $item[ GraphicLineKeys::CART ] ?? null )?->token : null;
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
			if ( (string) $at !== $except && ! isset( $line[ Options::CART_SLOT ] ) && GraphicLine::read( $line[ GraphicLineKeys::CART ] ?? null )?->token === $token ) {
				$alone[] = (string) $at;
			}
		}
		return $alone;
	}

	/**
	 * The add sent with no confirmation, as a form another site posts is read.
	 *
	 * @param mixed $sent The add's `cbuild`.
	 * @return array<string, mixed>
	 */
	private static function unticked( mixed $sent ): array {
		$sent = Cast::map( $sent );
		unset( $sent[ GraphicLineKeys::PROOF ], $sent[ GraphicLineKeys::RIGHTS ], $sent[ GraphicSoftKey::SOFT ] );
		return $sent;
	}
}
