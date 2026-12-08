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
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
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
				'This shop takes images of up to 25 megapixels. Save a smaller copy and upload that.',
				// SEC-4 (D-2298): saved again for print, past the byte limit.
				'Saved for print, this image comes to over 12 MB. Save a smaller copy and upload that.',
				'This shop can\'t take this image just now. Try again later, or upload a smaller image.',
				'This shop can\'t take graphics right now. Try again later.',
			),
			array_map( static fn( UploadRefusal $reason ): string => GraphicWords::refused( $reason, $limits ), UploadRefusal::cases() )
		);
		self::assertSame( 'You can upload 1 graphic an hour. Try again later.', GraphicWords::refused( UploadRefusal::Hourly, UploadLimits::read( array( 'graphic_hourly' => 1 ) ) ) );
		self::assertSame( 'You can keep 1 graphic at a time, and it is part of an order, so no other can be added.', GraphicWords::refused( UploadRefusal::Full, UploadLimits::read( array( 'graphic_count' => 1 ) ) ) );
	}

	// Audit #14 (D-2232): the types named are the ones the shop takes, and the legend's lengths go through the inch's
	// pattern.
	public function test_the_types_named_are_the_ones_the_shop_takes(): void {
		$both = UploadLimits::read( array() );
		$png  = $both->filtered( array( 'types' => array( 'image/png' ) ) );
		self::assertSame( 'JPEG or PNG', GraphicWords::types( $both ) );
		self::assertSame( 'PNG', GraphicWords::types( $png ) );
		self::assertSame( 'JPEG', GraphicWords::types( $both->filtered( array( 'types' => array( 'image/jpeg' ) ) ) ) );
		self::assertSame( 'Print your own image on the underside of this deck. Upload a PNG, then place it.', GraphicWords::lead( $png ) );
		self::assertSame( 'Print your own image on the underside of this deck. Upload a JPEG or PNG, then place it.', GraphicWords::lead( $both ) );
		self::assertSame( 'Choose a PNG image to upload.', GraphicWords::refused( UploadRefusal::Missing, $png ) );
		self::assertSame( 'This file isn\'t a PNG image. Save it as one and upload it again.', GraphicWords::refused( UploadRefusal::Type, $png ) );
		self::assertSame( 'This image couldn\'t be read or saved. Save it again as a PNG and upload it, or try another.', GraphicWords::refused( UploadRefusal::Unreadable, $png ) );
		self::assertSame( 'This shop can\'t take graphics right now. Try again later.', GraphicWords::refused( UploadRefusal::Unavailable, $png ), 'the site\'s failure, not the file\'s (UPD-6, D-2277)' );
	}

	// D-2238: the memory's refusal names the largest size the shop takes here and what to do.
	public function test_a_graphic_past_the_memorys_room_is_told_the_largest_size_taken(): void {
		$held = UploadLimits::read( array() )->inMemory( 19500000 );
		self::assertSame( 'This shop takes images of up to 19.5 megapixels. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Memory, $held ) );
		self::assertSame( 413, GraphicAnswers::status( UploadRefusal::Memory ) );
	}

	public function test_the_legend_says_the_bleed_and_the_safe_area_in_inches(): void {
		self::assertSame( 'Dashed line: the bleed, ⅛″ past the cut line. Fill to it so no edge is left blank.', GraphicWords::bleed() );
		self::assertSame( 'Dotted line: the safe area, ¼″ inside the cut line. Keep words and faces inside it.', GraphicWords::safe() );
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
		// UX-9 (D-2293): 1,500,000 pixels said as 2 megapixels let a 1.8-megapixel image be "over 2 megapixels".
		self::assertSame( 'This image is over 1.5 megapixels. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Pixels, $limits ), 'one decimal where the limit needs it' );
		self::assertSame( 'This file is over 2 MB. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Bytes, UploadLimits::read( array() )->filtered( array( 'bytes' => 2097152 ) ) ) );
	}

	// COH-10 and UX-9 (D-2293): a limit is said in megabytes and megapixels one way everywhere: whole where it is
	// whole, else to one decimal, cut down, never rounded up, so the size named is never more than the shop takes.
	public function test_megabytes_and_megapixels_are_whole_or_one_decimal_never_rounded_up(): void {
		self::assertSame( '10', GraphicWords::megabytes( 10485760 ) );
		self::assertSame( '1.5', GraphicWords::megabytes( 1572864 ) );
		self::assertSame( '2.9', GraphicWords::megabytes( 3145727 ), 'just under 3 MB is not 3' );
		self::assertSame( '30', GraphicWords::megapixels( 30000000 ) );
		self::assertSame( '2.5', GraphicWords::megapixels( 2500000 ) );
		self::assertSame( '12.9', GraphicWords::megapixels( 12999999 ), 'just under 13 is not 13' );
		self::assertSame( '0', GraphicWords::megapixels( 0 ) );
		self::assertSame( '0.0', GraphicWords::megapixels( 99999 ) );
		self::assertSame( 'This image is over 2.5 megapixels. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Pixels, UploadLimits::read( array() )->filtered( array( 'pixels' => 2500000 ) ) ) );
	}

	// D-2306: a limit of one megapixel is said in the singular; any other, whole or not, in the plural. A size in
	// megabytes is said by its symbol, MB, which has no plural.
	public function test_one_megapixel_is_said_in_the_singular(): void {
		$one = UploadLimits::read( array() )->filtered( array( 'pixels' => 1000000 ) );
		self::assertSame( 'This image is over 1 megapixel. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Pixels, $one ) );
		self::assertSame( 'This shop takes images of up to 1 megapixel. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Memory, $one ) );
		self::assertSame( 'This file is over 1 MB. Save a smaller copy and upload that.', GraphicWords::refused( UploadRefusal::Bytes, UploadLimits::read( array() )->filtered( array( 'bytes' => 1048576 ) ) ) );
		self::assertSame( 1, GraphicWords::megapixelForm( 1000000 ) );
		self::assertSame( 30, GraphicWords::megapixelForm( 30000000 ) );
		self::assertSame( 0, GraphicWords::megapixelForm( 0 ) );
		self::assertSame( 2, GraphicWords::megapixelForm( 1500000 ), '1.5 is plural' );
		self::assertSame( 2, GraphicWords::megapixelForm( 1000001 ), 'just over one, said as 1.0, is plural' );
		self::assertSame( 2, GraphicWords::megapixelForm( 500000 ), '0.5 is plural' );
		self::assertSame( 13, GraphicWords::megapixelForm( 12999999 ), '12.9 takes the form of the next whole number' );
	}

	public function test_each_refusal_has_its_status(): void {
		self::assertSame(
			array( 400, 413, 415, 413, 422, 409, 400, 404, 429, 503, 413, 413, 503, 503 ),
			array_map( static fn( UploadRefusal $reason ): int => GraphicAnswers::status( $reason ), UploadRefusal::cases() )
		);
	}
}
