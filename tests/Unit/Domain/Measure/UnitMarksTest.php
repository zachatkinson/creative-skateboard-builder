<?php
/**
 * The unit marks and the pattern that finds them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Measure;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureParser;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Measure\UnitMarks;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SheetSize;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Unread;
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

	/**
	 * Both readers read each mark the list names as its unit, over the unit an unmarked number is in (the 1.11.0
	 * release audit's ALL-K3-18).
	 */
	public function test_both_readers_read_each_mark_as_its_unit(): void {
		foreach ( UnitMarks::UNITS as $mark => $unit ) {
			$other = Unit::Inch === $unit ? Unit::Millimetre : Unit::Inch;
			self::assertTrue( MeasureParser::parse( '9' . $mark, $other )->equals( Measure::of( 90000, $unit )->to( $other ) ), 'MeasureParser: ' . $mark );
			self::assertSame(
				self::said( SheetSize::readings( self::map( $unit ), '9 × 33', 'pa_size', '.' ) ),
				self::said( SheetSize::readings( self::map( $other ), '9 × 33' . $mark, 'pa_size', '.' ) ),
				'SheetSize: ' . $mark
			);
		}
	}

	/**
	 * A grip's size attribute, mapped in a unit.
	 *
	 * @param Unit $unit What an unmarked number is in.
	 */
	private static function map( Unit $unit ): AttributeMap {
		$map = AttributeMap::read(
			array(
				'attribute' => 'pa_size',
				'spec'      => 'grip_width',
				'unit'      => $unit->value,
			)
		);
		self::assertNotNull( $map );
		return $map;
	}

	/**
	 * The readings as key and the index's text.
	 *
	 * @param list<Reading|Unread> $readings The readings.
	 * @return list<array{string, string}>
	 */
	private static function said( array $readings ): array {
		return array_map( static fn( Reading|Unread $reading ): array => $reading instanceof Reading ? array( $reading->key->value, $reading->text ) : array( 'unread', $reading->reason ), $readings );
	}
}
