<?php
/**
 * A unit's sign as the admin shows it, in the site's language, and a measure typed with it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin draws a unit's sign after a measure's field: "in" in English, "po" in French (M15's audit, D-802). The
 * parser knows `"`, `in` and `mm`, so "8,25 po" was refused (the 1.6.0 audit's S10-9). Where a typed measure comes in,
 * a sign as the admin shows it, at the end, is read as its unit's own mark.
 *
 * @since 1.7.0
 */
final class UnitSigns {

	/**
	 * A unit's sign, as a field's label names it and the admin kit draws it after a field.
	 *
	 * @since 1.7.0
	 *
	 * @param Unit $unit The unit.
	 */
	public static function sign( Unit $unit ): string {
		return Unit::Inch === $unit
			? _x( 'in', 'inches, in the label of a field', 'creative-skateboard-builder' )
			: _x( 'mm', 'millimetres, in the label of a field', 'creative-skateboard-builder' );
	}

	/**
	 * A measure as typed, with a translated sign at its end in its unit's own mark, as the parser reads it: "8,25 po"
	 * as "8,25 in". Anything else as typed.
	 *
	 * @since 1.7.0
	 *
	 * @param string $text What was typed.
	 */
	public static function marked( string $text ): string {
		return self::inMarks( $text, self::signs() );
	}

	/**
	 * A spec's value as typed, its sign read as its mark where the spec is a measure; a choice, a count or a flag as
	 * typed.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecKey $key  The spec.
	 * @param string  $text What was typed.
	 */
	public static function typed( SpecKey $key, string $text ): string {
		return self::typedWith( $key, $text, self::signs() );
	}

	/**
	 * `typed()`, with these signs.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecKey               $key   The spec.
	 * @param string                $text  What was typed.
	 * @param array<string, string> $signs Each sign, by the mark the parser reads.
	 */
	public static function typedWith( SpecKey $key, string $text, array $signs ): string {
		return null === $key->unit() ? $text : self::inMarks( $text, $signs );
	}

	/**
	 * Each unit's sign as the admin shows it, by the unit's own mark.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, string>
	 */
	public static function signs(): array {
		$signs = array();
		foreach ( Unit::cases() as $unit ) {
			$signs[ $unit->value ] = self::sign( $unit );
		}
		return $signs;
	}

	/**
	 * A measure as typed, with any of these signs at its end in its mark. A sign that is its mark, as in English, is
	 * left to the parser, and a sign alone is no measure.
	 *
	 * @since 1.7.0
	 *
	 * @param string                $text  What was typed.
	 * @param array<string, string> $signs Each sign, by the mark the parser reads.
	 */
	public static function inMarks( string $text, array $signs ): string {
		foreach ( $signs as $mark => $sign ) {
			if ( strtolower( $sign ) !== $mark && 1 === preg_match( '/\A(.*?)[\s\x{00A0}]*' . preg_quote( $sign, '/' ) . '\z/iu', $text, $match ) && '' !== $match[1] ) {
				return $match[1] . ' ' . $mark;
			}
		}
		return $text;
	}
}
