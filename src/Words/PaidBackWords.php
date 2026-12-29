<?php
/**
 * What staff are told of a refused graphic's deck paid back by hand.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PayBackRefusal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a refusal stands once marked paid back, the order's note, and why a mark
 * was not taken (#330, #331, D-3176, D-3252). On a class of its own, as `ReviewWords` is 1.10.0's (D-1351).
 *
 * @since 1.11.0
 */
final class PaidBackWords {

	/**
	 * Where a refusal stands once marked paid back.
	 *
	 * @since 1.11.0
	 *
	 * @param string $day The day it was marked, as the shop writes a date.
	 */
	public static function state( string $day ): string {
		/* translators: %s: the day staff marked the deck paid back, as the shop writes a date. */
		return sprintf( __( 'Refused. Paid back on %s.', 'creative-skateboard-builder' ), $day );
	}

	/**
	 * The order's note for staff once it is marked.
	 *
	 * @since 1.11.0
	 */
	public static function note(): string {
		return __( 'The shopper was paid back for the deck by hand, and its refund is recorded.', 'creative-skateboard-builder' );
	}

	/**
	 * The order's note for staff where WooCommerce didn't record the refund: with what it said, or without where it said
	 * nothing, as where the order or its line was gone meanwhile, not an empty "It said:" (the 1.11.0 release audit's
	 * A-11, D-3551).
	 *
	 * @since 1.11.0
	 *
	 * @param string $said What WooCommerce said, or empty.
	 */
	public static function failed( string $said ): string {
		$failed = __( 'WooCommerce couldn\'t record the deck\'s refund, so it isn\'t marked as paid back.', 'creative-skateboard-builder' );
		if ( '' === $said ) {
			return $failed;
		}
		/* translators: %s: what WooCommerce said. */
		return ListWords::sentences( $failed, sprintf( __( 'It said: %s', 'creative-skateboard-builder' ), $said ) );
	}

	/**
	 * The notice once it is marked: that WooCommerce emails the shopper the refund, where the shop sends that email, as
	 * the box's other notices say theirs (the 1.11.0 release audit's A-13, D-3557).
	 *
	 * @since 1.11.0
	 *
	 * @param bool $emailed Whether WooCommerce's refunded order email is on.
	 */
	public static function done( bool $emailed ): string {
		return $emailed
			? __( 'Marked as paid back. The deck\'s refund is recorded in WooCommerce, and the shopper is emailed.', 'creative-skateboard-builder' )
			: __( 'Marked as paid back. The deck\'s refund is recorded in WooCommerce.', 'creative-skateboard-builder' );
	}

	/**
	 * The box's confirmation beside Mark as paid back, which the press needs (D-3295).
	 *
	 * @since 1.11.0
	 */
	public static function confirm(): string {
		return __( 'I have paid the shopper back for this deck.', 'creative-skateboard-builder' );
	}

	/**
	 * Why a mark was not taken.
	 *
	 * @since 1.11.0
	 *
	 * @param PayBackRefusal $refusal Why.
	 */
	public static function refused( PayBackRefusal $refusal ): string {
		return match ( $refusal ) {
			PayBackRefusal::Missing     => __( 'This deck isn\'t one the shop pays back by hand. Reload the order to see where it stands.', 'creative-skateboard-builder' ),
			PayBackRefusal::Paid        => __( 'This deck was marked as paid back already. Reload the order to see when.', 'creative-skateboard-builder' ),
			PayBackRefusal::Busy        => __( 'This deck is being marked or decided in another window. Reload the order in a moment to see how it went.', 'creative-skateboard-builder' ),
			PayBackRefusal::NotRecorded => __( 'WooCommerce couldn\'t record the deck\'s refund, so it isn\'t marked as paid back. Check the order\'s notes, then try again.', 'creative-skateboard-builder' ),
			/* translators: "Mark as paid back" is the button beside this box; word it as the button is. */
			PayBackRefusal::Unconfirmed => __( 'Tick the box to say you have paid the shopper back, then press Mark as paid back.', 'creative-skateboard-builder' ),
		};
	}
}
