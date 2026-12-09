<?php
/**
 * The admin's names for what the domain knows by code.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKind;
use CreativeBranding\SkateboardBuilder\Words\SpecWords;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\UnitSigns;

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
	 * @since 1.7.0 `Words\SpecWords::spec()` (`Front\Words\` until 1.8.0), which the builder's findings read too (SPEC-12).
	 * @api
	 *
	 * @param SpecKey $key The spec.
	 */
	public static function spec( SpecKey $key ): string {
		return SpecWords::spec( $key );
	}

	/**
	 * A unit's name, with its sign.
	 *
	 * @since 0.3.0
	 *
	 * @param Unit $unit The unit.
	 */
	public static function unit( Unit $unit ): string {
		return UnitLabel::of( Unit::Inch === $unit ? __( 'Inches', 'creative-skateboard-builder' ) : __( 'Millimetres', 'creative-skateboard-builder' ), self::sign( $unit ) );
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
		return UnitLabel::of( self::spec( $key ), $short );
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
		return UnitSigns::sign( $unit );
	}

	/**
	 * One of a spec's choices.
	 *
	 * @since 0.3.0
	 * @since 1.7.0 `Words\SpecWords::choice()` (`Front\Words\` until 1.8.0), which the builder's findings read too (SPEC-12).
	 * @api
	 *
	 * @param string $choice The choice, as stored.
	 */
	public static function choice( string $choice ): string {
		return SpecWords::choice( $choice );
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
		// The shop's pattern, the no-break space and all: one msgid for millimetres, here and in `MeasureWords` (COH-B-11, D-2345).
		/* translators: %s: a number of millimetres. The space before mm is a no-break space, written as itself: make-pot copies an escape as written, and the msgid would never match (D-228). */
		return sprintf( _x( '%s mm', 'millimetres', 'creative-skateboard-builder' ), $number );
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
