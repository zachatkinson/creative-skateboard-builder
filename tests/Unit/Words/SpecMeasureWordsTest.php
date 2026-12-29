<?php
/**
 * SpecMeasureWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Source;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\FindingWords;
use CreativeBranding\SkateboardBuilder\Words\RiserWords;
use CreativeBranding\SkateboardBuilder\Words\SpecMeasureWords;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Numbers and units (D-1342, the 1.13.0 audit's W4-2, D-3915): bolts and risers are said in fractions, every other
 * length in decimals, by one rule the shopper's pages and the assembly ticket both ask.
 */
final class SpecMeasureWordsTest extends TestCase {

	public function test_bolts_and_risers_are_fractions_and_every_other_spec_or_none_a_decimal(): void {
		$seven_eighths = Measure::inches( 8750 );
		self::assertSame( '⅞″', SpecMeasureWords::of( $seven_eighths, SpecKey::BoltLength ), 'bolts' );
		self::assertSame( '⅞″', SpecMeasureWords::of( $seven_eighths, SpecKey::RiserThickness ), 'risers' );
		self::assertSame( '0.875″', SpecMeasureWords::of( $seven_eighths, SpecKey::DeckWidth ), 'a deck' );
		self::assertSame( '0.875″', SpecMeasureWords::of( $seven_eighths, null ), 'no spec' );
	}

	// The 1.14.0 whole read's SRV-73: the findings kept their own list of fractions, and the riser's label said one
	// itself. Only this rule and the graphic's lengths (`ArtInches`, SRV-77) choose fractions.
	public function test_no_other_words_choose_fractions(): void {
		self::assertSame( array( 'Words/ArtInches.php' ), SourceCode::matching( '/MeasureWords::measure\\([^;]*(?:, true \\)|in_array)/' ) );
	}

	public function test_a_findings_bolts_and_riser_are_said_in_fractions(): void {
		$finding = new Finding( RuleId::R3, Severity::Warn, MessageCode::WheelNeedsRiser, Source::Kit, array( SlotKey::TRUCKS, SlotKey::WHEELS ), array( 'riser' => Measure::inches( 1250 ), 'wheel_diameter' => Measure::millimetres( 560000 ) ) );
		self::assertStringEndsWith( ' wheels need ⅛″ risers with these trucks.', FindingWords::riserLead( $finding ) );
		self::assertSame( 'Too thin for your wheels, which need ⅛″', RiserWords::short( $finding ) );
	}
}
