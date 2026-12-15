<?php
/**
 * A day's seconds, written once in all of `src/`.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Time;

use CreativeBranding\SkateboardBuilder\Domain\Time\Day;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\PartsUpkeep;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-9 (D-3560): `DayTest` held a day's seconds to one home in the domain, while five classes
 * outside it (the pictures' pruning, the picture folder, the photo answers, the graphics' purge and the parts' upkeep)
 * each wrote 86400 again. Every class reads `Day::SECONDS` but the two uninstall.php loads by path below the PHP
 * floor, without the autoloader: `Day` has a typed constant, which PHP 7.4 can't parse (gate 39, D-2002), so they keep
 * their own, held here to `Day::SECONDS`.
 */
final class DaySecondsTest extends TestCase {

	public function test_a_day_s_seconds_are_written_in_day_alone_but_below_the_floor(): void {
		self::assertSame( array( 'Domain/Time/Day.php', 'Port/GraphicJobs.php', 'Port/PartsUpkeep.php' ), SourceCode::matching( '/\b86400\b/' ) );
		self::assertSame( Day::SECONDS, GraphicJobs::EVERY );
		self::assertSame( Day::SECONDS, PartsUpkeep::UNREAD );
		$uninstall = SourceCode::code( 'uninstall.php' );
		foreach ( array( 'Port/GraphicJobs.php', 'Port/PartsUpkeep.php' ) as $file ) {
			self::assertStringContainsString( "require_once __DIR__ . '/src/" . $file . "'", $uninstall, $file . ' is loaded below the floor, or it reads Day' );
		}
	}
}
