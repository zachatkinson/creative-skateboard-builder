<?php
/**
 * GraphicWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use PHPUnit\Framework\TestCase;

/**
 * Each refusal of an upload says why and what to do, with the shop's own limits, and has its status (spec: Your own
 * graphic, Failure).
 */
final class GraphicWordsTest extends TestCase {

	public function test_each_refusal_says_why_and_what_to_do_with_the_shops_limits(): void {
		$limits = UploadLimits::read( array( 'graphic_megabytes' => 12, 'graphic_megapixels' => 25, 'graphic_count' => 3, 'graphic_hourly' => 4 ) );
		self::assertSame(
			array(
				'Choose a JPEG or PNG image to upload.',
				'This file is over 12 MB. Save a smaller copy and upload that.',
				'This file isn\'t a JPEG or PNG image. Save it as one and upload it again.',
				'This image is over 25 megapixels. Save a smaller copy and upload that.',
				'This image couldn\'t be read or saved. Save it again as a JPEG or PNG and upload it, or try another.',
				'You can keep 3 graphics at a time, and each of yours is part of an order, so no other can be added.',
				'Your visit to the shop couldn\'t be kept. Allow cookies for this site and try again.',
				'This build doesn\'t take your own graphic.',
				'You can upload 4 graphics an hour. Try again later.',
				'This shop can\'t take more graphics right now. Try again tomorrow.',
			),
			array_map( static fn( UploadRefusal $reason ): string => GraphicWords::refused( $reason, $limits ), UploadRefusal::cases() )
		);
		self::assertSame( 'You can upload 1 graphic an hour. Try again later.', GraphicWords::refused( UploadRefusal::Hourly, UploadLimits::read( array( 'graphic_hourly' => 1 ) ) ) );
		self::assertSame( 'You can keep 1 graphic at a time, and it is part of an order, so no other can be added.', GraphicWords::refused( UploadRefusal::Full, UploadLimits::read( array( 'graphic_count' => 1 ) ) ) );
	}

	// Audit #11 (D-2229): a stale form or request says to reload, not to allow cookies.
	public function test_a_stale_request_says_to_reload_the_page(): void {
		self::assertSame( 'This page has been open too long. Reload it and try again.', GraphicWords::stale() );
	}

	// Audit #8 (D-2226): Remove graphic says what happened and what can come next, once.
	public function test_remove_graphic_says_it_is_off_the_deck(): void {
		self::assertSame( 'Graphic removed from the deck. You can upload another image.', GraphicWords::removed() );
	}

	// Audit #4, spec review S2 (D-2222): where the script can read no answer, the view's fixed sentence names the limit.
	public function test_an_upload_with_no_answer_to_read_says_to_check_the_connection_and_the_size(): void {
		self::assertSame( "Your image didn't reach the shop. Check your connection and that the file is 10 MB or less, then try again.", GraphicWords::failed( UploadLimits::read( array() ) ) );
		self::assertSame( "Your image didn't reach the shop. Check your connection and that the file is 1.5 MB or less, then try again.", GraphicWords::failed( UploadLimits::read( array() )->within( 1572864 ) ) );
		self::assertSame( "Your image didn't reach the shop. Check your connection and that the file is 2 MB or less, then try again.", GraphicWords::failed( UploadLimits::read( array() )->within( 2097152 ) ) );
	}

	public function test_a_limit_a_filter_narrowed_to_part_of_a_megabyte_is_said_with_one_decimal(): void {
		$limits = UploadLimits::read( array() )->filtered( array( 'bytes' => 1572864, 'pixels' => 1500000 ) );
		self::assertSame( 'This file is over 1.5 MB. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Bytes, $limits ) );
		self::assertSame( 'This image is over 2 megapixels. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Pixels, $limits ), 'whole megapixels' );
		self::assertSame( 'This file is over 2 MB. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Bytes, UploadLimits::read( array() )->filtered( array( 'bytes' => 2097152 ) ) ) );
	}

	public function test_each_refusal_has_its_status(): void {
		self::assertSame(
			array( 400, 413, 415, 413, 422, 409, 400, 404, 429, 503 ),
			array_map( static fn( UploadRefusal $reason ): int => GraphicWords::status( $reason ), UploadRefusal::cases() )
		);
	}
}
