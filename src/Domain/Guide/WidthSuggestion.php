<?php
/**
 * The deck width "Help me pick a width" suggests.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Look\Width;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

use function array_filter;
use function array_map;
use function array_values;

/**
 * The deck width a chart's row comes to among the widths the kit's decks come in (#381, D-3885): the row's width with a
 * deck in stock nearest its middle, the narrower of two as near, ranked by `RowWidth` as the guided start's width is
 * (D-3867, D-3876). Where none
 * of the row's widths has a deck in stock, the nearest widths that have, the narrower then the wider, each with its
 * count, so the shopper is never led to an empty list.
 *
 * @since 1.13.0
 */
final readonly class WidthSuggestion {

	/**
	 * Constructor.
	 *
	 * @param Suggested   $code    What the suggestion comes to.
	 * @param Width|null  $width   The width suggested, with its count, where the row has one in stock.
	 * @param list<Width> $nearest Where it has none, the nearest widths that have, the narrower first.
	 */
	private function __construct( public Suggested $code, public ?Width $width, public array $nearest ) {}

	/**
	 * The suggestion for a row of a chart.
	 *
	 * @since 1.13.0
	 *
	 * @param Span        $row    The row's deck widths.
	 * @param list<Width> $widths The widths the kit's decks come in, with how many of each are in stock.
	 */
	public static function of( Span $row, array $widths ): self {
		$best = self::best( $row, $widths );
		if ( null !== $best ) {
			return new self( Suggested::InStock, $best, array() );
		}
		$nearest = self::nearest( $row, $widths );
		return new self( array() === $nearest ? Suggested::None : Suggested::Nearest, null, $nearest );
	}

	/**
	 * The row's width with a deck in stock nearest its middle, or null where the row holds none.
	 *
	 * @param Span        $row    The row's deck widths.
	 * @param list<Width> $widths The widths the kit's decks come in.
	 */
	private static function best( Span $row, array $widths ): ?Width {
		$stocked = self::stocked( $widths );
		$best    = RowWidth::best( $row, array_map( static fn( Width $width ): Measure => $width->width, $stocked ) );
		return null === $best ? null : $stocked[ $best ];
	}

	/**
	 * The nearest narrower width with a deck in stock and the nearest wider, where the row holds none.
	 *
	 * @param Span        $row    The row's deck widths.
	 * @param list<Width> $widths The widths the kit's decks come in, none in the row with a deck in stock.
	 * @return list<Width>
	 */
	private static function nearest( Span $row, array $widths ): array {
		$narrower = null;
		$wider    = null;
		foreach ( self::stocked( $widths ) as $width ) {
			$size = $width->width;
			if ( $size->lessThan( $row->from ) ) {
				$narrower = null === $narrower || $size->moreThan( $narrower->width ) ? $width : $narrower;
			} else {
				$wider = null === $wider || $size->lessThan( $wider->width ) ? $width : $wider;
			}
		}
		return array_values( array_filter( array( $narrower, $wider ) ) );
	}

	/**
	 * The widths with a deck in stock, each by its place in the list. The shelf counts a width's decks as the cards
	 * are counted, by R7's `Option::available()`, as the guided start does (D-3876).
	 *
	 * @param list<Width> $widths The widths the kit's decks come in.
	 * @return array<int, Width>
	 */
	private static function stocked( array $widths ): array {
		return array_filter( $widths, static fn( Width $width ): bool => $width->inStock > 0 );
	}
}
