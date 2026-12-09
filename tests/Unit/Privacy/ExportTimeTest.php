<?php
/**
 * A moment as a personal data export says it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Privacy\ExportTime;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Audit #13 (D-2231): a moment's date and time as the site writes them, in its zone, joined by the translatable
 * pattern.
 */
#[CoversClass( ExportTime::class )]
final class ExportTimeTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_options'], $GLOBALS['cbuild_test_timezone'] );
	}

	public function test_a_moment_is_its_date_at_its_time_as_the_site_writes_them(): void {
		$GLOBALS['cbuild_test_options']  = array(
			'date_format' => 'F j, Y',
			'time_format' => 'g:i a',
		);
		$GLOBALS['cbuild_test_timezone'] = 'Asia/Tokyo';
		self::assertSame( 'December 6, 2026 at 9:00 pm', ExportTime::of( new DateTimeImmutable( '2026-12-06 12:00:00 UTC' ) ) );
	}
}
