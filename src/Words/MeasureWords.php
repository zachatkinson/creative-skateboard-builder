<?php
/**
 * A length, or a range of them, as a person reads it (D-2001).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A length, or a range of them, as a person reads it: `Front\Words`'s own two methods until 1.8.0, moved here so
 * the words read nothing of the shopper's pages (SPEC-12, D-2001).
 *
 * @since 1.8.0
 */
final class MeasureWords {

	/**
	 * The eighths of an inch, by their ten-thousandths.
	 */
	private const array EIGHTHS = array(
		1250 => '⅛',
		2500 => '¼',
		3750 => '⅜',
		5000 => '½',
		6250 => '⅝',
		7500 => '¾',
		8750 => '⅞',
	);

	/**
	 * A length as a person reads it: "8.25 in", "54 mm", or "1¼ in" where its kind is said in fractions and it is
	 * a whole number of eighths.
	 *
	 * @since 0.4.0
	 *
	 * @param Measure $measure  The length.
	 * @param bool    $fraction Whether its kind is said in fractions.
	 */
	public static function measure( Measure $measure, bool $fraction = false ): string {
		$whole  = intdiv( $measure->tenThousandths, 10000 );
		$rest   = $measure->tenThousandths % 10000;
		$eighth = self::EIGHTHS[ $rest ] ?? null;
		if ( $fraction && Unit::Inch === $measure->unit && null !== $eighth ) {
			// A numeral, not a sentence: the whole number and the fraction's sign stand together in every language, as 1¼.
			$number = 0 === $whole ? $eighth : number_format_i18n( $whole ) . $eighth;
		} else {
			$number = number_format_i18n( $measure->tenThousandths / 10000, strlen( rtrim( sprintf( '%04d', $rest ), '0' ) ) );
		}
		// Cowork's review, minor 13: the spec's and the shop's notation, the inch sign against the number, and a
		// no-break space before a unit's word, so that the number and its unit never wrap apart.
		if ( Unit::Inch === $measure->unit ) {
			/* translators: %s: a number of inches. The double prime is the inch sign; French writes "%s po", with a no-break space. */
			return sprintf( _x( '%s″', 'inches', 'creative-skateboard-builder' ), $number );
		}
		/* translators: %s: a number of millimetres. The space before mm is a no-break space, written as itself: make-pot copies an escape as written, and the msgid would never match (D-228). */
		return sprintf( _x( '%s mm', 'millimetres', 'creative-skateboard-builder' ), $number );
	}

	/**
	 * Sizes from one to another, one alone, or one and larger: "50 mm to 54 mm", "59 mm and larger" (#134).
	 *
	 * @since 1.3.0
	 *
	 * @param Span $span The sizes.
	 */
	public static function span( Span $span ): string {
		if ( null === $span->to ) {
			/* translators: %s: a size, such as 59 mm, or a US shoe size, such as 9. */
			return sprintf( __( '%s and larger', 'creative-skateboard-builder' ), self::measure( $span->from ) );
		}
		return $span->from->equals( $span->to )
			? self::measure( $span->from )
			: RangeWords::of( self::measure( $span->from ), self::measure( $span->to ) );
	}
}
