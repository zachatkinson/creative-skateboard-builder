<?php
/**
 * Why a build with the shopper's own graphic can't go to the cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * A build whose deck holds the shopper's own graphic goes to the cart only placed on a deck that takes it, sharp enough
 * to print, and with both confirmations, and from 1.11.0 a third in the soft band (spec: Proof, rights, approval and the
 * print file (A3); D-2204, D-3171). Each case is
 * the code the cart is refused with.
 *
 * @since 1.10.0
 */
enum OrderRefusal: string {

	/**
	 * The graphic is not on the deck the build has: that deck takes none, or the graphic is gone.
	 */
	case NotOnDeck = 'cbuild_graphic_not_on_deck';

	/**
	 * Under the shop's floor at its placed size: 150 DPI until 1.11.0 (D-3171).
	 */
	case TooSoft = 'cbuild_graphic_too_soft';

	/**
	 * The proof is not confirmed as checked, or the shopper's right to print it is not, or from 1.11.0 a graphic in
	 * the soft band is not confirmed as wanted printed as it is.
	 */
	case Unconfirmed = 'cbuild_graphic_unconfirmed';

	/**
	 * Why a graphic can't be ordered, or null where it can.
	 *
	 * @since 1.10.0
	 *
	 * @param PlacedArt|null $placed The graphic as placed on the build's deck, or null where it is not.
	 * @param bool           $proof  Whether the shopper confirmed they checked the proof.
	 * @param bool           $rights Whether they confirmed they own the graphic or may print it.
	 * @param bool           $soft   From 1.11.0, whether they confirmed that a graphic that may print a little soft is
	 *                               to be printed as it is (#323, D-3171). Read only in the soft band; true unless given.
	 */
	public static function of( ?PlacedArt $placed, bool $proof, bool $rights, bool $soft = true ): ?self {
		return match ( true ) {
			null === $placed                                           => self::NotOnDeck,
			! $placed->band->orderable()                               => self::TooSoft,
			! $proof || ! $rights                                      => self::Unconfirmed,
			PrintBand::Soft === $placed->band && ! $soft               => self::Unconfirmed,
			default                                                    => null,
		};
	}
}
