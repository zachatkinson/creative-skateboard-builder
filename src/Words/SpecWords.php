<?php
/**
 * A spec's name, and its choices' names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Spec\HeightClass;
use CreativeBranding\SkateboardBuilder\Domain\Spec\HolePattern;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a spec and each of its choices are called, wherever they are named: the builder's findings, and through
 * `Admin\Labels` the admin's screens, the workshop's ticket and Site Health. They were `Admin\Labels`' own, which made
 * the shopper's words read the admin's; `Labels::spec()` and `::choice()` ask here now (the 1.6.0 audit's S3-14, the
 * 1.7.0 release audit's SPEC-12, D-1743).
 *
 * @since 1.8.0 Replaces `Front\Words\SpecWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
 */
final class SpecWords {

	/**
	 * A spec's name.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecKey $key The spec.
	 */
	public static function spec( SpecKey $key ): string {
		$labels = array(
			SpecKey::DeckWidth->value        => __( 'Deck width', 'creative-skateboard-builder' ),
			SpecKey::DeckLength->value       => __( 'Deck length', 'creative-skateboard-builder' ),
			SpecKey::Wheelbase->value        => __( 'Wheelbase', 'creative-skateboard-builder' ),
			SpecKey::HolePattern->value      => __( 'Deck hole pattern', 'creative-skateboard-builder' ),
			SpecKey::AxleWidth->value        => __( 'Axle width', 'creative-skateboard-builder' ),
			SpecKey::DeckMin->value          => __( 'Narrowest deck', 'creative-skateboard-builder' ),
			SpecKey::DeckMax->value          => __( 'Widest deck', 'creative-skateboard-builder' ),
			SpecKey::TruckHeight->value      => __( 'Truck height', 'creative-skateboard-builder' ),
			SpecKey::HeightClass->value      => __( 'Truck height class', 'creative-skateboard-builder' ),
			SpecKey::MaxWheel->value         => __( 'Largest wheel without risers', 'creative-skateboard-builder' ),
			SpecKey::Baseplate->value        => __( 'Baseplate hole pattern', 'creative-skateboard-builder' ),
			SpecKey::AxleDiameter->value     => __( 'Axle diameter', 'creative-skateboard-builder' ),
			SpecKey::WheelDiameter->value    => __( 'Wheel diameter', 'creative-skateboard-builder' ),
			SpecKey::RiserThickness->value   => __( 'Riser thickness', 'creative-skateboard-builder' ),
			SpecKey::BoltLength->value       => __( 'Bolt length', 'creative-skateboard-builder' ),
			SpecKey::BearingBore->value      => __( 'Bearing bore', 'creative-skateboard-builder' ),
			SpecKey::SpacersBuiltIn->value   => __( 'Spacers built in', 'creative-skateboard-builder' ),
			SpecKey::BearingsIncluded->value => __( 'Bearings included', 'creative-skateboard-builder' ),
			SpecKey::GripWidth->value        => __( 'Grip width', 'creative-skateboard-builder' ),
			SpecKey::GripLength->value       => __( 'Grip length', 'creative-skateboard-builder' ),
			SpecKey::SetSize->value          => __( 'Number in a set', 'creative-skateboard-builder' ),
			SpecKey::NoseLength->value       => __( 'Nose length', 'creative-skateboard-builder' ),
			SpecKey::TailLength->value       => __( 'Tail length', 'creative-skateboard-builder' ),
			SpecKey::ConcaveDepth->value     => __( 'Concave depth', 'creative-skateboard-builder' ),
			SpecKey::KickAngle->value        => __( 'Kick angle', 'creative-skateboard-builder' ),
			SpecKey::WheelWidth->value       => __( 'Wheel width', 'creative-skateboard-builder' ),
		);
		return $labels[ $key->value ] ?? $key->value;
	}

	/**
	 * One of a spec's choices.
	 *
	 * @since 1.7.0
	 *
	 * @param string $choice The choice, as stored.
	 */
	public static function choice( string $choice ): string {
		$labels = array(
			HolePattern::NewSchool->value => __( 'New school', 'creative-skateboard-builder' ),
			HolePattern::OldSchool->value => __( 'Old school', 'creative-skateboard-builder' ),
			HolePattern::Both->value      => __( 'Both', 'creative-skateboard-builder' ),
			HeightClass::Low->value       => __( 'Low', 'creative-skateboard-builder' ),
			HeightClass::Mid->value       => __( 'Mid', 'creative-skateboard-builder' ),
			HeightClass::High->value      => __( 'High', 'creative-skateboard-builder' ),
		);
		return $labels[ $choice ] ?? $choice;
	}
}
