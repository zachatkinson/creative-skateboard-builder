<?php
/**
 * SettingRanges.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SettingRanges;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 release audit's DRY finding 8 (D-3730): both settings read their ranges in one loop, and name the code of
 * a setting sent wrong by one suffix.
 */
#[CoversClass( SettingRanges::class )]
final class SettingRangesTest extends TestCase {

	public function test_each_setting_is_a_whole_number_in_its_range_or_its_default(): void {
		$ranges = array(
			'a' => array( 1, 10, 5 ),
			'b' => array( 20, 30, 25 ),
			'c' => array( 1, 10, 7 ),
		);
		self::assertSame( array( 'a' => 10, 'b' => 25, 'c' => 7 ), SettingRanges::read( $ranges, array( 'a' => 10, 'b' => 31, 'c' => '3' ) ), 'in range kept, out of range or text the default' );
		self::assertSame( array( 'a' => 5, 'b' => 25, 'c' => 7 ), SettingRanges::read( $ranges, array() ) );
		self::assertSame( array( 'a' => 1, 'b' => 30, 'c' => 7 ), SettingRanges::read( $ranges, array( 'a' => 1, 'b' => 30 ) ), 'the ends are in the range' );
		self::assertSame( array( 'a' => 5, 'b' => 25, 'c' => 7 ), SettingRanges::read( $ranges, array( 'a' => 0, 'b' => 19, 'c' => 11 ) ), 'one past either end is not' );
	}

	public function test_both_settings_name_a_wrong_one_by_the_same_suffix(): void {
		self::assertSame( '_invalid', SettingRanges::INVALID );
		self::assertSame( array( 1, 500 ), GraphicSettings::rangeOf( 'graphic_hourly' . SettingRanges::INVALID ) );
		self::assertSame( SettingRanges::INVALID, PrintSettings::INVALID );
	}
}
