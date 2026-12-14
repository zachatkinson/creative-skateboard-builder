<?php
/**
 * The specs the rules read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;

use function array_column;

/**
 * One measured fact about a part (spec: Vocabulary, Spec; Compatibility rules). The value is the key the specs index,
 * the part's meta and the imports use, so it is public API and never renamed in place. Each key has one kind, a
 * measure has one unit, and a choice has a fixed set of values. From 1.4.0 the 3D view's optional sizes: a deck's nose
 * and tail lengths, its concave's depth and its kick's angle in whole degrees (a count), and a wheel's width (#139,
 * D-472).
 */
enum SpecKey: string {

	case DeckWidth        = 'deck_width';
	case DeckLength       = 'deck_length';
	case Wheelbase        = 'wheelbase';
	case HolePattern      = 'hole_pattern';
	case AxleWidth        = 'axle_width';
	case DeckMin          = 'deck_min';
	case DeckMax          = 'deck_max';
	case TruckHeight      = 'truck_height';
	case HeightClass      = 'height_class';
	case MaxWheel         = 'max_wheel';
	case Baseplate        = 'baseplate';
	case AxleDiameter     = 'axle_diameter';
	case WheelDiameter    = 'wheel_diameter';
	case BearingsIncluded = 'bearings_included';
	case RiserThickness   = 'riser_thickness';
	case BoltLength       = 'bolt_length';
	case BearingBore      = 'bearing_bore';
	case SpacersBuiltIn   = 'spacers_built_in';
	case GripWidth        = 'grip_width';
	case GripLength       = 'grip_length';
	case SetSize          = 'set_size';
	case NoseLength       = 'nose_length';
	case TailLength       = 'tail_length';
	case ConcaveDepth     = 'concave_depth';
	case KickAngle        = 'kick_angle';
	case WheelWidth       = 'wheel_width';

	/**
	 * Each measure's unit. A key that is not here is not a measure.
	 */
	private const UNITS = array(
		self::DeckWidth->value      => Unit::Inch,
		self::DeckLength->value     => Unit::Inch,
		self::Wheelbase->value      => Unit::Inch,
		self::AxleWidth->value      => Unit::Inch,
		self::DeckMin->value        => Unit::Inch,
		self::DeckMax->value        => Unit::Inch,
		self::TruckHeight->value    => Unit::Millimetre,
		self::MaxWheel->value       => Unit::Millimetre,
		self::AxleDiameter->value   => Unit::Millimetre,
		self::WheelDiameter->value  => Unit::Millimetre,
		self::RiserThickness->value => Unit::Inch,
		self::BoltLength->value     => Unit::Inch,
		self::BearingBore->value    => Unit::Millimetre,
		self::GripWidth->value      => Unit::Inch,
		self::GripLength->value     => Unit::Inch,
		self::NoseLength->value     => Unit::Inch,
		self::TailLength->value     => Unit::Inch,
		self::ConcaveDepth->value   => Unit::Inch,
		self::WheelWidth->value     => Unit::Millimetre,
	);

	/**
	 * Each choice's enum, whose values are the choice's. A key that is not here is not a choice.
	 *
	 * @var array<string, class-string<HolePattern>|class-string<HeightClass>>
	 */
	private const CHOICES = array(
		'hole_pattern' => HolePattern::class,
		'baseplate'    => HolePattern::class,
		'height_class' => HeightClass::class,
	);

	/**
	 * Each key's kind. A table, as the units and the choices are (D-052).
	 */
	private const KINDS = array(
		self::DeckWidth->value        => SpecKind::Measure,
		self::DeckLength->value       => SpecKind::Measure,
		self::Wheelbase->value        => SpecKind::Measure,
		self::HolePattern->value      => SpecKind::Choice,
		self::AxleWidth->value        => SpecKind::Measure,
		self::DeckMin->value          => SpecKind::Measure,
		self::DeckMax->value          => SpecKind::Measure,
		self::TruckHeight->value      => SpecKind::Measure,
		self::HeightClass->value      => SpecKind::Choice,
		self::MaxWheel->value         => SpecKind::Measure,
		self::Baseplate->value        => SpecKind::Choice,
		self::AxleDiameter->value     => SpecKind::Measure,
		self::WheelDiameter->value    => SpecKind::Measure,
		self::RiserThickness->value   => SpecKind::Measure,
		self::BoltLength->value       => SpecKind::Measure,
		self::BearingBore->value      => SpecKind::Measure,
		self::SpacersBuiltIn->value   => SpecKind::Flag,
		self::BearingsIncluded->value => SpecKind::Flag,
		self::GripWidth->value        => SpecKind::Measure,
		self::GripLength->value       => SpecKind::Measure,
		self::SetSize->value          => SpecKind::Count,
		self::NoseLength->value       => SpecKind::Measure,
		self::TailLength->value       => SpecKind::Measure,
		self::ConcaveDepth->value     => SpecKind::Measure,
		self::KickAngle->value        => SpecKind::Count,
		self::WheelWidth->value       => SpecKind::Measure,
	);

	/**
	 * What kind of value the spec holds.
	 *
	 * @since 0.2.0
	 */
	public function kind(): SpecKind {
		return self::KINDS[ $this->value ];
	}

	/**
	 * A measure's unit, and null for a spec that is not a measure.
	 *
	 * @since 0.2.0
	 */
	public function unit(): ?Unit {
		return self::UNITS[ $this->value ] ?? null;
	}

	/**
	 * A choice's values, and none for a spec that is not a choice.
	 *
	 * @since 0.2.0
	 *
	 * @return list<string>
	 */
	public function choices(): array {
		$enum = self::CHOICES[ $this->value ] ?? null;
		return null === $enum ? array() : array_column( $enum::cases(), 'value' );
	}
}
