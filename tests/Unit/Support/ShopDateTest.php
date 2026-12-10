<?php
/**
 * ShopDate.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\ShopDate;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The lane audit's minor 5 (D-2744): a moment is dated as the shop writes dates, in the site's time zone, by one rule
 * that My builds' build and its graphic's line both read.
 */
#[CoversClass( ShopDate::class )]
final class ShopDateTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_timezone'] );
	}

	public function test_a_moment_is_the_day_it_is_in_the_sites_time_zone(): void {
		$moment = new DateTimeImmutable( '2026-12-09T03:00:00Z' );
		self::assertSame( 'December 9, 2026', ShopDate::of( $moment ) );
		$GLOBALS['cbuild_test_timezone'] = 'America/Toronto';
		self::assertSame( 'December 8, 2026', ShopDate::of( $moment ), 'ten at night the day before, in Toronto' );
		self::assertSame( 'December 8, 2026', ShopDate::of( new DateTimeImmutable( '2026-12-08T22:00:00', new \DateTimeZone( 'America/Toronto' ) ) ), 'a moment given in a zone of its own, read as the same moment' );
	}
}
