<?php
/**
 * The wheels' outer faces, read from their featured photos on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WpWheelFaces;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use Imagick;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * M15, the wheel faces: a wheel part's featured photo, single and face-on on white or nothing, gives its face, in
 * JPEG as the shops' photos are, or PNG; any other photo, or none, gives none. The answer is kept for the file.
 */
final class WheelFacesTest extends IntegrationTestCase {

	/**
	 * A wheel product whose featured photo is drawn: a red tread, a dark core and a bearing's hole, on white or clear.
	 *
	 * @param int    $across The wheel's width in the photo, of 800.
	 * @param int    $down   Its height.
	 * @param string $type   `jpeg` or `png`.
	 * @param bool   $clear  A clear ground, for PNG.
	 * @return int The product's ID.
	 */
	private static function wheel( int $across = 700, int $down = 700, string $type = 'jpeg', bool $clear = false ): int {
		$image = imagecreatetruecolor( 800, 800 );
		self::assertNotFalse( $image );
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		imagefill( $image, 0, 0, (int) ( $clear ? imagecolorallocatealpha( $image, 0, 0, 0, 127 ) : imagecolorallocate( $image, 255, 255, 255 ) ) );
		imagealphablending( $image, true );
		imagefilledellipse( $image, 400, 400, $across, $down, (int) imagecolorallocate( $image, 200, 30, 40 ) );
		imagefilledellipse( $image, 400, 400, intdiv( $across * 6, 10 ), intdiv( $down * 6, 10 ), (int) imagecolorallocate( $image, 60, 60, 60 ) );
		imagefilledellipse( $image, 400, 400, intdiv( $across, 5 ), intdiv( $down, 5 ), (int) imagecolorallocate( $image, 255, 255, 255 ) );
		$path = sys_get_temp_dir() . '/cbuild-wheel-' . wp_generate_password( 8, false ) . '.' . $type;
		'png' === $type ? imagepng( $image, $path ) : imagejpeg( $image, $path, 90 );
		$photo = (int) self::factory()->attachment->create_upload_object( $path );
		unlink( $path );
		$product = new WC_Product_Simple();
		$product->set_name( 'Wheel ' . wp_generate_password( 4, false ) );
		$product->set_image_id( $photo );
		return $product->save();
	}

