<?php
/**
 * PrintFloor.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFloor;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use PHPUnit\Framework\TestCase;

/**
 * #323 (D-3171, D-3182): the fewest dots an inch the shop takes is a setting of its own, 100 unless it sets another,
 * from 50 to the sharp line; one stored out of that range reads as 100.
 */
final class PrintFloorTest extends TestCase {

	public function test_the_floor_is_the_shops_setting_in_its_range(): void {
		self::assertSame( 'graphic_least_dpi', PrintFloor::KEY );
		self::assertSame( array( 50, PrintBand::SHARP, PrintBand::SOFT ), PrintSettings::WHOLE[ PrintFloor::KEY ] );
		self::assertSame( 100, PrintFloor::of( PrintSettings::read( array() ) ) );
		self::assertSame( 150, PrintFloor::of( PrintSettings::read( array( 'graphic_least_dpi' => 150 ) ) ) );
		self::assertSame( 50, PrintFloor::of( PrintSettings::read( array( 'graphic_least_dpi' => 50 ) ) ) );
		self::assertSame( 200, PrintFloor::of( PrintSettings::read( array( 'graphic_least_dpi' => 200 ) ) ) );
		self::assertSame( 100, PrintFloor::of( PrintSettings::read( array( 'graphic_least_dpi' => 49 ) ) ), 'under the range' );
		self::assertSame( 100, PrintFloor::of( PrintSettings::read( array( 'graphic_least_dpi' => 201 ) ) ), 'past the sharp line' );
	}

	public function test_the_floor_is_taken_from_the_screen_in_its_range(): void {
		$stored = PrintSettings::read( array() );
		self::assertSame( 120, PrintFloor::of( PrintSettings::sent( array( 'graphic_least_dpi' => '120' ), $stored )['settings'] ?? $stored ) );
		self::assertSame( array( 'graphic_least_dpi' => 'graphic_least_dpi_invalid' ), PrintSettings::sent( array( 'graphic_least_dpi' => '201' ), $stored )['wrong'] );
		self::assertSame( array( 'graphic_least_dpi' => 'graphic_least_dpi_invalid' ), PrintSettings::sent( array( 'graphic_least_dpi' => '49' ), $stored )['wrong'] );
	}

	// The 1.11.0 audit's ALL-B-2 (D-3324): in the update's request, 1.10.0's PrintSettings, whose WHOLE lacks the floor,
	// may already be loaded when this release's PrintFloor is. Its settings then hold no floor, which reads as the band's
	// own, not as 0, which would take every graphic.
	public function test_settings_that_hold_no_floor_read_as_the_bands_own(): void {
		$class    = new \ReflectionClass( PrintSettings::class );
		$settings = $class->newInstanceWithoutConstructor();
		$class->getConstructor()?->invoke( $settings, array( 'graphic_print_dpi' => 300 ) );
		self::assertSame( 100, PrintFloor::of( $settings ) );
	}
}

