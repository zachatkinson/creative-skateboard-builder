<?php
/**
 * SpecMeasureWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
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
}
