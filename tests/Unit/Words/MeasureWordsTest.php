<?php
/**
 * A length, or a range of them, as a person reads it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;
use CreativeBranding\SkateboardBuilder\Words\RangeWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's TEST-1: a span's three forms, which no unit test read, so Infection mutated none of
 * them. A length's own cases are WordsTest's.
 */
#[CoversClass( MeasureWords::class )]
#[UsesClass( RangeWords::class )]
final class MeasureWordsTest extends TestCase {

	public function test_a_span_is_one_size_to_another_one_alone_or_one_and_larger(): void {
		$fifty = Measure::millimetres( 500000 );
		$four  = Measure::millimetres( 540000 );
		self::assertSame( RangeWords::of( "50\u{00A0}mm", "54\u{00A0}mm" ), MeasureWords::span( new Span( $fifty, $four ) ) );
		self::assertSame( "50\u{00A0}mm", MeasureWords::span( new Span( $fifty, Measure::millimetres( 500000 ) ) ), 'from a size to itself' );
		self::assertSame( "59\u{00A0}mm and larger", MeasureWords::span( new Span( Measure::millimetres( 590000 ), null ) ) );
	}
}
