<?php
/**
 * How a time is kept in the plugin's tables and copies.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Time;

use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S2-13: the specs index and the saved builds each wrote a time their own way. One writer and one
 * reader: UTC, to the second, with no zone written (D-1821).
 */
final class MomentTest extends TestCase {

	public function test_a_time_is_kept_in_utc_to_the_second(): void {
		$at = new DateTimeImmutable( '2026-12-03 09:15:30.75', new DateTimeZone( 'America/Toronto' ) );
		self::assertSame( '2026-12-03 14:15:30', Moment::write( $at ) );
		self::assertSame( 'America/Toronto', $at->getTimezone()->getName(), 'the time given is left as it was' );
	}

	public function test_a_kept_time_reads_back_in_utc(): void {
		$back = Moment::read( '2026-12-03 14:15:30' );
		self::assertNotNull( $back );
		self::assertSame( 'UTC', $back->getTimezone()->getName() );
		self::assertSame( '2026-12-03T14:15:30+00:00', $back->format( DATE_ATOM ) );
	}

	public function test_what_is_no_kept_time_reads_as_none(): void {
		// The 1.14.0 rotation's ROT-D-5: a time that names no real day or hour read as another, rolled over.
		foreach ( array( null, 1733220930, '', '3 December 2026', '2026-12-03', '2026-02-30 10:00:00', '0000-00-00 00:00:00', '2026-13-01 00:00:00', '2026-12-03 25:61:61' ) as $kept ) {
			self::assertNull( Moment::read( $kept ), var_export( $kept, true ) );
		}
	}

	// Every file of src/, read by SourceCode, where a hand list of two was (the 1.11.0 release audit's ALL-K4-10).
	public function test_no_class_writes_a_time_its_own_way(): void {
		self::assertSame( array( 'Domain/Time/Moment.php' ), SourceCode::holding( "'Y-m-d H:i:s'" ) );
	}
}
