<?php
/**
 * The unit marks and the pattern that finds them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Measure;

use CreativeBranding\SkateboardBuilder\Domain\Measure\UnitMarks;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-A7 (D-2336): the marks a measure is read with were listed in `MeasureParser`, again
 * in its pattern and a third time in `SheetSize`'s. The pattern finds each mark the list names, and nothing else, so a
 * mark added to one is found by both readers or fails here.
 */
final class UnitMarksTest extends TestCase {

	public function test_the_pattern_finds_each_mark_the_list_names_in_any_case(): void {
		foreach ( array_keys( UnitMarks::UNITS ) as $mark ) {
			foreach ( array( $mark, strtoupper( $mark ) ) as $typed ) {
				self::assertSame( 1, preg_match( '/\A' . UnitMarks::PATTERN . '\z/iu', $typed, $found ), $typed );
				self::assertArrayHasKey( strtolower( $found['mark'] ), UnitMarks::UNITS );
			}
		}
	}

	public function test_the_pattern_finds_no_mark_the_list_does_not_name(): void {
		foreach ( array( 'cm', 'ins', 'inchs', 'm', 'mm.', "'", '' ) as $other ) {
			self::assertSame( 0, preg_match( '/\A' . UnitMarks::PATTERN . '\z/iu', $other ), $other );
		}
	}
}
