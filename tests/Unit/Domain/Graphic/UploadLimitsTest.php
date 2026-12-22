<?php
/**
 * UploadLimits.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GdMemory;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicHeader;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCountState;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCount;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The shop's limits on a shopper's graphic (spec: Your own graphic, Uploads (A1)): JPEG and PNG, 25 MB, 50 megapixels
 * and five a session by default (the owner's, 13 Dec 2026, D-3080), each read from the settings, and a file held to them before it is decoded.
 */
final class UploadLimitsTest extends TestCase {

	public function test_the_defaults_are_the_briefs(): void {
		$limits = UploadLimits::read( null );
		self::assertSame( array( GraphicType::Jpeg, GraphicType::Png ), $limits->types );
		self::assertSame( 25 * 1048576, $limits->bytes );
		self::assertSame( 50000000, $limits->pixels );
		self::assertSame( 5, $limits->count );
		self::assertSame( 30, $limits->hourly );
		self::assertSame( 200, $limits->site );
	}

	public function test_the_hourly_and_site_limits_are_settings_in_their_ranges(): void {
		$set = UploadLimits::read( array( 'graphic_hourly' => 7, 'graphic_site_count' => 50 ) );
		self::assertSame( array( 7, 50 ), array( $set->hourly, $set->site ) );
		$least = UploadLimits::read( array( 'graphic_hourly' => 1, 'graphic_site_count' => 10 ) );
		self::assertSame( array( 1, 10 ), array( $least->hourly, $least->site ) );
		$most = UploadLimits::read( array( 'graphic_hourly' => 500, 'graphic_site_count' => 10000 ) );
		self::assertSame( array( 500, 10000 ), array( $most->hourly, $most->site ) );
		foreach ( array( array( 0, 9 ), array( 501, 10001 ), array( '7', '50' ) ) as [ $hourly, $site ] ) {
			$out = UploadLimits::read( array( 'graphic_hourly' => $hourly, 'graphic_site_count' => $site ) );
			self::assertSame( array( 30, 200 ), array( $out->hourly, $out->site ), 'out of range reads as the default' );
		}
	}

	// SEC-4 (D-2298): once the new graphic is counted, the site is past its count only above it, not at it.
	public function test_the_site_is_past_its_count_only_above_it(): void {
		$limits = UploadLimits::read( array( 'graphic_site_count' => 10 ) );
		self::assertSame( array( false, false, true ), array( $limits->pastSite( 9 ), $limits->pastSite( 10 ), $limits->pastSite( 11 ) ) );
	}

	public function test_a_filter_sets_the_hourly_and_site_limits_within_their_ranges(): void {
		$shop = UploadLimits::read( array() );
		$set  = $shop->filtered( array( 'hourly' => 1, 'site' => 10 ) );
		self::assertSame( array( 1, 10 ), array( $set->hourly, $set->site ) );
		$most = $shop->filtered( array( 'hourly' => 500, 'site' => 10000 ) );
		self::assertSame( array( 500, 10000 ), array( $most->hourly, $most->site ) );
		$out = $shop->filtered( array( 'hourly' => 501, 'site' => 9 ) );
		self::assertSame( array( 30, 200 ), array( $out->hourly, $out->site ) );
		$out = $shop->filtered( array( 'hourly' => 0, 'site' => 10001 ) );
		self::assertSame( array( 30, 200 ), array( $out->hourly, $out->site ) );
	}

	// Audit #4, spec review S2 (D-2222): no more bytes than the host takes in one upload, so the words name its limit.
	public function test_the_bytes_are_held_to_the_hosts_upload_limit(): void {
		$limits = UploadLimits::read( array( 'graphic_megabytes' => 10, 'graphic_hourly' => 7, 'graphic_site_count' => 70, 'graphic_count' => 3 ) );
		$held   = $limits->within( 2097152 );
		self::assertSame( 2097152, $held->bytes );
		self::assertSame( array( $limits->types, $limits->pixels, 3, 7, 70 ), array( $held->types, $held->pixels, $held->count, $held->hourly, $held->site ), 'the rest as they were' );
		self::assertSame( $limits, $limits->within( 10485760 ), 'a host that takes the setting leaves it' );
		self::assertSame( $limits, $limits->within( 10485761 ), 'and one that takes more' );
		self::assertSame( 10485759, $limits->within( 10485759 )->bytes, 'a byte under' );
		self::assertSame( $limits, $limits->within( 0 ), 'a host that names no limit leaves it' );
		self::assertSame( $limits, $limits->within( -1 ) );
		self::assertSame( 1, $limits->within( 1 )->bytes );
	}

