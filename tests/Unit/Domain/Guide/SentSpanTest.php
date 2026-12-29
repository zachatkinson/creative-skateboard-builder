<?php
/**
 * A span from sizes sent from outside the domain.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Guide\SentSpan;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 rotation's ROT-D-4: `cbuild_guided_start` answering wheels from 60 mm to 50 mm made a span that held
 * nothing, so the guided start offered no ready build.
 */
final class SentSpanTest extends TestCase {

	public function test_a_largest_below_the_smallest_is_left_out(): void {
		$span = SentSpan::of( Measure::millimetres( 600000 ), Measure::millimetres( 500000 ) );
		self::assertNull( $span->to );
		self::assertTrue( $span->holds( Measure::millimetres( 600000 ) ) );
		self::assertTrue( $span->holds( Measure::millimetres( 650000 ) ) );
		self::assertFalse( $span->holds( Measure::millimetres( 550000 ) ) );
	}

	public function test_a_span_in_order_is_kept_both_ends_and_one_size(): void {
		$from = Measure::millimetres( 520000 );
		$to   = Measure::millimetres( 560000 );
		self::assertSame( $to, SentSpan::of( $from, $to )->to );
		self::assertSame( $from, SentSpan::of( $from, $from )->to, 'from 52 mm to 52 mm' );
		self::assertNull( SentSpan::of( $from, null )->to );
		self::assertSame( $from, SentSpan::of( $from, null )->from );
		$inches = Measure::inches( 21000 );
		self::assertSame( $inches, SentSpan::of( $from, $inches )->to, '2.1 in is past 52 mm' );
		self::assertNull( SentSpan::of( $from, Measure::inches( 20000 ) )->to, '2 in is below 52 mm' );
	}

	public function test_the_guided_start_reads_the_filters_wheels_so(): void {
		self::assertContains( 'Front/GuidedStart.php', SourceCode::holding( 'SentSpan::of(' ) );
	}
}
