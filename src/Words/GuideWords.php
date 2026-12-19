<?php
/**
 * The guided start's words (S3-8, D-1145).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Tier;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The guided start's words.
 *
 * Where a shopper skates, the wheels that suit it, and the suggested builds' tiers (S11-4, D-1792).
 *
 * @since 1.8.0 Replaces `Front\Words\GuideWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class GuideWords {

	/**
	 * A riding style as the guided start's question offers it, and as the kit's Wheel guide names its row (#134).
	 *
	 * @since 1.3.0
	 *
	 * @param RidingStyle $style The style.
	 */
	public static function style( RidingStyle $style ): string {
		return match ( $style ) {
			RidingStyle::Street   => _x( 'Street', 'where a shopper skates', 'creative-skateboard-builder' ),
			RidingStyle::Park     => _x( 'Skatepark', 'where a shopper skates', 'creative-skateboard-builder' ),
			RidingStyle::Bowl     => _x( 'Bowl and transition', 'where a shopper skates', 'creative-skateboard-builder' ),
			RidingStyle::Cruising => _x( 'Cruising', 'where a shopper skates', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * Why the guided start's wheels are the sizes they are: where the shopper skates, and the sizes (#134). One
	 * sentence a style, so each language says it whole.
	 *
	 * @since 1.3.0
	 *
	 * @param RidingStyle $style The style.
	 * @param Span        $span  The sizes.
	 */
	public static function wheelsFor( RidingStyle $style, Span $span ): string {
		$sizes = MeasureWords::span( $span );
		return match ( $style ) {
			/* translators: %s: wheel sizes, such as 50 mm to 54 mm. */
			RidingStyle::Street   => sprintf( __( 'Wheels of %s suit street skating.', 'creative-skateboard-builder' ), $sizes ),
			/* translators: %s: wheel sizes, such as 53 mm to 56 mm. */
			RidingStyle::Park     => sprintf( __( 'Wheels of %s suit a skatepark.', 'creative-skateboard-builder' ), $sizes ),
			/* translators: %s: wheel sizes, such as 55 mm to 58 mm. */
			RidingStyle::Bowl     => sprintf( __( 'Wheels of %s suit bowls and transition.', 'creative-skateboard-builder' ), $sizes ),
			/* translators: %s: wheel sizes, such as 59 mm to 65 mm. */
			RidingStyle::Cruising => sprintf( __( 'Wheels of %s suit cruising.', 'creative-skateboard-builder' ), $sizes ),
		};
	}

	/**
	 * A suggested build's name, by its tier (#134; S11-4, D-1792: a preset is a ready build).
	 *
	 * @since 1.3.0
	 *
	 * @param Tier $tier The tier.
	 */
	public static function tier( Tier $tier ): string {
		return match ( $tier ) {
			Tier::Budget  => _x( 'Budget build', 'a suggested build from the guided start', 'creative-skateboard-builder' ),
			Tier::Mid     => _x( 'Mid-range build', 'a suggested build from the guided start', 'creative-skateboard-builder' ),
			Tier::Premium => _x( 'High-end build', 'a suggested build from the guided start', 'creative-skateboard-builder' ),
			Tier::Only    => _x( 'Suggested build', 'a suggested build from the guided start', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * What a suggested build is, by its tier: the line under its name (#134).
	 *
	 * @since 1.3.0
	 *
	 * @param Tier $tier The tier.
	 */
	public static function tierLine( Tier $tier ): string {
		return match ( $tier ) {
			Tier::Budget  => __( 'The lowest-priced part that fits in each slot.', 'creative-skateboard-builder' ),
			Tier::Mid     => __( 'A part from the middle of the prices in each slot.', 'creative-skateboard-builder' ),
			Tier::Premium => __( 'The highest-priced part that fits in each slot.', 'creative-skateboard-builder' ),
			Tier::Only    => __( 'The one build the shop can make from these answers.', 'creative-skateboard-builder' ),
		};
	}
}
