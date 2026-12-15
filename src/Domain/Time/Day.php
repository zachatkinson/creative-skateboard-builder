<?php
/**
 * A day, in seconds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Time;

/**
 * A day's seconds, which the graphics' keeping counts in (`UnorderedDays`, `GraphicRetention`), written once: each had
 * its own copy (the 1.11.0 audit's ALL-B-3, D-3323). The domain has no WordPress, so not `DAY_IN_SECONDS`, and a class
 * of its own, as `Moment` is 1.7.0's (D-1351).
 *
 * @since 1.11.0
 */
final class Day {

	/**
	 * The seconds in a day.
	 *
	 * @since 1.11.0
	 */
	public const int SECONDS = 86400;
}
