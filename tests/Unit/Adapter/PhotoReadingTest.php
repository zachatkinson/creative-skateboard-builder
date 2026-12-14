<?php
/**
 * The one way a part's photo is read for the 3D view: the cap, the refusals and their log.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Adapter\PhotoFaces;
use CreativeBranding\SkateboardBuilder\Adapter\PhotoReading;
use CreativeBranding\SkateboardBuilder\Adapter\WpPartColours;
use CreativeBranding\SkateboardBuilder\Adapter\WpWheelFaces;
use CreativeBranding\SkateboardBuilder\Adapter\WpWheelPacks;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * COH-1 (D-2012): a wheel's face, a pack's split and a part's colour were each read with a cap of their own. One reading
 * holds it now, so each adapter's reader is refused the same way, by the same cap.
 */
final class PhotoReadingTest extends TestCase {

	private const FILE = '/uploads/part.jpg';

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_attachment_meta'], $GLOBALS['cbuild_test_image_sizes'], $GLOBALS['cbuild_test_mimes_read'] );
	}

	/**
	 * Each adapter's reader, and what it reads.
	 *
	 * @return array<string, array{string, class-string, string}>
	 */
	public static function readers(): array {
		return array(
			'a wheel\'s face' => array( 'wheel_face_', PhotoFaces::class, 'face' ),
			'a pack\'s split' => array( 'pack_split_', WpWheelPacks::class, 'read' ),
			'a part\'s colour' => array( 'part_colour_', WpPartColours::class, 'read' ),
		);
	}

	/**
	 * What the reading gives the file, with no library to read it with, through this reader.
	 *
	 * @param string          $kind   What is read.
	 * @param class-string    $owner  The adapter.
	 * @param string          $method Its reader.
	 * @param int             $most   The cap.
	 * @param FakeLogger|null $log    Where a refusal is logged.
	 * @return array<mixed>
	 */
	private static function decoded( string $kind, string $owner, string $method, int $most, ?FakeLogger $log ): array {
		$reader = ( new ReflectionMethod( $owner, $method ) )->getClosure();
		self::assertInstanceOf( Closure::class, $reader );
		$answer = ( new ReflectionMethod( PhotoReading::class, 'decoded' ) )->invoke( new PhotoReading( array(), $log, $most ), $kind, 7, self::FILE, $reader );
		self::assertIsArray( $answer );
		return $answer;
	}

	#[DataProvider( 'readers' )]
	public function test_each_reader_is_held_to_the_one_cap_by_the_files_own_size( string $kind, string $owner, string $method ): void {
		$GLOBALS['cbuild_test_attachment_meta'][7]        = array(
			'width'  => 1600,
			'height' => 400,
		);
		$GLOBALS['cbuild_test_image_sizes'][ self::FILE ] = array( 10, 20 );
		$log = new FakeLogger();

		self::assertSame( array( 'refused' => WpWheelFaces::TOO_LARGE ), self::decoded( $kind, $owner, $method, 199, $log ), 'over the cap' );
		self::assertSame( 'A part photo was not read for the 3D view: it holds more pixels than the cap.', $log->lines[0]['message'] );
		self::assertSame( Logger::WARNING, $log->lines[0]['level'] );
		self::assertSame(
			array(
				'refused'    => 'too_large',
				'read'       => rtrim( $kind, '_' ),
				'attachment' => 7,
				'pixels'     => 200,
			),
			$log->lines[0]['context']
		);
		self::assertSame( array( 'refused' => WpWheelFaces::UNREADABLE ), self::decoded( $kind, $owner, $method, 200, $log ), 'at the cap the libraries are asked, and none reads it' );
		self::assertSame( 'A part photo could not be read for the 3D view.', $log->lines[1]['message'] );
		self::assertCount( 2, $log->lines );
	}

	#[DataProvider( 'readers' )]
	public function test_each_reader_is_refused_a_file_of_no_known_size( string $kind, string $owner, string $method ): void {
		$log = new FakeLogger();
		self::assertSame( array( 'refused' => WpWheelFaces::UNSIZED ), self::decoded( $kind, $owner, $method, 4096 * 4096, $log ) );
		self::assertSame( 'unsized', $log->lines[0]['context']['refused'] );
		self::assertSame( array( 'refused' => WpWheelFaces::UNSIZED ), self::decoded( $kind, $owner, $method, 4096 * 4096, null ), 'and with no logger, all the same' );
	}

	// COH-2 (D-2012): a file whose header gives no size but whose listed size holds the cap goes on to the libraries
	// (D-1090), and the layer images' readers refuse it for want of a size: it is unsized, not unreadable.
	#[DataProvider( 'readers' )]
	public function test_a_listed_png_whose_header_gives_no_size_is_unsized_not_unreadable( string $kind, string $owner, string $method ): void {
		$png   = (string) tempnam( sys_get_temp_dir(), 'cbuild-photo' );
		$image = imagecreatetruecolor( 4, 1 );
		self::assertNotFalse( $image );
		imagepng( $image, $png );
		$GLOBALS['cbuild_test_attachment_meta'][7] = array(
			'width'  => 1600,
			'height' => 400,
		);
		$log    = new FakeLogger();
		$reader = ( new ReflectionMethod( $owner, $method ) )->getClosure();
		$answer = ( new ReflectionMethod( PhotoReading::class, 'decoded' ) )->invoke( new PhotoReading( array( 'gd' ), $log ), $kind, 7, $png, $reader );
		unlink( $png );
		self::assertSame( array( 'refused' => WpWheelFaces::UNSIZED ), $answer, 'the header gives no size, so no reader decodes it' );
		self::assertSame( 'unsized', $log->lines[0]['context']['refused'] );
		self::assertSame( 1600 * 400, $log->lines[0]['context']['pixels'], 'held to the cap by its listed size' );
	}

	public function test_a_reader_whose_samples_are_read_gives_its_own_answer(): void {
		$GLOBALS['cbuild_test_image_sizes'][ self::FILE ] = array( 1, 1 );
		$sampled = array();
		$reader  = static function ( int $width, int $height, Closure $grid ) use ( &$sampled ): array {
			$sampled = array( $width, $height );
			return array(
				'answer' => 'mine',
				'and'    => 'all of it',
			);
		};
		$answer  = ( new ReflectionMethod( PhotoReading::class, 'decoded' ) )->invoke( new PhotoReading( array(), new FakeLogger() ), 'part_colour_', 7, self::FILE, $reader );
		self::assertSame(
			array(
				'answer' => 'mine',
				'and'    => 'all of it',
			),
			$answer,
			'a reader that never samples the file is not refused, and its answer is kept whole'
		);
		self::assertSame( array( 0, 0 ), $sampled, 'the listed sides, none listed' );
	}
}
