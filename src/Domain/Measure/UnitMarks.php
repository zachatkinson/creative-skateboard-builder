<?php
/**
 * The unit marks a typed measure may end with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Measure;

/**
 * Each mark a measure may be typed with and the unit it names, and the pattern that finds one, for `MeasureParser`,
 * which reads a measure, and `SheetSize`, which reads a grip sheet's two sizes (the 1.9.0 release audit's COH-A7,
 * D-2336). A class of its own, as `MeasureParser` shipped in 1.8.0 takes no new constant (D-1612).
 *
 * @since 1.9.0
 */
final class UnitMarks {

	/**
	 * The marks, in lower case, and the unit each names.
	 *
	 * @since 1.9.0
	 */
	public const array UNITS = array(
		'"'      => Unit::Inch,
		'″'      => Unit::Inch,
		'in'     => Unit::Inch,
		'in.'    => Unit::Inch,
		'inch'   => Unit::Inch,
		'inches' => Unit::Inch,
		'mm'     => Unit::Millimetre,
	);

	/**
	 * A mark, as a named group of a pattern read without regard to case: each of `UNITS`' keys, and no other.
	 *
	 * @since 1.9.0
	 */
	public const string PATTERN = '(?<mark>"|″|in\.?|inch|inches|mm)';
}