	/**
	 * Asserts a face: its box about the drawn wheel's, its tread red.
	 *
	 * @param array{url: string, x: int, y: int, size: int, tread: string}|null $face The face.
	 */
	private static function assertRedWheel( ?array $face ): void {
		self::assertNotNull( $face );
		// 700 of 800 is 8750 ten-thousandths, from 625; the 64-sample grid reads it within a sample or two.
		self::assertEqualsWithDelta( 625, $face['x'], 320 );
		self::assertEqualsWithDelta( 625, $face['y'], 320 );
		self::assertEqualsWithDelta( 8750, $face['size'], 320 );
		self::assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $face['tread'] );
		[ $red, $green, $blue ] = sscanf( $face['tread'], '#%2x%2x%2x' );
		self::assertGreaterThan( 160, $red, 'the tread is the urethane\'s red' );
		self::assertLessThan( 80, $green );
		self::assertLessThan( 90, $blue );
	}

	public function test_a_jpeg_of_one_wheel_face_on_on_white_gives_its_face_and_the_photos_address(): void {
		$part = self::wheel();
		$face = ( new WpWheelFaces() )->of( $part );

		self::assertRedWheel( $face );
		self::assertSame( wp_get_attachment_image_url( (int) get_post_thumbnail_id( $part ), 'medium_large' ), $face['url'] ?? null );
	}

	public function test_a_wheel_sold_in_sizes_with_no_photo_of_its_own_gives_its_products_face(): void {
		$product = new WC_Product_Variable();
		$product->set_name( 'Wheels in sizes' );
		$product->set_image_id( (int) get_post_thumbnail_id( self::wheel() ) );
		$size = new WC_Product_Variation();
		$size->set_parent_id( $product->save() );
		$size = $size->save();

		$face = ( new WpWheelFaces() )->of( $size );
		self::assertRedWheel( $face );
		self::assertSame( wp_get_attachment_image_url( $product->get_image_id(), 'medium_large' ), $face['url'] ?? null, 'as WC_Product_Variation::get_image_id(): its product\'s photo' );
	}

	public function test_a_png_on_nothing_gives_its_face(): void {
		self::assertRedWheel( ( new WpWheelFaces() )->of( self::wheel( type: 'png', clear: true ) ) );
	}

	public function test_a_wheel_seen_at_an_angle_or_no_photo_gives_none(): void {
		self::assertSame( array( 'refused' => 'not_face_on' ), ( new WpWheelFaces() )->of( self::wheel( 700, 350 ) ), 'refused, with why (S1-11)' );
		$bare = new WC_Product_Simple();
		$bare->set_name( 'Wheel with no photo' );
		self::assertNull( ( new WpWheelFaces() )->of( $bare->save() ) );
	}

	public function test_the_answer_is_kept_for_the_file_and_read_once(): void {
		$part = self::wheel();
		self::assertRedWheel( ( new WpWheelFaces() )->of( $part ) );
		// With nothing to read it with, the kept answer stands.
		self::assertRedWheel( ( new WpWheelFaces( array() ) )->of( $part ) );

		$unread = self::wheel();
		self::assertSame( array( 'refused' => 'unreadable' ), ( new WpWheelFaces( array() ) )->of( $unread ), 'a photo nothing can read gives none' );
		self::assertSame( array( 'refused' => 'unreadable' ), ( new WpWheelFaces() )->of( $unread ), 'and that answer is kept for the file too' );
	}

	// The release audit's PERF-6 (D-1778): within the hour a photo's answer is read in one query, with no post or meta
	// of the photo's; a file written over in place is read again at once, and the photo's own answer moves with it.
	public function test_within_the_hour_the_answer_costs_one_query_and_a_file_written_over_is_read_again(): void {
		$part = self::wheel();
		self::assertRedWheel( ( new WpWheelFaces() )->of( $part ) );
		// As a new request finds it: the photo's post and meta not read, and the kept answer, where transients are
		// options, not in memory. With a persistent object cache it is in the cache, and costs no query.
		$photo = (int) get_post_thumbnail_id( $part );
		clean_post_cache( $photo );
		wp_cache_delete( '_transient_cbuild_wheel_face_seen_' . $photo, 'options' );
		wp_cache_delete( '_transient_timeout_cbuild_wheel_face_seen_' . $photo, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		global $wpdb;
		$before = $wpdb->num_queries;
		self::assertRedWheel( ( new WpWheelFaces( array() ) )->of( $part ) );
		self::assertSame( wp_using_ext_object_cache() ? 0 : 1, $wpdb->num_queries - $before, 'the answer kept for the photo, alone' );

		$file = (string) get_attached_file( (int) get_post_thumbnail_id( $part ) );
		$meta = wp_get_attachment_metadata( (int) get_post_thumbnail_id( $part ) );
		$read = is_array( $meta ) && isset( $meta['sizes']['medium']['file'] ) ? dirname( $file ) . '/' . $meta['sizes']['medium']['file'] : $file;
		$grey = imagecreatetruecolor( 300, 300 );
		imagefill( $grey, 0, 0, (int) imagecolorallocate( $grey, 128, 128, 128 ) );
		imagejpeg( $grey, $read );
		touch( $read, time() + 60 );
		clearstatcache();
		self::assertArrayHasKey( 'refused', (array) ( new WpWheelFaces() )->of( $part ), 'the file written over is read again: no wheel in it' );
	}

	// M15's audit: with no medium size the whole photo would be decoded in the shopper's request. A photo over the
	// pixel cap is not decoded, and a photo that can't be read, or is too large, is logged once for its file (D-807).
	public function test_a_photo_over_the_pixel_cap_is_not_decoded_and_each_refusal_is_logged_once(): void {
		$part  = self::wheel();
		$photo = (int) get_post_thumbnail_id( $part );
		$meta  = wp_get_attachment_metadata( $photo );
		self::assertIsArray( $meta );
		unset( $meta['sizes']['medium'] );
		wp_update_attachment_metadata( $photo, $meta );
		$log = new FakeLogger();

		self::assertSame( 4096 * 4096, WpWheelFaces::MOST_PIXELS );
		self::assertSame( array( 'refused' => 'too_large' ), ( new WpWheelFaces( array( 'gd' ), $log, 800 * 800 - 1 ) )->of( $part ), 'the whole photo, 800 by 800, over a cap one pixel under it' );
		self::assertSame( array( 'refused' => 'too_large' ), ( new WpWheelFaces( array( 'gd' ), $log, 800 * 800 - 1 ) )->of( $part ), 'the answer kept' );
		self::assertCount( 1, $log->lines, 'logged once for the file' );
		self::assertSame( Logger::WARNING, $log->lines[0]['level'] );
		self::assertSame( 'too_large', $log->lines[0]['context']['refused'] ?? null );
		self::assertSame( $photo, $log->lines[0]['context']['attachment'] ?? null );
		self::assertSame( 800 * 800, $log->lines[0]['context']['pixels'] ?? null );

		$under = self::wheel();
		$meta  = wp_get_attachment_metadata( (int) get_post_thumbnail_id( $under ) );
		self::assertIsArray( $meta );
		unset( $meta['sizes']['medium'] );
		wp_update_attachment_metadata( (int) get_post_thumbnail_id( $under ), $meta );
		self::assertRedWheel( ( new WpWheelFaces( array( 'gd' ), $log, 800 * 800 ) )->of( $under ) );
		self::assertCount( 1, $log->lines, 'a photo at the cap is read, and nothing logged' );

		$unread = self::wheel();
		self::assertSame( array( 'refused' => 'unreadable' ), ( new WpWheelFaces( array(), $log ) )->of( $unread ) );
		self::assertSame( array( 'refused' => 'unreadable' ), ( new WpWheelFaces( array(), $log ) )->of( $unread ) );
		self::assertCount( 2, $log->lines, 'a photo nothing can read, logged once' );
		self::assertSame( 'unreadable', $log->lines[1]['context']['refused'] ?? null );
	}

	// M16's review, S11 (D-807's gap): where wp_getimagesize() can't size the file, $pixels was 0 and the whole photo
	// was decoded with no cap. The cap is held by the size WordPress listed for the photo, and a photo of no known size
	// is not decoded (D-1090).
	public function test_a_photo_the_file_gives_no_size_for_is_held_to_the_cap_by_its_listed_size(): void {
		$log = new FakeLogger();

		$over = self::unsized( self::wheel(), true );
		self::assertSame( array( 'refused' => 'too_large' ), ( new WpWheelFaces( array( 'gd' ), $log, 800 * 800 - 1 ) )->of( $over ), 'its listed 800 by 800, over a cap one pixel under it' );
		self::assertCount( 1, $log->lines, 'refused before decoding, and logged' );
		self::assertSame( 'too_large', $log->lines[0]['context']['refused'] ?? null );
		self::assertSame( 800 * 800, $log->lines[0]['context']['pixels'] ?? null );

		self::assertRedWheel( ( new WpWheelFaces( array( 'gd' ), $log, 800 * 800 ) )->of( self::unsized( self::wheel(), true ) ) );
		self::assertCount( 1, $log->lines, 'a photo listed at the cap is read, and nothing logged' );

		$unknown = self::unsized( self::wheel(), false );
		self::assertSame( array( 'refused' => 'unsized' ), ( new WpWheelFaces( array( 'gd' ), $log ) )->of( $unknown ), 'no size known' );
		self::assertSame( array( 'refused' => 'unsized' ), ( new WpWheelFaces( array( 'gd' ), $log ) )->of( $unknown ), 'the answer kept' );
		self::assertCount( 2, $log->lines, 'not decoded, and logged once' );
		self::assertSame( Logger::WARNING, $log->lines[1]['level'] );
		self::assertSame( 'unsized', $log->lines[1]['context']['refused'] ?? null );
		self::assertSame( 0, $log->lines[1]['context']['pixels'] ?? null );
	}

	// The release audit's PERF-3 (D-2012): a photo whose file is gone or offloaded was looked for on every answer, and
	// said nothing. It is refused as missing, kept for the hour, and logged once.
	public function test_a_photo_with_no_file_is_refused_as_missing_kept_for_the_hour_and_logged_once(): void {
		$part  = self::wheel();
		$photo = (int) get_post_thumbnail_id( $part );
		$file  = (string) get_attached_file( $photo );
		$meta  = wp_get_attachment_metadata( $photo );
		self::assertIsArray( $meta );
		foreach ( (array) ( $meta['sizes'] ?? array() ) as $size ) {
			if ( is_array( $size ) && is_string( $size['file'] ?? null ) && is_file( dirname( $file ) . '/' . $size['file'] ) ) {
				unlink( dirname( $file ) . '/' . $size['file'] );
			}
		}
		unlink( $file );
		$log = new FakeLogger();

		self::assertSame( array( 'refused' => 'missing' ), ( new WpWheelFaces( array( 'gd' ), $log ) )->of( $part ) );
		self::assertSame( array( 'refused' => 'missing' ), ( new WpWheelFaces( array( 'gd' ), $log ) )->of( $part ), 'the answer kept' );
		self::assertCount( 1, $log->lines, 'logged once' );
		self::assertSame( 'missing', $log->lines[0]['context']['refused'] ?? null );
		self::assertSame( $photo, $log->lines[0]['context']['attachment'] ?? null );
		if ( ! wp_using_ext_object_cache() ) {
			$until = (int) get_option( '_transient_timeout_cbuild_wheel_face_seen_' . $photo );
			self::assertGreaterThan( time(), $until );
			self::assertLessThanOrEqual( time() + HOUR_IN_SECONDS, $until, 'for the hour' );
		}
	}

	// The release audit's ALL-E6 (D-3026): the hour's answer lapses and the photo still has no file. It is looked for
	// again, as the file may be back, and not logged again: once for the month an answer is kept.
	public function test_a_photo_still_missing_after_the_hour_is_looked_for_again_and_not_logged_again(): void {
		$part  = self::wheel();
		$photo = (int) get_post_thumbnail_id( $part );
		$file  = (string) get_attached_file( $photo );
		$bytes = (string) file_get_contents( $file );
		$meta  = wp_get_attachment_metadata( $photo );
		foreach ( (array) ( is_array( $meta ) ? $meta['sizes'] ?? array() : array() ) as $size ) {
			if ( is_array( $size ) && is_string( $size['file'] ?? null ) && is_file( dirname( $file ) . '/' . $size['file'] ) ) {
				unlink( dirname( $file ) . '/' . $size['file'] );
			}
		}
		unlink( $file );
		$log = new FakeLogger();
		self::assertSame( array( 'refused' => 'missing' ), ( new WpWheelFaces( array( 'gd' ), $log ) )->of( $part ) );
		foreach ( array( 1, 2 ) as $hour ) {
			delete_transient( 'cbuild_wheel_face_seen_' . $photo );
			self::assertSame( array( 'refused' => 'missing' ), ( new WpWheelFaces( array( 'gd' ), $log ) )->of( $part ), 'hour ' . $hour );
		}
		self::assertCount( 1, $log->lines, 'logged once, not once an hour' );

		// The file is back: it is read, and should it go again that is said again.
		file_put_contents( $file, $bytes ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- the test's own file.
		delete_transient( 'cbuild_wheel_face_seen_' . $photo );
		self::assertArrayNotHasKey( 'refused', ( new WpWheelFaces( array( 'gd' ), $log ) )->of( $part ) ?? array() );
		unlink( $file );
		delete_transient( 'cbuild_wheel_face_seen_' . $photo );
		self::assertSame( array( 'refused' => 'missing' ), ( new WpWheelFaces( array( 'gd' ), $log ) )->of( $part ) );
		self::assertCount( 2, $log->lines, 'missing again, said again' );
	}

	/**
	 * Gives a wheel's photo a header PHP's getimagesize() can't size, an empty APP1 segment after the JPEG's start,
	 * which libjpeg skips, so GD still decodes it. Its medium size goes, so the whole photo is the file read, and the
	 * size WordPress listed for it stays only where asked.
	 *
	 * @param int  $part   The wheel product's ID.
	 * @param bool $listed Whether the photo's metadata keeps its width and height.
	 * @return int The product's ID.
	 */
	private static function unsized( int $part, bool $listed ): int {
		$photo = (int) get_post_thumbnail_id( $part );
		$file  = (string) get_attached_file( $photo );
		$bytes = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file the test made.
		file_put_contents( $file, substr( $bytes, 0, 2 ) . "\xFF\xE1\x00\x00" . substr( $bytes, 2 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A local file the test made.
		self::assertFalse( wp_getimagesize( $file ), 'the file gives no size' );
		self::assertNotFalse( @imagecreatefromjpeg( $file ), 'and GD still decodes it' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- libjpeg warns of the empty segment.
		$meta = wp_get_attachment_metadata( $photo );
		self::assertIsArray( $meta );
		unset( $meta['sizes']['medium'] );
		if ( ! $listed ) {
			unset( $meta['width'], $meta['height'] );
		}
		wp_update_attachment_metadata( $photo, $meta );
		return $part;
	}

	public function test_imagick_reads_it_where_gd_does_not(): void {
		if ( ! class_exists( Imagick::class ) || array() === Imagick::queryFormats( 'JPEG' ) ) {
			self::markTestSkipped( 'This site\'s Imagick has no JPEG coder (D-191).' );
		}
		self::assertRedWheel( ( new WpWheelFaces( array( 'imagick' ) ) )->of( self::wheel() ) );
	}
}
