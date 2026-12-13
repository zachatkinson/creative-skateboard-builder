<?php
/**
 * UnorderedDays.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicKept;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UnorderedDays;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.10.0 audit's ALL-C-2 (D-2973): the unordered clock is worked out in one place, which the retention, a
 * graphic's keeping and the daily run's sweep of leftover files all ask.
 */
#[CoversClass( UnorderedDays::class )]
final class UnorderedDaysTest extends TestCase {

	public function test_it_ends_the_shops_days_after_and_began_the_shops_days_before_to_the_second(): void {
		$retention = GraphicRetention::read( array( GraphicRetention::UNORDERED_KEY => 3 ) );
		$from      = new DateTimeImmutable( '2026-12-06 12:00:05', new DateTimeZone( 'UTC' ) );
		self::assertSame( '2026-12-09 12:00:05', UnorderedDays::end( $retention, $from )->format( 'Y-m-d H:i:s' ) );
		self::assertSame( '2026-12-03 12:00:05', UnorderedDays::began( $retention, $from )->format( 'Y-m-d H:i:s' ) );
		self::assertSame( 3 * 86400, UnorderedDays::end( $retention, $from )->getTimestamp() - $from->getTimestamp() );
		self::assertSame( 3 * 86400, $from->getTimestamp() - UnorderedDays::began( $retention, $from )->getTimestamp() );
		$week = GraphicRetention::read( null );
		self::assertSame( '2026-12-13 12:00:05', UnorderedDays::end( $week, $from )->format( 'Y-m-d H:i:s' ), 'the default, seven' );
		self::assertSame( '2026-11-29 12:00:05', UnorderedDays::began( $week, $from )->format( 'Y-m-d H:i:s' ) );
	}

	public function test_the_moment_keeps_its_time_zone(): void {
		$from = new DateTimeImmutable( '2026-12-06 12:00:00', new DateTimeZone( 'America/Toronto' ) );
		$week = GraphicRetention::read( null );
		self::assertSame( 'America/Toronto', UnorderedDays::end( $week, $from )->getTimezone()->getName() );
		self::assertSame( 'America/Toronto', UnorderedDays::began( $week, $from )->getTimezone()->getName() );
	}

	public function test_the_retention_a_graphics_keeping_and_the_sweeps_cut_off_are_the_one_clock(): void {
		$from = new DateTimeImmutable( '2026-12-06 12:00:00', new DateTimeZone( 'UTC' ) );
		foreach ( array( 1, 7, 365 ) as $days ) {
			$retention = GraphicRetention::read( array( GraphicRetention::UNORDERED_KEY => $days ) );
			$ends      = UnorderedDays::end( $retention, $from );
			self::assertEquals( $ends, $retention->endsAt( $from, false, null ), $days . ' days, as the retention says it' );
			self::assertEquals( $ends, ( new GraphicKept( $retention, $from, null, array() ) )->endsAt( array() ), 'as a graphic no order holds is kept' );
			self::assertEquals( $from, UnorderedDays::began( $retention, $ends ), 'and what came then is what the sweep takes at its end' );
		}
	}
}
