<?php
/**
 * WidthSuggestion.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Suggested;
use CreativeBranding\SkateboardBuilder\Domain\Guide\WidthSuggestion;
use CreativeBranding\SkateboardBuilder\Domain\Look\Width;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use PHPUnit\Framework\TestCase;

/**
 * #381 part 2 (D-3885): "Help me pick a width" suggests the deck width a row of a chart comes to among the widths the
 * kit's decks come in, and where none of the row's widths has a deck in stock, the nearest widths that have, one each
 * side. Codes, never words.
 */
final class WidthSuggestionTest extends TestCase {

	/**
	 * A width with how many decks of it are in stock.
	 *
	 * @param int $inches The width, in ten-thousandths of an inch.
	 * @param int $stock  How many are in stock.
	 */
	private static function width( int $inches, int $stock ): Width {
		return new Width( Measure::inches( $inches ), $stock );
	}

	/**
	 * The widths of a list, in ten-thousandths of an inch.
	 *
	 * @param list<Width> $widths The widths.
	 * @return list<int>
	 */
	private static function sizes( array $widths ): array {
		return array_map( static fn( Width $width ): int => $width->width->tenThousandths, $widths );
	}

	public function test_suggests_the_width_in_the_row_nearest_its_middle_with_a_deck_in_stock(): void {
		$row       = new Span( Measure::inches( 80000 ), Measure::inches( 82500 ) );
		$suggested = WidthSuggestion::of( $row, array( self::width( 77500, 4 ), self::width( 80000, 6 ), self::width( 81250, 1 ), self::width( 82500, 3 ) ) );
		self::assertSame( Suggested::InStock, $suggested->code );
		self::assertSame( 81250, $suggested->width?->width->tenThousandths, 'the middle, with one deck' );
		self::assertSame( 1, $suggested->width->inStock, 'with its count' );
		self::assertSame( array(), $suggested->nearest, 'no nearest where the row has one' );
	}

	public function test_of_two_as_near_the_narrower_stays_whichever_comes_first(): void {
		$row = new Span( Measure::inches( 80000 ), Measure::inches( 82500 ) );
		self::assertSame( 80000, WidthSuggestion::of( $row, array( self::width( 80000, 6 ), self::width( 82500, 3 ) ) )->width?->width->tenThousandths );
		self::assertSame( 80000, WidthSuggestion::of( $row, array( self::width( 82500, 3 ), self::width( 80000, 6 ) ) )->width?->width->tenThousandths );
		self::assertSame( 6, WidthSuggestion::of( $row, array( self::width( 80000, 6 ), self::width( 80000, 2 ) ) )->width?->inStock, 'of the same width twice, the first' );
	}

	public function test_a_width_with_none_in_stock_is_never_suggested_and_one_deck_is_enough(): void {
		$row = new Span( Measure::inches( 80000 ), Measure::inches( 82500 ) );
		self::assertSame( 82500, WidthSuggestion::of( $row, array( self::width( 81250, 0 ), self::width( 82500, 1 ) ) )->width?->width->tenThousandths );
	}

	public function test_names_the_nearest_widths_each_side_with_decks_where_the_row_has_none_in_stock(): void {
		$row       = new Span( Measure::inches( 77500 ), Measure::inches( 80000 ) );
		$suggested = WidthSuggestion::of(
			$row,
			array(
				self::width( 70000, 2 ),
				self::width( 75000, 5 ),
				self::width( 72500, 1 ),
				self::width( 77500, 0 ),
				self::width( 76000, 0 ),
				self::width( 85000, 2 ),
				self::width( 82500, 1 ),
				self::width( 90000, 1 ),
				self::width( 81000, 0 ),
			)
		);
		self::assertSame( Suggested::Nearest, $suggested->code );
		self::assertNull( $suggested->width );
		self::assertSame( array( 75000, 82500 ), self::sizes( $suggested->nearest ), 'the narrower first, each the nearest with a deck in stock' );
		self::assertSame( array( 5, 1 ), array_map( static fn( Width $width ): int => $width->inStock, $suggested->nearest ), 'with their counts' );
	}

	public function test_names_one_side_alone_where_the_other_has_no_deck(): void {
		$narrow = new Span( Measure::inches( 70000 ), Measure::inches( 77500 ) );
		self::assertSame( array( 80000 ), self::sizes( WidthSuggestion::of( $narrow, array( self::width( 82500, 3 ), self::width( 80000, 6 ) ) )->nearest ) );
		$wide = new Span( Measure::inches( 82500 ), null );
		self::assertSame( array( 80000 ), self::sizes( WidthSuggestion::of( $wide, array( self::width( 77500, 3 ), self::width( 80000, 6 ), self::width( 90000, 0 ) ) )->nearest ), 'a row with no end has only narrower' );
	}

	public function test_says_none_where_no_width_has_a_deck_in_stock(): void {
		$row       = new Span( Measure::inches( 80000 ), Measure::inches( 80000 ) );
		$suggested = WidthSuggestion::of( $row, array( self::width( 77500, 0 ), self::width( 85000, 0 ) ) );
		self::assertSame( Suggested::None, $suggested->code );
		self::assertNull( $suggested->width );
		self::assertSame( array(), $suggested->nearest );
		self::assertSame( Suggested::None, WidthSuggestion::of( $row, array() )->code, 'nor where the kit has no widths' );
	}

	public function test_the_codes_are_the_words_the_edge_says(): void {
		self::assertSame( array( 'in_stock', 'nearest', 'none' ), array_column( Suggested::cases(), 'value' ) );
	}
}
