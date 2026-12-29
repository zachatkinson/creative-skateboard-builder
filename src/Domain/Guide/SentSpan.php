<?php
/**
 * A span from sizes sent from outside the domain.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

/**
 * A span from sizes another plugin answered with, where nothing checked that the largest is no smaller than the
 * smallest: a span from 60 mm to 50 mm held no size, so the guided start offered no ready build (the 1.14.0
 * rotation's ROT-D-4). A largest below the smallest is left out, as a size that does not read is (`docs/HOOKS.md`,
 * `cbuild_guided_start`), so the span runs from the smallest up. A class of its own, as `Span` shipped before 1.14.0
 * takes no new static method (D-1352).
 *
 * @since 1.14.0
 */
final class SentSpan {

	/**
	 * The span the sizes name.
	 *
	 * @since 1.14.0
	 *
	 * @param Measure      $from The smallest.
	 * @param Measure|null $to   The largest, or null for none.
	 */
	public static function of( Measure $from, ?Measure $to ): Span {
		return new Span( $from, null !== $to && $to->lessThan( $from ) ? null : $to );
	}
}
