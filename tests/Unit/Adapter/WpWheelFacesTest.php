<?php
/**
 * The wheel faces' reader, as the container builds it, and its pixel cap.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\PhotoFaces;
use CreativeBranding\SkateboardBuilder\Adapter\PhotoReading;
use CreativeBranding\SkateboardBuilder\Adapter\WpWheelFaces;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Built with nothing given, it reads with GD first, then Imagick, and caps a file at 4,096 by 4,096 pixels (D-807).
 * The cap is held before any library reads the file: by the file's own size, else by the size WordPress listed for the
 * photo, and a photo of no known size is not read (D-1090). The reading itself is WheelFacesTest's, in wp-env.
 */
final class WpWheelFacesTest extends TestCase {

	private const FILE = '/uploads/wheel.jpg';

	protected function tearDown(): void {
		// The types asked of the photo too, or PhotoGridTest, run after it, finds them in its own list (D-2040).
		unset( $GLOBALS['cbuild_test_attachment_meta'], $GLOBALS['cbuild_test_image_sizes'], $GLOBALS['cbuild_test_mimes_read'] );
	}

	public function test_it_reads_with_gd_then_imagick_and_caps_a_file_at_the_most_pixels(): void {
		$faces = new WpWheelFaces();
		self::assertSame( array( 'gd', 'imagick' ), ( new ReflectionProperty( WpWheelFaces::class, 'libraries' ) )->getValue( $faces ) );
		self::assertSame( WpWheelFaces::MOST_PIXELS, ( new ReflectionProperty( WpWheelFaces::class, 'most' ) )->getValue( $faces ) );
		self::assertNull( ( new ReflectionProperty( WpWheelFaces::class, 'logger' ) )->getValue( $faces ), 'no logger, none written to' );
	}

	/**
	 * The answer PhotoReading gives the photo as WpWheelFaces reads a part's, through PhotoFaces' reader (COH-1,
	 * D-2012), with no library to read it with, so it is a refusal; and what was logged.
	 *
	 * @param int             $most The cap.
	 * @param FakeLogger|null $log  Where a refusal is logged.
	 * @return array<string, mixed>
	 */
	private static function read( int $most, ?FakeLogger $log ): array {
		$face   = ( new ReflectionMethod( PhotoFaces::class, 'face' ) )->getClosure();
		$answer = ( new ReflectionMethod( PhotoReading::class, 'decoded' ) )->invoke( new PhotoReading( array(), $log, $most ), 'wheel_face_', 7, self::FILE, $face );
		self::assertIsArray( $answer );
		return $answer;
	}

	public function test_the_files_own_size_holds_the_cap_before_the_size_wordpress_listed(): void {
		$GLOBALS['cbuild_test_attachment_meta'][7] = array(
			'width'  => 800,
			'height' => 800,
		);
		$GLOBALS['cbuild_test_image_sizes'][ self::FILE ] = array( 10, 20 );
		$log = new FakeLogger();

		self::assertSame( array( 'refused' => WpWheelFaces::TOO_LARGE ), self::read( 199, $log ) );
		self::assertSame( 'A part photo was not read for the 3D view: it holds more pixels than the cap.', $log->lines[0]['message'] );
		self::assertSame( Logger::WARNING, $log->lines[0]['level'] );
		self::assertSame( array( 'refused' => 'too_large', 'read' => 'wheel_face', 'attachment' => 7, 'pixels' => 200 ), $log->lines[0]['context'] );

		self::assertSame( array( 'refused' => WpWheelFaces::UNREADABLE ), self::read( 200, $log ), 'at the cap it goes on to the libraries' );
		self::assertSame( 'A part photo could not be read for the 3D view.', $log->lines[1]['message'] );
		self::assertSame( array( 'refused' => 'unreadable', 'read' => 'wheel_face', 'attachment' => 7, 'pixels' => 200 ), $log->lines[1]['context'] );
	}

	public function test_the_files_size_is_counted_in_whole_pixels_and_a_refusal_needs_no_logger(): void {
		$GLOBALS['cbuild_test_image_sizes'][ self::FILE ] = array( 10.5, 20.5 );
		$log = new FakeLogger();

		self::assertSame( array( 'refused' => WpWheelFaces::TOO_LARGE ), self::read( 199, $log ) );
		self::assertSame( 200, $log->lines[0]['context']['pixels'] );

		self::assertSame( array( 'refused' => WpWheelFaces::TOO_LARGE ), self::read( 199, null ), 'with no logger, refused all the same' );
	}

	// M16's review, S11: where wp_getimagesize() gave nothing, the whole photo was decoded with no cap.
	public function test_where_the_file_gives_no_size_the_listed_size_holds_the_cap(): void {
		$GLOBALS['cbuild_test_attachment_meta'][7] = array(
			'width'  => 800,
			'height' => 600,
		);
		$log = new FakeLogger();

		self::assertSame( array( 'refused' => WpWheelFaces::TOO_LARGE ), self::read( 800 * 600 - 1, $log ) );
		self::assertSame( array( 'refused' => 'too_large', 'read' => 'wheel_face', 'attachment' => 7, 'pixels' => 480000 ), $log->lines[0]['context'] );

		self::assertSame( array( 'refused' => WpWheelFaces::UNREADABLE ), self::read( 800 * 600, $log ), 'at the cap it goes on to the libraries' );
		self::assertSame( 480000, $log->lines[1]['context']['pixels'] );
	}

	public function test_a_photo_of_no_known_size_is_not_read(): void {
		$log = new FakeLogger();

		self::assertSame( 'unsized', WpWheelFaces::UNSIZED );
		self::assertSame( array( 'refused' => WpWheelFaces::UNSIZED ), self::read( WpWheelFaces::MOST_PIXELS, $log ) );
		self::assertSame( 'A part photo was not read for the 3D view: its size is not known, so the cap can\'t be held.', $log->lines[0]['message'] );
		self::assertSame( Logger::WARNING, $log->lines[0]['level'] );
		self::assertSame( array( 'refused' => 'unsized', 'read' => 'wheel_face', 'attachment' => 7, 'pixels' => 0 ), $log->lines[0]['context'] );

		$GLOBALS['cbuild_test_attachment_meta'][7] = array( 'width' => 800 );
		self::assertSame( array( 'refused' => WpWheelFaces::UNSIZED ), self::read( WpWheelFaces::MOST_PIXELS, $log ), 'a width with no height is no size' );
	}
}
