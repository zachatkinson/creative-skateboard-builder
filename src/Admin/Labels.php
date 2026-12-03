<?php
/**
 * The admin's names for what the domain knows by code.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\HeightClass;
use CreativeBranding\SkateboardBuilder\Domain\Spec\HolePattern;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKind;
use CreativeBranding\SkateboardBuilder\Service\Health;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The domain returns codes; the words are here, each through the text domain (docs/STANDARDS.md: Strings). Every
 * admin screen that names a spec, a unit or a source reads this one list, so a spec has one name everywhere.
 *
 * @since 0.3.0
 */
final class Labels {

	/**
	 * A spec's name.
	 *
	 * @since 0.3.0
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
	 * A unit's name, with its sign.
	 *
	 * @since 0.3.0
	 *
	 * @param Unit $unit The unit.
	 */
	public static function unit( Unit $unit ): string {
		return self::labelled( Unit::Inch === $unit ? __( 'Inches', 'creative-skateboard-builder' ) : __( 'Millimetres', 'creative-skateboard-builder' ), self::sign( $unit ) );
	}

	/**
	 * A field's label with its unit's short sign: "Smallest wheel (mm)", "Plus petite roue (mm)" in French. Every label
	 * with a unit is drawn here, so a translation names each unit one way (the 1.6.0 audit's S3-30, D-1176).
	 *
	 * @since 1.7.0
	 *
	 * @param string $label The label, translated.
	 * @param string $sign  The unit's sign, from `sign()` or `short()`.
	 */
	public static function labelled( string $label, string $sign ): string {
		/* translators: 1: a spec's name, such as Deck width. 2: its unit, such as in or mm. */
		return sprintf( _x( '%1$s (%2$s)', 'the label of a field, with its unit', 'creative-skateboard-builder' ), $label, $sign );
	}

	/**
	 * A source's name.
	 *
	 * @since 0.3.0
	 *
	 * @param Origin $origin The source.
	 */
	public static function source( Origin $origin ): string {
		$labels = array(
			Origin::Table->value     => __( 'The maker\'s chart', 'creative-skateboard-builder' ),
			Origin::Field->value     => __( 'The part\'s own field', 'creative-skateboard-builder' ),
			Origin::Attribute->value => __( 'A mapped attribute', 'creative-skateboard-builder' ),
		);
		return $labels[ $origin->value ] ?? $origin->value;
	}

	/**
	 * The specs index's state, for Site Health's Info tab. A code this version does not know is shown as it is.
	 *
	 * @since 0.4.0
	 *
	 * @param string $code One of `Service\Health`'s index codes.
	 */
	public static function index( string $code ): string {
		$labels = array(
			Health::INDEX_CURRENT  => __( 'Up to date', 'creative-skateboard-builder' ),
			Health::INDEX_BUILDING => __( 'Being rebuilt', 'creative-skateboard-builder' ),
			Health::INDEX_STALLED  => __( 'Stopped part way', 'creative-skateboard-builder' ),
			Health::INDEX_FAILED   => __( 'Not rebuilt: it stopped after its failures', 'creative-skateboard-builder' ),
		);
		return $labels[ $code ] ?? $code;
	}

	/**
	 * A spec's name with the unit its field is in, for a field's label: "Deck width (in)", and "Kick angle (°)" for
	 * the one count with a unit. Any other spec that is not a measure is its name alone.
	 *
	 * @since 0.3.0
	 *
	 * @param SpecKey $key The spec.
	 */
	public static function field( SpecKey $key ): string {
		$short = self::short( $key );
		if ( null === $short ) {
			return self::spec( $key );
		}
		return self::labelled( self::spec( $key ), $short );
	}

	/**
	 * A spec's unit, short, as a field's label names it and the admin kit draws it after the field (D-621); null for a
	 * spec with none.
	 *
	 * @since 1.5.0
	 *
	 * @param SpecKey $key The spec.
	 */
	public static function short( SpecKey $key ): ?string {
		$unit = $key->unit();
		if ( SpecKey::KickAngle === $key ) {
			// A count of whole degrees (D-472), whose unit is named as a measure's is (the M14 walkthrough's #8, D-533).
			return _x( '°', 'degrees, in the label of a field', 'creative-skateboard-builder' );
		}
		if ( null === $unit ) {
			return null;
		}
		return self::sign( $unit );
	}

