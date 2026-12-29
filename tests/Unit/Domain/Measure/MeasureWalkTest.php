<?php
/**
 * Measures at any length: a name, a decimal and a conversion each read back, and comparing is the same either way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Measure;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureParser;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The 1.14.0 audit's TDOM-B1 and TDOM-B2: a measure's round trips were held at hand-picked lengths, and a size of a
 * thousand units was named and not read back. Seeded walks (Mt19937, the seed in each test) over any length a spec
 * holds, six whole digits and four places, in both units. In the group `invariant`, which the domain's path coverage and
 * Infection leave out (D-059); the cases in SizeNameTest, MeasureTest and MeasureParserTest pin the edges.
 */
#[Group( 'invariant' )]
final class MeasureWalkTest extends TestCase {

	/** How many lengths each walk takes. */
	private const int RUNS = 20000;

	/** The longest length a spec holds, in ten-thousandths: 999,999.9999 of its unit. */
	private const int LONGEST = 9999999999;

	/**
	 * A length in either unit, short ones as likely as long: its digits' count is drawn first.
	 *
	 * @param Randomizer $random The walk's randomness.
	 */
	private static function length( Randomizer $random ): Measure {
		$digits = $random->getInt( 1, 10 );
		return Measure::of( $random->getInt( 0, min( self::LONGEST, 10 ** $digits - 1 ) ), 0 === $random->getInt( 0, 1 ) ? Unit::Inch : Unit::Millimetre );
	}

	public function test_a_size_named_reads_back_as_itself_at_any_length(): void {
		$random = new Randomizer( new Mt19937( 1 ) );
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$size = self::length( $random );
			$name = SizeName::of( $size );
			$read = SizeName::read( $name );
			self::assertNotNull( $read, "seed 1, run {$run}: {$name}" );
			self::assertSame( array( $size->tenThousandths, $size->unit ), array( $read->tenThousandths, $read->unit ), "seed 1, run {$run}: {$name}" );
		}
	}

	public function test_a_measures_decimal_parses_back_as_itself(): void {
		$random = new Randomizer( new Mt19937( 2 ) );
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$length = self::length( $random );
			$parsed = MeasureParser::parse( $length->decimal(), $length->unit );
			self::assertSame( array( $length->tenThousandths, $length->unit ), array( $parsed->tenThousandths, $parsed->unit ), "seed 2, run {$run}: {$length->decimal()}" );
		}
	}

	public function test_an_inch_converted_to_millimetres_and_back_is_itself_and_a_millimetre_within_half_an_inchs_step(): void {
		$random = new Randomizer( new Mt19937( 3 ) );
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$length = self::length( $random );
			$back   = $length->to( Unit::Inch === $length->unit ? Unit::Millimetre : Unit::Inch )->to( $length->unit );
			$within = Unit::Inch === $length->unit ? 0 : 13; // Half of 0.0001 in is 0.00127 mm: the step rounds to 0.0013 mm at most.
			self::assertLessThanOrEqual( $within, $back->gap( $length )->tenThousandths, "seed 3, run {$run}: {$length->decimal()} {$length->unit->value}" );
			self::assertSame( $length->unit, $back->unit );
		}
	}

	public function test_comparing_two_measures_is_the_same_either_way_across_units(): void {
		$random = new Randomizer( new Mt19937( 4 ) );
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$one   = self::length( $random );
			$other = self::length( $random );
			$said  = "seed 4, run {$run}: {$one->decimal()} {$one->unit->value} against {$other->decimal()} {$other->unit->value}";
			self::assertSame( -$other->compare( $one ), $one->compare( $other ), $said );
			self::assertSame( $one->equals( $other ), $other->equals( $one ), $said );
			self::assertSame( 0, $one->compare( $one->to( $one->unit ) ), $said );
			// A length converted to the other's unit compares with it as it did, or ties, where the rounding met it.
			$moved = $one->to( $other->unit )->compare( $other );
			self::assertContains( $moved, array( $one->compare( $other ), 0 ), $said );
		}
	}
}
