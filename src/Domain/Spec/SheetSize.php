<?php
/**
 * A grip sheet's two sizes from one attribute.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Measure\UnitMarks;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureParser;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;

use function in_array;
use function preg_match;

/**
 * What a mapped attribute's value says, as readings (O19, D-1952). A grip sheet's size is often one attribute, "9 × 33
 * in", "9x33\"" or "9 by 33 in": where the attribute is mapped to the sheet's width or its length, such a value gives
 * both, the smaller size the width and the larger the length, whichever order the shop wrote them in. A unit written
 * once is both sizes'. A single size stays one reading of the spec the attribute is mapped to, and every other spec,
 * or a value whose two sizes do not both read, is read as before: one reading, or why it can't be one. A pair with a
 * size of 0 is one value that does not read, `spec_not_positive`.
 *
 * @since 1.8.0
 */
final class SheetSize {

	/**
	 * Two sizes and what stands between them: ×, ✕, x, X, * or "by".
	 */
	private const string PAIR = '/\A(?<first>.*?\S)\s*(?:×|✕|x|\*|\bby\b)\s*(?<second>\S.*)\z/iu';

	/**
	 * A unit written at a size's end.
	 */
	private const string MARK = '/' . UnitMarks::PATTERN . '\s*\z/iu';

	/**
	 * The readings of a mapped attribute's value.
	 *
	 * @since 1.8.0
	 *
	 * @param AttributeMap $map       Which spec the attribute feeds, and its unit.
	 * @param string       $text      The attribute's value.
	 * @param string       $ref       Where it was read: the attribute's name, or the parent's.
	 * @param string       $separator The shop's decimal separator.
	 * @return list<Reading|Unread>
	 */
	public static function readings( AttributeMap $map, string $text, string $ref, string $separator ): array {
		$sizes = in_array( $map->spec, array( SpecKey::GripWidth, SpecKey::GripLength ), true ) ? self::sizes( $text, $map->unit ?? Unit::Inch, $separator ) : null;
		if ( null === $sizes ) {
			return array( Reading::typed( $map->spec, $text, Origin::Attribute, $ref, $separator, $map->unit ) );
		}
		[ $width, $length ] = $sizes[0]->moreThan( $sizes[1] ) ? array( $sizes[1], $sizes[0] ) : $sizes;
		try {
			return array(
				Reading::of( SpecKey::GripWidth, $width, Origin::Attribute, $ref ),
				Reading::of( SpecKey::GripLength, $length, Origin::Attribute, $ref ),
			);
		} catch ( InvalidSpec $refused ) {
			// A size of 0, or one that rounds to 0, is a typo the Catalogue check lists, never a throw that stops the
			// reindex (the 1.9.0 audit's ALL-A3-3): the value is one that does not read, as it would be alone.
			return array( new Unread( $map->spec->value, $text, Origin::Attribute, $ref, $refused->reason->value ) );
		}
	}

	/**
	 * The two sizes a value gives, in the order written, or null where it is not two sizes that both read.
	 *
	 * @param string $text      The value.
	 * @param Unit   $unit      What an unmarked number is in.
	 * @param string $separator The shop's decimal separator.
	 * @return array{Measure, Measure}|null
	 */
	private static function sizes( string $text, Unit $unit, string $separator ): ?array {
		if ( 1 !== preg_match( self::PAIR, $text, $pair ) ) {
			return null;
		}
		$first  = self::measure( self::marked( $pair['first'], $pair['second'] ), $unit, $separator );
		$second = self::measure( self::marked( $pair['second'], $pair['first'] ), $unit, $separator );
		return null === $first || null === $second ? null : array( $first, $second );
	}

	/**
	 * A size with the other's unit where it has none of its own: "9 × 33 in" is nine inches by 33.
	 *
	 * @param string $size  The size.
	 * @param string $other The other size.
	 */
	private static function marked( string $size, string $other ): string {
		if ( 1 === preg_match( self::MARK, $size ) || 1 !== preg_match( self::MARK, $other, $mark ) ) {
			return $size;
		}
		return $size . $mark['mark'];
	}

	/**
	 * A size as a measure, with the shop's separator first and then a point, as `Reading::typed()` reads one.
	 *
	 * @param string $size      The size.
	 * @param Unit   $unit      What an unmarked number is in.
	 * @param string $separator The shop's decimal separator.
	 */
	private static function measure( string $size, Unit $unit, string $separator ): ?Measure {
		return MeasureParser::read( $size, $unit, $separator ) ?? MeasureParser::read( $size, $unit );
	}
}
