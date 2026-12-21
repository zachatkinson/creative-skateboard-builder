<?php
/**
 * Why a deck that takes the shopper's graphic can't go to the cart without it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Kit\PostId;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Service\ArtRequired;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Support\AddedPart;
use CreativeBranding\SkateboardBuilder\Support\KitType;
use CreativeBranding\SkateboardBuilder\Words\ArtRequiredWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rule `ArtRequiredHooks` asks for (#373, D-3808), as `GraphicCartAnswer` is the build's: the build read from the
 * Store API's line or the plain form, and the deck added on its own let through only with the graphic
 * `DeckAloneHooks` judged for it (#374, D-3810).
 *
 * @since 1.13.0
 */
final class ArtRequiredAnswer {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param ArtRequired     $rule     Which decks are sold only with artwork.
	 * @param GraphicCheckout $checkout Knows the graphic placed on a build's deck.
	 * @param DeckAloneLines  $alone    The decks this request judged may go alone, with their graphic.
	 */
	public function __construct( private ArtRequired $rule, private GraphicCheckout $checkout, private DeckAloneLines $alone ) {}

	/**
	 * Why the add can't go to the cart, in the shopper's words, or empty.
	 *
	 * @since 1.13.0
	 *
	 * @param int   $product   The product's ID.
	 * @param int   $variation The variation's ID, or 0.
	 * @param mixed $item      The line's data, which the Store API fills before it asks.
	 */
	public function said( int $product, int $variation, mixed $item ): string {
		return KitType::is( $product ) ? $this->complete( $product, $item ) : $this->bare( AddedPart::of( $product, $variation ) );
	}

	/**
	 * Why a complete can't go to the cart, or empty: its deck asks for artwork and none is placed on it.
	 *
	 * @param int   $kit  The kit's ID.
	 * @param mixed $item The line's data.
	 */
	private function complete( int $kit, mixed $item ): string {
		$built = LineRoles::build( $item );
		$picks = null !== $built && $kit === $built->kit ? $built->picks : PostedBuild::picks();
		if ( ! $this->rule->asked( $kit, PostId::of( $picks[ SlotKey::DECK ] ?? null ) ) ) {
			return '';
		}
		return null === $this->checkout->placed( $kit, $picks ) ? ArtRequiredWords::complete() : '';
	}

	/**
	 * Why the deck can't go to the cart on its own, or empty: from #374 it goes with the graphic `DeckAloneHooks`
	 * judged for it (D-3810).
	 *
	 * @param int $part The product's or variation's ID.
	 */
	private function bare( int $part ): string {
		return null === $this->alone->of( $part ) && $this->rule->bare( $part ) ? ArtRequiredWords::bare() : '';
	}
}
