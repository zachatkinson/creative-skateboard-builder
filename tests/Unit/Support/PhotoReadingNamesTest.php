<?php
/**
 * The names a photo's readings are kept under.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\PhotoReadingNames;
use CreativeBranding\SkateboardBuilder\Support\PhotoReadings;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's W5-4 (D-3911): the adapter and the uninstall built these names apart, and the uninstall's
 * test built a third copy, so a change to the adapter's names would have left its transients behind with the test
 * still green. The names are the ones 1.8.0 to 1.12.0 kept, so a shop's readings are still found.
 */
final class PhotoReadingNamesTest extends TestCase {

	public function test_a_reading_is_kept_under_its_kind_and_its_photo(): void {
		self::assertSame( 'cbuild_wheel_face_7', PhotoReadingNames::kept( PhotoReadings::WHEEL_FACE, 7 ) );
		self::assertSame( 'cbuild_pack_split_12', PhotoReadingNames::kept( PhotoReadings::PACK_SPLIT, 12 ) );
	}

	public function test_the_hours_reading_is_kept_under_its_kind_seen_and_its_photo(): void {
		self::assertSame( 'cbuild_wheel_face_seen_7', PhotoReadingNames::seen( PhotoReadings::WHEEL_FACE, 7 ) );
		self::assertSame( 'cbuild_part_colour_seen_12', PhotoReadingNames::seen( PhotoReadings::PART_COLOUR, 12 ) );
	}
}
