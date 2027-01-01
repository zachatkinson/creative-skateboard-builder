<?php
/**
 * What a shopper is told of their graphic's proof, its confirmations and a one-off deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The proof's lines and each refusal of a build with the shopper's own graphic, in plain words that say what to do
 * (spec: Proof, rights, approval and the print file (A3); D-2202 to D-2204).
 *
 * @since 1.10.0
 */
final class ProofWords {

	/**
	 * The one-off deck's returns notice, said at the review and on the deck's cart line before checkout (D-2202).
	 *
	 * @since 1.10.0
	 */
	public static function returns(): string {
		return __( 'A one-off deck can\'t be returned unless it arrives faulty.', 'creative-skateboard-builder' );
	}

	/**
	 * The name of the shopper's own graphic on a build after the review: the deck's cart line's label, and the alt text
	 * of the graphic's picture in the cart and on the order (D-2205, D-2815).
	 *
	 * @since 1.10.0
	 */
	public static function own(): string {
		return __( 'Your own graphic', 'creative-skateboard-builder' );
	}

	/**
	 * What the deck's cart line says of the graphic on it before checkout: that it is printed once the shop approves
	 * it, the returns notice (D-2202) and, from the 1.10.0 audit's ALL-S-1, the days it adds, as the proof said them and
	 * the order's line will (D-2904).
	 *
	 * @since 1.10.0
	 *
	 * @param int $days The days a one-off deck adds; none said where it adds none.
	 */
	public static function line( int $days ): string {
		return self::adding(
			sprintf(
				/* translators: %s: the returns notice, "A one-off deck can't be returned unless it arrives faulty." */
				__( 'Printed once the shop approves it. %s', 'creative-skateboard-builder' ),
				self::returns()
			),
			$days
		);
	}

	/**
	 * What the deck's order line says of the graphic on it, on the order's own page and in its emails (D-2817): where
	 * its review stands, the returns notice and the days it adds. A refused one says only that it isn't printed, and what
	 * became of the deck's price.
	 *
	 * @since 1.10.0
	 *
	 * @param ReviewState $state    Where staff's review stands.
	 * @param bool        $refunded Whether a refusal refunded the deck: not on an order not paid (D-2692).
	 * @param int         $days     The days a one-off deck adds.
	 * @param bool        $byHand   Whether a refusal's refund is the shop's to pay back by hand, as the payment method
	 *                              can't send it (D-2826, walkthrough D-7, D-3133).
	 * @param bool        $paidBack Whether staff marked it paid back, when its refund is recorded (#331, D-3252).
	 * @param bool        $paid     From 1.11.0, whether the order is paid: an approved deck on one not paid goes to print
	 *                              once it is (D-3291).
	 * @param bool        $assembled From 1.12.0, whether the deck's build is assembled: a refused deck then says the board
	 *                              waits for it, as the refused email does (the 1.12.0 walkthrough, defect 5, D-3732).
	 */
	public static function ordered( ReviewState $state, bool $refunded, int $days, bool $byHand = false, bool $paidBack = false, bool $paid = true, bool $assembled = false ): string {
		if ( ReviewState::Refused === $state ) {
			$refusal = match ( true ) {
				$refunded && $byHand && ! $paidBack => __( 'The shop can\'t print it, and will pay you back for the deck.', 'creative-skateboard-builder' ),
				$refunded                           => __( 'The shop can\'t print it, and has refunded the deck.', 'creative-skateboard-builder' ),
				default                             => ListWords::sentences( __( 'The shop can\'t print it. Nothing was taken for the deck, so there is nothing to refund.', 'creative-skateboard-builder' ), RefusedLines::takenOff() ),
			};
			return $assembled ? ListWords::sentences( $refusal, RefusedLines::waits() ) : $refusal;
		}
		if ( ReviewState::Approved === $state ) {
			return ApprovedWords::line( $paid, self::returns(), $days );
		}
		return self::line( $days );
	}

	/**
	 * A sentence of the deck's line, with the days a one-off deck adds after it where it adds any, under the line's label.
	 *
	 * @param string $said The sentence.
	 * @param int    $days The days.
	 */
	private static function adding( string $said, int $days ): string {
		if ( $days < 1 ) {
			return $said;
		}
		// Under the line's label, "Your own graphic", so it doesn't name it again; the proof, with no label, says `lead()`
		// (Cowork's 1.11.0 review, #366, D-3711).
		return ListWords::sentences(
			$said,
			sprintf(
				/* translators: %s: the days a deck with the shopper's own graphic adds, such as 21. Said after the label "Your own graphic". */
				_n( 'The graphic adds %s day, for the shop to check it and print the deck.', 'The graphic adds %s days, for the shop to check it and print the deck.', $days, 'creative-skateboard-builder' ),
				PlainNumber::of( $days )
			)
		);
	}

	/**
	 * The days a one-off deck adds, said beside the lead time; empty where it adds none.
	 *
	 * @since 1.10.0
	 *
	 * @param int $days The days.
	 */
	public static function lead( int $days ): string {
		if ( $days < 1 ) {
			return '';
		}
		return sprintf(
			/* translators: %s: the days a deck with the shopper's own graphic adds, such as 21. */
			_n( 'Your own graphic adds %s day, for the shop to check it and print the deck.', 'Your own graphic adds %s days, for the shop to check it and print the deck.', $days, 'creative-skateboard-builder' ),
			PlainNumber::of( $days )
		);
	}

	/**
	 * How white in the graphic prints, as the proof shows it.
	 *
	 * @since 1.10.0
	 *
	 * @param bool $white Whether white prints white, rather than showing the wood.
	 */
	public static function white( bool $white ): string {
		return $white
			? __( 'White in your graphic prints white.', 'creative-skateboard-builder' )
			: __( 'White in your graphic isn\'t printed, so the wood shows through, as the proof shows.', 'creative-skateboard-builder' );
	}

	/**
	 * Why a build with the shopper's own graphic can't go to the cart, and what to do.
	 *
	 * @since 1.10.0
	 *
	 * @param OrderRefusal $refusal Why.
	 * @param bool         $fit     From 1.12.0, whether Fit to deck would make the graphic sharper, by
	 *                              `Domain\Graphic\FitAdvice::sharpens()`: where it would not, a graphic too soft is told Smaller
	 *                              alone, as the proof under the review's summary says (#364, D-3710). True unless given,
	 *                              as where the placement isn't known, the cart's refusal.
	 */
	public static function refused( OrderRefusal $refusal, bool $fit = true ): string {
		if ( ! $fit && OrderRefusal::TooSoft === $refusal ) {
			// "Smaller" is the editor's button, as in the proof's sentence.
			return __( 'Your graphic is too low in resolution to print at this size. On the deck step, Smaller makes it sharper.', 'creative-skateboard-builder' );
		}
		return match ( $refusal ) {
			OrderRefusal::NotOnDeck   => __( 'Your graphic isn\'t on this deck any more. Place it again on the deck step, or remove it.', 'creative-skateboard-builder' ),
			OrderRefusal::TooSoft     => __( 'Your graphic is too low in resolution to print at this size. On the deck step, Smaller or Fit to deck makes it sharper.', 'creative-skateboard-builder' ),
			OrderRefusal::Unconfirmed => __( 'Tick the box to say you have checked how your graphic prints and that you may print it.', 'creative-skateboard-builder' ),
		};
	}
}
