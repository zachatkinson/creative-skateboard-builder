<?php
/**
 * GdMemory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GdMemory;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * D-2238: under GD the pixels a request has room for are its image memory less what it uses and the margin, at the
 * bytes a pixel the benchmark measured.
 */
final class GdMemoryTest extends TestCase {

	private const MB = 1048576;

	public function test_the_room_is_the_memory_left_past_the_margin_at_nine_bytes_a_pixel(): void {
		self::assertSame( 9, GdMemory::BYTES_PER_PIXEL );
		self::assertSame( 32 * self::MB, GdMemory::MARGIN );
		// WordPress's 256 MB for image work, a request using 64 MB: (256 - 64 - 32) MB over 9 bytes.
		self::assertSame( intdiv( 160 * self::MB, 9 ), GdMemory::pixels( 256 * self::MB, 64 * self::MB ) );
		self::assertSame( 18641351, GdMemory::pixels( 256 * self::MB, 64 * self::MB ) );
		self::assertSame( 1, GdMemory::pixels( 9 + 32 * self::MB + 100, 100 ), 'nine bytes past the margin is a pixel' );
		self::assertSame( 0, GdMemory::pixels( 8 + 32 * self::MB + 100, 100 ), 'eight is none' );
	}

	public function test_a_request_past_its_margin_has_no_room_and_no_limit_holds_nothing(): void {
		self::assertSame( 0, GdMemory::pixels( 64 * self::MB, 60 * self::MB ) );
		self::assertSame( 0, GdMemory::pixels( 0, 0 ), 'a limit of nothing' );
		self::assertNull( GdMemory::pixels( -1, 500 * self::MB ) );
	}

	// PERF-1 (D-2290): the limit image work runs under is the higher of PHP's and WordPress's for images, as
	// wp_raise_memory_limit( 'image' ) sets it, but only where PHP's may change; a host that pins memory_limit keeps it.
	public function test_the_image_limit_is_the_higher_where_php_can_raise_it_and_php_s_own_where_it_cannot(): void {
		self::assertSame( 256 * self::MB, GdMemory::limit( 128 * self::MB, 256 * self::MB, true ) );
		self::assertSame( 512 * self::MB, GdMemory::limit( 512 * self::MB, 256 * self::MB, true ), 'never lowered' );
		self::assertSame( 128 * self::MB, GdMemory::limit( 128 * self::MB, 256 * self::MB, false ), 'a pinned limit is the limit' );
		self::assertSame( -1, GdMemory::limit( -1, 256 * self::MB, false ), 'a pinned limit of none holds nothing' );
		self::assertSame( -1, GdMemory::limit( -1, 256 * self::MB, true ) );
		self::assertSame( -1, GdMemory::limit( 128 * self::MB, -1, true ), 'no limit for images, where PHP can take it' );
		self::assertSame( 128 * self::MB, GdMemory::limit( 128 * self::MB, -1, false ), 'but not where PHP cannot' );
	}

	// The 1.14.0 whole read's DOM-21: the floor is the megapixel sizes are named by, written once.
	public function test_the_floor_is_the_megapixel_the_sizes_are_named_by(): void {
		self::assertSame( UploadLimits::MEGAPIXEL, GdMemory::FLOOR );
		self::assertSame( array( 'Domain/Graphic/UploadLimits.php' ), SourceCode::matching( '/=\s*1000000\s*;/' ) );
	}
}
