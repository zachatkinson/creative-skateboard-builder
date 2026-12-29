<?php
/**
 * A size's name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Measure;

use function explode;
use function preg_match;
use function rtrim;

/**
 * A size as the chips, the build link and the state route name it, `8.25in` or `54mm`, and back. The name is written
 * and read here alone, so the two never drift (S3-3). Moved from `Look\Shelf`, which lists a step (C-111, D-1441).
 *
 * @since 1.7.0
 */
final class SizeName {

	/**
	 * A size's name as of() writes it and read() reads it, anchored, with no trailing newline: the state route's
	 * `width` pattern is this (S3-3). Six whole digits, as the specs index and `MeasureParser` keep, so every size
	 * of() names reads back (the 1.14.0 audit's TDOM-B1).
	 *
	 * @since 1.7.0
	 */
	public const string PATTERN = '^([0-9]{1,6}(?:\\.[0-9]{1,4})?)(in|mm)(?!\n)$';

	/**
	 * A size's name: `8.25in`, `54mm`.
	 *
	 * @since 1.7.0
	 *
	 * @param Measure $size The size.
	 */
	public static function of( Measure $size ): string {
		return rtrim( rtrim( $size->decimal(), '0' ), '.' ) . $size->unit->value;
	}

	/**
	 * A size from its name, as of() writes it, or null when the text is not one (S3-3).
	 *
	 * @since 1.7.0
	 *
	 * @param string $named The name: `8.25in`, `54mm`.
	 */
	public static function read( string $named ): ?Measure {
		if ( 1 !== preg_match( '/' . self::PATTERN . '/', $named, $parts ) ) {
			return null;
		}
		// Digits alone, so the length is whole ten-thousandths and never negative.
		[ $whole, $fraction ] = explode( '.', $parts[1] . '.' );
		return Measure::of( Rounding::decimal( $whole, $fraction ), Unit::from( $parts[2] ) );
	}
}
