<?php
/**
 * The kinds of reading kept of a photo.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\PhotoReadings;
use CreativeBranding\SkateboardBuilder\Support\PlainText;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): the readings' prefixes uninstall deletes, and markup read as plain text, which only the integration
 * suite read until --with-uncovered.
 */
final class PhotoReadingsTest extends TestCase {

	public function test_every_kind_of_reading_is_listed_once_in_its_order(): void {
		self::assertSame( array( 'wheel_face_', 'pack_split_', 'part_colour_' ), PhotoReadings::all() );
	}

	public function test_markup_reads_as_its_text_with_its_entities_written_out(): void {
		self::assertSame( 'Tom\'s "8.25″" & co', PlainText::of( '<strong>Tom&#039;s &quot;8.25″&quot;</strong> &amp; co' ) );
	}
}
