<?php
/**
 * A time said as the site's settings write a date and a time.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\SiteTime;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140): the date and the time in the site's formats and zone, or the plugin's own where the site
 * has none.
 */
#[CoversClass( SiteTime::class )]
final class SiteTimeTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_options'], $GLOBALS['cbuild_test_timezone'] );
	}

	public function test_a_time_is_said_in_the_sites_formats_and_zone(): void {
		$GLOBALS['cbuild_test_options']  = array(
			'date_format' => 'j F Y',
			'time_format' => 'g:i a',
		);
		$GLOBALS['cbuild_test_timezone'] = 'America/Toronto';
		self::assertSame( array( '6 December 2026', '7:30 pm' ), SiteTime::said( new \DateTimeImmutable( '2026-12-07 00:30:00 UTC' ) ) );
	}

	public function test_a_site_with_no_format_is_said_in_the_plugins(): void {
		$GLOBALS['cbuild_test_options'] = array( 'time_format' => '' );
		self::assertSame( array( '2026-12-07', '00:30' ), SiteTime::said( new \DateTimeImmutable( '2026-12-07 00:30:00 UTC' ) ) );
	}
}
