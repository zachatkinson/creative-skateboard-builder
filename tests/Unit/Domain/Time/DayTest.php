<?php
/**
 * A day's seconds and an inch's micrometres, each with one home in the domain.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Time;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Time\Day;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-B-3 and ALL-B-4 (D-3323): `UnorderedDays` and `GraphicRetention` each wrote a day's seconds,
 * and `GraphicLine` an inch's micrometres beside `ArtSize::INCH`. Each is written once.
 */
final class DayTest extends TestCase {

	public function test_a_day_and_an_inch_are_each_written_once_in_the_domain(): void {
		self::assertSame( 24 * 60 * 60, Day::SECONDS );
		self::assertSame( 254 * 100, ArtSize::INCH );
		$root   = __DIR__ . '/../../../../src/Domain';
		$copies = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$name = substr( (string) $file, strlen( $root ) + 1 );
			foreach ( array( '86400' => 'Time/Day.php', '25400' => 'Graphic/ArtSize.php' ) as $number => $home ) {
				if ( $name !== $home && 1 === preg_match( '/\b' . $number . '\b/', (string) file_get_contents( (string) $file ) ) ) {
					$copies[] = $name . ': ' . $number;
				}
			}
		}
		self::assertSame( array(), $copies );
	}
}
