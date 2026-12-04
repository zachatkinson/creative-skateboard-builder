<?php
/**
 * A measure typed with the unit's sign the admin shows after its field.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Service\UnitSigns;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S10-9: "8,25 po" is read as "8,25 in". The integration suite's UnitSignsTest checks the three
 * places a typed measure comes in, in French.
 */
final class UnitSignsTest extends TestCase {

	private const FRENCH = array(
		'in' => 'po',
		'mm' => 'mm',
	);

	public function test_a_translated_sign_at_the_end_is_read_as_its_units_mark(): void {
		self::assertSame( '8,25 in', UnitSigns::inMarks( '8,25 po', self::FRENCH ) );
		self::assertSame( '8,25 in', UnitSigns::inMarks( '8,25po', self::FRENCH ), 'with no space' );
		self::assertSame( '8,25 in', UnitSigns::inMarks( "8,25\u{00A0}PO", self::FRENCH ), 'after a no-break space, in capitals' );
		self::assertSame( '8 1/4 in', UnitSigns::inMarks( '8 1/4 po', self::FRENCH ), 'a mixed number' );
		self::assertSame( 'po', UnitSigns::inMarks( 'po', self::FRENCH ), 'a sign alone is no measure' );
		self::assertSame( '8,25 po mm', UnitSigns::inMarks( '8,25 po mm', self::FRENCH ), 'a sign not at the end' );
		self::assertSame( '54 mm', UnitSigns::inMarks( '54 mm', self::FRENCH ), 'a sign that is its mark is the parser\'s' );
		self::assertSame( '7 pouces', UnitSigns::inMarks( '7 pouces', self::FRENCH ), 'another word' );
		self::assertSame( '8 IN', UnitSigns::inMarks( '8 IN', array( 'in' => 'IN' ) ), 'a sign that is its mark in capitals is still the parser\'s' );
		self::assertSame( '8 in', UnitSigns::inMarks( '8 po.', array( 'in' => 'po.' ) ), 'a sign read as it is written' );
		self::assertSame( '8 pox', UnitSigns::inMarks( '8 pox', array( 'in' => 'po.' ) ), 'its point a point' );
	}

	public function test_only_a_measure_reads_the_sign(): void {
		self::assertSame( '8,25 in', UnitSigns::typedWith( SpecKey::DeckWidth, '8,25 po', self::FRENCH ) );
		self::assertSame( 'Tempo', UnitSigns::typedWith( SpecKey::Baseplate, 'Tempo', self::FRENCH ), 'a choice as typed' );
		self::assertSame( '8.25 in', UnitSigns::typed( SpecKey::DeckWidth, '8.25 in' ) );
	}

	public function test_in_english_the_signs_are_the_marks_and_nothing_changes(): void {
		self::assertSame(
			array(
				'in' => 'in',
				'mm' => 'mm',
			),
			UnitSigns::signs()
		);
		self::assertSame( 'in', UnitSigns::sign( Unit::Inch ) );
		self::assertSame( 'mm', UnitSigns::sign( Unit::Millimetre ) );
		self::assertSame( '8.25 in', UnitSigns::marked( '8.25 in' ) );
	}
}
