<?php
/**
 * Why a build or a pick cannot go on, as a sentence (S3-8, D-1145).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Service\CartRefusal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Why a build or a pick cannot go on, as a sentence.
 *
 * @since 1.8.0 Replaces `Front\Words\RefusalWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class RefusalWords {

	/**
	 * Why the cart refuses a build for a reason that is not one of the build's own problems, as a sentence.
	 *
	 * @since 0.5.0
	 *
	 * @param CartRefusal $refusal The refusal.
	 */
	public static function refusal( CartRefusal $refusal ): string {
		switch ( $refusal ) {
			case CartRefusal::NoBuild:
				return __( 'Choose the parts for this build first, then add it to the cart.', 'creative-skateboard-builder' );
			case CartRefusal::KitNotFound:
				// Each refusal says what to do next, as `UnavailableWords` does (the 1.14.0 rotation read's ROT-S-18).
				return ListWords::sentences( __( 'This build is no longer sold. Nothing was added to the cart.', 'creative-skateboard-builder' ), __( 'Start another build from the shop.', 'creative-skateboard-builder' ) );
			case CartRefusal::BuildRefused:
				return __( 'This build cannot be sold as it is. Nothing was added to the cart.', 'creative-skateboard-builder' );
			case CartRefusal::NoPrice:
				return ListWords::sentences( __( 'This build cannot be priced at the moment. Nothing was added to the cart.', 'creative-skateboard-builder' ), __( 'Try again in a moment.', 'creative-skateboard-builder' ) );
			case CartRefusal::NotAdded:
				return __( 'One of the parts could not be added, so nothing of the build was. Check the parts and add the build again.', 'creative-skateboard-builder' );
			case CartRefusal::PartLocked:
				return __( 'A part of a build comes in the quantity the build needs. Change the quantity of the build instead.', 'creative-skateboard-builder' );
			case CartRefusal::BuildIncomplete:
				return __( 'A build in your cart had lost one of its parts and was removed. Add the build again.', 'creative-skateboard-builder' );
		}
	}

	/**
	 * What keeps a build from the cart, or a pick from being taken, as a sentence that ends with what to do (S11-8,
	 * D-1793).
	 *
	 * @since 0.4.0
	 *
	 * @param Problem $problem The problem.
	 * @param string  $label   The slot's label, or its key as sent where the kit has no such slot.
	 */
	public static function problem( Problem $problem, string $label ): string {
		switch ( $problem ) {
			case Problem::SlotUnknown:
				/* translators: %s: a slot's key, as the request sent it. */
				return sprintf( __( 'This kit has no slot called "%s". Start the build again.', 'creative-skateboard-builder' ), $label );
			case Problem::SlotEmpty:
				/* translators: %s: a slot's label, such as Trucks. */
				return sprintf( __( '%s: nothing is chosen yet. Choose a part.', 'creative-skateboard-builder' ), $label );
			case Problem::PartNotInSlot:
				/* translators: %s: a slot's label, such as Trucks. */
				return sprintf( __( '%s: the part chosen is not one this kit offers here. Choose another part.', 'creative-skateboard-builder' ), $label );
			case Problem::PartSoldOut:
				/* translators: %s: a slot's label, such as Wheels. */
				return sprintf( __( '%s: the part chosen is sold out. Choose another part.', 'creative-skateboard-builder' ), $label );
			case Problem::PartShort:
				/* translators: %s: a slot's label, such as Trucks. */
				return sprintf( __( '%s: the shop has fewer of the part chosen than a build takes. Choose another part.', 'creative-skateboard-builder' ), $label );
			case Problem::PartBlocked:
				/* translators: %s: a slot's label, such as Trucks. */
				return sprintf( __( '%s: the part chosen does not fit the rest of the build. Choose another part, or change the parts it does not fit.', 'creative-skateboard-builder' ), $label );
		}
	}

	/**
	 * A problem with the part it is about named, where it has one (spec: A step, Sold out: "A preset or link that
	 * holds one names it"). A problem about no part says what `problem()` says.
	 *
	 * @since 0.6.0
	 *
	 * @param Problem $problem The problem.
	 * @param string  $label   The slot's label, such as Wheels.
	 * @param string  $name    The part's name, or empty.
	 */
	public static function named( Problem $problem, string $label, string $name ): string {
		if ( '' === $name ) {
			return self::problem( $problem, $label );
		}
		return match ( $problem ) {
			/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
			Problem::PartSoldOut   => sprintf( __( '%1$s: %2$s is sold out. Choose another part.', 'creative-skateboard-builder' ), $label, $name ),
			/* translators: 1: a slot's label, such as Wheels. 2: a part's name. */
			Problem::PartShort     => sprintf( __( '%1$s: the shop has fewer of %2$s than a build takes. Choose another part.', 'creative-skateboard-builder' ), $label, $name ),
			/* translators: 1: a slot's label, such as Trucks. 2: a part's name. */
			Problem::PartNotInSlot => sprintf( __( '%1$s: %2$s is no longer offered here. Choose another part.', 'creative-skateboard-builder' ), $label, $name ),
			/* translators: 1: a slot's label, such as Trucks. 2: a part's name. */
			Problem::PartBlocked   => sprintf( __( '%1$s: %2$s does not fit the rest of the build. Choose another part, or change the parts it does not fit.', 'creative-skateboard-builder' ), $label, $name ),
			default                => self::problem( $problem, $label ),
		};
	}
}
