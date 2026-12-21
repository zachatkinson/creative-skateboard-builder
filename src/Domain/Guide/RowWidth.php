<?php
/**
 * The width a row of the width guide comes to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;

/**
 * The width a row comes to among the deck widths in stock: the one nearest the row's middle, or nearest its first width
 * where it has no end; the narrower of two as near, and the first of two as near and as wide (D-3867). The guided
 * start's width (`ReadyBuilds::width()`) and the width help's (`WidthSuggestion`) are ranked here alone, so the two
 * name one width for one row (the 1.13.0 release audit's DOM-1, D-3876). A class of its own, as `Span` is 1.3.0's
 * (D-1351).
 *
 * @since 1.13.0
 */
final class RowWidth {

	/**
	 * The key of the width the row comes to, or null where the row holds none of them.
	 *
	 * @since 1.13.0
	 *
	 * @param Span                $row    The row's deck widths.
	 * @param array<int, Measure> $widths The widths with a deck in stock, each by its caller's key.
	 */
	public static function best( Span $row, array $widths ): ?int {
		$best = null;
		$rank = array();
		foreach ( $widths as $key => $width ) {
			if ( ! $row->holds( $width ) ) {
				continue;
			}
			$ranked = array( $row->fromMiddle( $width ), $width->to( Unit::Inch )->tenThousandths );
			// Taken only where it ranks strictly first: of two as near and as wide, the first stays (D-3867).
			if ( null === $best || 1 === ( $rank <=> $ranked ) ) {
				$best = $key;
				$rank = $ranked;
			}
		}
		return $best;
	}
}