	// D-2238: under GD the request's memory may hold the pixels below the setting, with its own refusal.
	public function test_the_memory_holds_the_pixels_below_the_setting_with_its_own_refusal(): void {
		$limits = UploadLimits::read( array( 'graphic_megapixels' => 30, 'graphic_hourly' => 7, 'graphic_site_count' => 70, 'graphic_count' => 3 ) );
		self::assertNull( $limits->memory );
		self::assertSame( 30000000, $limits->most() );
		$held = $limits->inMemory( 2000000 );
		self::assertSame( array( 2000000, 2000000, 30000000 ), array( $held->memory, $held->most(), $held->pixels ), 'the setting is kept and said' );
		self::assertSame( array( $limits->types, $limits->bytes, 3, 7, 70 ), array( $held->types, $held->bytes, $held->count, $held->hourly, $held->site ) );
		self::assertSame( $limits, $limits->inMemory( null ), 'Imagick, or no memory limit' );
		self::assertSame( $limits, $limits->inMemory( 30000000 ), 'room for the setting' );
		self::assertSame( 29999999, $limits->inMemory( 29999999 )->memory, 'a pixel under' );
		self::assertSame( 0, $limits->inMemory( 0 )->most() );
		self::assertSame( 2000000, $held->within( 1000 )->memory, 'kept as the bytes are held' );
		self::assertSame( 2000000, $held->filtered( array( 'hourly' => 9 ) )->memory, 'and as a filter answers' );
		self::assertSame( GraphicType::Png, $held->accepted( 10, new GraphicHeader( GraphicType::Png, 2000, 1000 ) ), 'at the room' );
		try {
			$held->accepted( 10, new GraphicHeader( GraphicType::Png, 2000, 1001 ) );
			self::fail( 'A pixel past the room was taken.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Memory, $refused->reason );
			self::assertSame( UploadRefusal::Memory->value, $refused->getMessage(), 'its message is the reason\'s code, never a sentence (D-3867)' );
		}
		try {
			$held->accepted( 10, new GraphicHeader( GraphicType::Png, 6000, 5001 ) );
			self::fail( 'A file past the setting was taken.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Pixels, $refused->reason, 'past the setting is the setting\'s refusal' );
		}
	}

	// D-2240: below a megapixel the memory is all but used up, and a larger image is refused with its own reason, no
	// size named; an image within what is left is still taken.
	public function test_below_a_megapixel_the_memory_refuses_with_its_own_reason(): void {
		$limits = UploadLimits::read( array() );
		self::assertSame( 1000000, GdMemory::FLOOR );
		self::assertFalse( $limits->starved(), 'nothing held' );
		self::assertFalse( $limits->inMemory( 1000000 )->starved(), 'a megapixel is a size' );
		self::assertTrue( $limits->inMemory( 999999 )->starved() );
		self::assertTrue( $limits->inMemory( 0 )->starved() );
		$short = $limits->inMemory( 2000 );
		self::assertSame( GraphicType::Png, $short->accepted( 10, new GraphicHeader( GraphicType::Png, 50, 40 ) ), 'within what is left' );
		try {
			$short->accepted( 10, new GraphicHeader( GraphicType::Png, 50, 41 ) );
			self::fail( 'A pixel past the room was taken.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::MemoryShort, $refused->reason );
		}
		try {
			$limits->inMemory( 1000000 )->accepted( 10, new GraphicHeader( GraphicType::Png, 1000, 1001 ) );
			self::fail( 'A pixel past a megapixel\'s room was taken.' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Memory, $refused->reason, 'a megapixel is named' );
		}
	}

	public function test_the_site_is_full_at_its_limit(): void {
		$limits = UploadLimits::read( array( 'graphic_site_count' => 10 ) );
		self::assertFalse( $limits->siteFull( 9 ) );
		self::assertTrue( $limits->siteFull( 10 ) );
		self::assertTrue( $limits->siteFull( 11 ) );
	}

	// The lane audit's should-fix 4 (D-2742): the upload's refusal and the settings' count say full by one rule, at
	// the limit less one, at it and past it.
	public function test_the_upload_and_the_settings_count_say_full_by_one_rule(): void {
		$limits = UploadLimits::read( array( 'graphic_site_count' => 10 ) );
		foreach ( array( 9 => false, 10 => true, 11 => true ) as $held => $full ) {
			self::assertSame( $full, $limits->siteFull( $held ), (string) $held );
			self::assertSame( $full, SiteCountState::Full === ( new SiteCount( $held, 10 ) )->state(), (string) $held );
		}
	}

	public function test_the_settings_set_each_limit(): void {
		$limits = UploadLimits::read(
			array(
				'graphic_megabytes'  => 20,
				'graphic_megapixels' => 50,
				'graphic_count'      => 3,
			)
		);
		self::assertSame( 20 * 1048576, $limits->bytes );
		self::assertSame( 50000000, $limits->pixels );
		self::assertSame( 3, $limits->count );
	}

	/**
	 * @return iterable<string, array{mixed}>
	 */
	public static function notSettings(): iterable {
		yield 'text' => array( '20' );
		yield 'a fraction' => array( 2.5 );
		yield 'none' => array( 0 );
		yield 'below the least' => array( -1 );
		yield 'past the most' => array( 101 );
		yield 'true' => array( true );
	}

	#[DataProvider( 'notSettings' )]
	public function test_what_is_not_a_setting_reads_as_the_default( mixed $value ): void {
		$limits = UploadLimits::read(
			array(
				'graphic_megabytes'  => $value,
				'graphic_megapixels' => $value,
				'graphic_count'      => $value,
			)
		);
		self::assertSame( UploadLimits::read( array() )->toArray(), $limits->toArray() );
	}

	public function test_each_range_ends_where_it_says(): void {
		self::assertSame( 1, UploadLimits::whole( 1, 1, 50 ) );
		self::assertSame( 50, UploadLimits::whole( 50, 1, 50 ) );
		self::assertNull( UploadLimits::whole( 51, 1, 50 ) );
		self::assertNull( UploadLimits::whole( 0, 1, 50 ) );
		$most = UploadLimits::read(
			array(
				'graphic_megabytes'  => UploadLimits::MEGABYTES_MAX,
				'graphic_megapixels' => UploadLimits::MEGAPIXELS_MAX,
				'graphic_count'      => UploadLimits::COUNT_MAX,
			)
		);
		self::assertSame( array( 50 * 1048576, 100000000, 20 ), array( $most->bytes, $most->pixels, $most->count ) );
		$least = UploadLimits::read(
			array(
				'graphic_megabytes'  => 1,
				'graphic_megapixels' => 1,
				'graphic_count'      => 1,
			)
		);
		self::assertSame( array( 1048576, 1000000, 1 ), array( $least->bytes, $least->pixels, $least->count ) );
		self::assertNull( UploadLimits::whole( 21, UploadLimits::COUNT_MIN, UploadLimits::COUNT_MAX ) );
		self::assertNull( UploadLimits::whole( 101, UploadLimits::MEGAPIXELS_MIN, UploadLimits::MEGAPIXELS_MAX ) );
	}

	public function test_as_the_filter_is_given_them(): void {
		self::assertSame(
			array(
				'types'  => array( 'image/jpeg', 'image/png' ),
				'bytes'  => 26214400,
				'pixels' => 50000000,
				'count'  => 5,
				'hourly' => 30,
				'site'   => 200,
			),
			UploadLimits::read( array() )->toArray()
		);
	}

	public function test_a_filter_narrows_the_types_and_sets_the_limits(): void {
		$limits = UploadLimits::read( array() )->filtered(
			array(
				'types'  => array( 'image/png', 'image/svg+xml', 'image/png', 7 ),
				'bytes'  => 2048,
				'pixels' => 400,
				'count'  => 2,
			)
		);
		self::assertSame( array( GraphicType::Png ), $limits->types );
		self::assertSame( array( 2048, 400, 2 ), array( $limits->bytes, $limits->pixels, $limits->count ) );
	}

	/**
	 * @return iterable<string, array{mixed}>
	 */
	public static function notAnswers(): iterable {
		yield 'not an array' => array( 'everything' );
		yield 'nothing in it' => array( array() );
		yield 'every value wrong' => array(
			array(
				'types'  => array( 'image/gif', 'application/pdf' ),
				'bytes'  => 0,
				'pixels' => '30000000',
				'count'  => 21,
			),
		);
		yield 'nothing set' => array(
			array(
				'bytes'  => 0,
				'pixels' => 0,
				'count'  => 0,
			),
		);
		yield 'past the most' => array(
			array(
				'types'  => 'image/png',
				'bytes'  => 50 * 1048576 + 1,
				'pixels' => 100000001,
				'count'  => 0,
			),
		);
	}

	#[DataProvider( 'notAnswers' )]
	public function test_a_filters_answer_that_is_not_a_limit_keeps_the_shops( mixed $answer ): void {
		$shop = UploadLimits::read( array( 'graphic_count' => 3 ) );
		self::assertSame( $shop->toArray(), $shop->filtered( $answer )->toArray() );
	}

	public function test_a_filter_may_set_each_limit_to_its_most(): void {
		$limits = UploadLimits::read( array() )->filtered(
			array(
				'bytes'  => 50 * 1048576,
				'pixels' => 100000000,
				'count'  => 20,
			)
		);
		self::assertSame( array( 50 * 1048576, 100000000, 20 ), array( $limits->bytes, $limits->pixels, $limits->count ) );
		$least = UploadLimits::read( array() )->filtered(
			array(
				'bytes'  => 1,
				'pixels' => 1,
				'count'  => 1,
			)
		);
		self::assertSame( array( 1, 1, 1 ), array( $least->bytes, $least->pixels, $least->count ) );
	}

	/**
	 * @return iterable<string, array{int, ?GraphicType, int, int, ?UploadRefusal}>
	 */
	public static function files(): iterable {
		yield 'a JPEG within every limit' => array( 1000, GraphicType::Jpeg, 2700, 9900, null );
		yield 'a PNG at the limits exactly' => array( 26214400, GraphicType::Png, 6250, 8000, null );
		yield 'an empty file' => array( 0, GraphicType::Png, 10, 10, UploadRefusal::Missing );
		yield 'a byte over 25 MB' => array( 26214401, GraphicType::Png, 10, 10, UploadRefusal::Bytes );
		yield 'over 25 MB and no image' => array( 26214401, null, 0, 0, UploadRefusal::Bytes );
		yield 'not JPEG or PNG' => array( 1000, null, 10, 10, UploadRefusal::Type );
		yield 'no size in its header' => array( 1000, GraphicType::Png, 0, 10, UploadRefusal::Unreadable );
		yield 'no height in its header' => array( 1000, GraphicType::Png, 10, 0, UploadRefusal::Unreadable );
		yield 'a pixel over 50 megapixels' => array( 1000, GraphicType::Png, 50000001, 1, UploadRefusal::Pixels );
		yield 'a bomb, 20,000 pixels square' => array( 1000, GraphicType::Png, 20000, 20000, UploadRefusal::Pixels );
	}

	#[DataProvider( 'files' )]
	public function test_a_file_is_held_to_the_limits_before_it_is_decoded( int $bytes, ?GraphicType $type, int $width, int $height, ?UploadRefusal $refusal ): void {
		self::assertSame( $refusal, self::refusal( UploadLimits::read( array() ), $bytes, $type, $width, $height ) );
	}

	public function test_a_type_the_filter_took_away_is_refused(): void {
		$limits = UploadLimits::read( array() )->filtered( array( 'types' => array( 'image/png' ) ) );
		self::assertSame( UploadRefusal::Type, self::refusal( $limits, 1000, GraphicType::Jpeg, 10, 10 ) );
		self::assertNull( self::refusal( $limits, 1000, GraphicType::Png, 10, 10 ) );
	}

	public function test_the_byte_limit_is_the_shops(): void {
		$limits = UploadLimits::read( array( 'graphic_megabytes' => 1 ) );
		self::assertNull( self::refusal( $limits, 1048576, GraphicType::Png, 10, 10 ) );
		self::assertSame( UploadRefusal::Bytes, self::refusal( $limits, 1048577, GraphicType::Png, 10, 10 ) );
		$pixels = UploadLimits::read( array( 'graphic_megapixels' => 1 ) );
		self::assertNull( self::refusal( $pixels, 10, GraphicType::Png, 1000, 1000 ) );
		self::assertSame( UploadRefusal::Pixels, self::refusal( $pixels, 10, GraphicType::Png, 1001, 1000 ) );
	}

	public function test_each_type_is_named_by_its_mime_type_and_its_file_ending(): void {
		self::assertSame( 'jpg', GraphicType::Jpeg->extension() );
		self::assertSame( 'png', GraphicType::Png->extension() );
		self::assertSame( GraphicType::Jpeg, GraphicType::tryFrom( 'image/jpeg' ) );
	}

	public function test_an_accepted_file_is_its_type(): void {
		self::assertSame( GraphicType::Jpeg, UploadLimits::read( array() )->accepted( 10, new GraphicHeader( GraphicType::Jpeg, 1, 1 ) ) );
		self::assertSame( GraphicType::Png, UploadLimits::read( array() )->accepted( 10, new GraphicHeader( GraphicType::Png, 1, 1 ) ) );
		self::assertSame( array( null, 0, 0 ), array( GraphicHeader::none()->type, GraphicHeader::none()->width, GraphicHeader::none()->height ) );
	}

	/**
	 * Why a file is refused, or null where it is taken.
	 *
	 * @param UploadLimits     $limits The limits.
	 * @param int              $bytes  Its size.
	 * @param GraphicType|null $type   Its type.
	 * @param int              $width  Its width.
	 * @param int              $height Its height.
	 */
	private static function refusal( UploadLimits $limits, int $bytes, ?GraphicType $type, int $width, int $height ): ?UploadRefusal {
		try {
			$limits->accepted( $bytes, new GraphicHeader( $type, $width, $height ) );
			return null;
		} catch ( GraphicRefused $refused ) {
			return $refused->reason;
		}
	}
}