	/**
	 * A unit's sign, as a field's label names it and the admin kit draws it after a field: "in" in English, "po" in
	 * French (M15's audit, D-802).
	 *
	 * @since 1.5.0
	 *
	 * @param Unit $unit The unit.
	 */
	public static function sign( Unit $unit ): string {
		return Unit::Inch === $unit
			? _x( 'in', 'inches, in the label of a field', 'creative-skateboard-builder' )
			: _x( 'mm', 'millimetres, in the label of a field', 'creative-skateboard-builder' );
	}

	/**
	 * One of a spec's choices.
	 *
	 * @since 0.3.0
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

	/**
	 * A spec's name as a person reads it, from its key; a key that names no spec is shown as it is (the cohesion
	 * review's C-56).
	 *
	 * @since 1.7.0
	 *
	 * @param string $name The spec's key.
	 */
	public static function specNamed( string $name ): string {
		$key = SpecKey::tryFrom( $name );
		return null === $key ? $name : self::spec( $key );
	}

	/**
	 * A value as a person reads it, from its spec's key; the value of a key that names no spec is shown as it is.
	 *
	 * @since 1.7.0
	 *
	 * @param string $name The spec's key.
	 * @param string $text The value, as the index writes it.
	 */
	public static function valueNamed( string $name, string $text ): string {
		$key = SpecKey::tryFrom( $name );
		return null === $key ? $text : self::value( $key, $text );
	}

	/**
	 * A spec's value as a person reads it: "8.25 in", "55 mm", "New school", "Yes", "8".
	 *
	 * @since 0.3.0
	 *
	 * @param SpecKey $key  The spec.
	 * @param string  $text Its value, as the index writes it.
	 */
	public static function value( SpecKey $key, string $text ): string {
		$unit = $key->unit();
		if ( null !== $unit ) {
			return self::measured( $unit, number_format_i18n( (float) $text, strlen( self::decimals( $text ) ) ) );
		}
		if ( SpecKind::Flag === $key->kind() ) {
			return '1' === $text ? __( 'Yes', 'creative-skateboard-builder' ) : __( 'No', 'creative-skateboard-builder' );
		}
		if ( SpecKey::KickAngle === $key ) {
			/* translators: %s: a number of degrees. */
			return sprintf( _x( '%s°', 'degrees', 'creative-skateboard-builder' ), number_format_i18n( (int) $text ) );
		}
		return SpecKind::Count === $key->kind() ? number_format_i18n( (int) $text ) : self::choice( $text );
	}

	/**
	 * A number with its unit, through the unit's translatable pattern: "8.25 in", "55 mm". The number may be a
	 * placeholder a script fills, such as `%1$s` (M16's review, A12).
	 *
	 * @since 1.6.0
	 *
	 * @param Unit   $unit   The unit.
	 * @param string $number The number, as a person reads it.
	 */
	public static function measured( Unit $unit, string $number ): string {
		if ( Unit::Inch === $unit ) {
			/* translators: %s: a number of inches. */
			return sprintf( _x( '%s in', 'inches', 'creative-skateboard-builder' ), $number );
		}
		/* translators: %s: a number of millimetres. */
		return sprintf( _x( '%s mm', 'millimetres', 'creative-skateboard-builder' ), $number );
	}

	/**
	 * A measure as its field shows it: no trailing zeros, and the shop's decimal separator.
	 *
	 * @since 0.3.0
	 *
	 * @param string $text The measure, as the index writes it.
	 */
	public static function typed( string $text ): string {
		$decimals = self::decimals( $text );
		$whole    = explode( '.', $text )[0];
		return '' === $decimals ? $whole : $whole . wc_get_price_decimal_separator() . $decimals;
	}

	/**
	 * The digits after a decimal's point, without trailing zeros.
	 *
	 * @param string $text A decimal with a point.
	 */
	private static function decimals( string $text ): string {
		return rtrim( explode( '.', $text )[1] ?? '', '0' );
	}
}
