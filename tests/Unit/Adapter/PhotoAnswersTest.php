<?php
/**
 * What the photo adapters make of a reading kept for them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\PhotoFaces;
use CreativeBranding\SkateboardBuilder\Adapter\WpPartColours;
use CreativeBranding\SkateboardBuilder\Adapter\WpWheelFaces;
use CreativeBranding\SkateboardBuilder\Adapter\WpWheelPacks;
use CreativeBranding\SkateboardBuilder\Domain\Scene\WheelFace;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Support\PhotoReaders;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * TEST-1 (D-2140): each adapter reads back what PhotoReading kept for it, as it was seen (the shims' transients), and
 * gives none for a reading of the wrong shape: a wheel's face, a pack photo's split, a part's colour. Which photo is
 * read is WordPress's (the integration suite's WheelPacksTest and PartColoursTest).
 */
#[CoversClass( PhotoFaces::class )]
#[CoversClass( WpWheelPacks::class )]
#[CoversClass( WpPartColours::class )]
#[CoversClass( WpWheelFaces::class )]
final class PhotoAnswersTest extends TestCase {

	private const WHITE = array( 255, 255, 255, 255 );

	// The 1.14.0 audit's TUNIT-23: the globals start clear, whatever a test before this file left.
	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_transients'], $GLOBALS['cbuild_test_transient_ttls'], $GLOBALS['cbuild_test_thumbnails'], $GLOBALS['cbuild_test_primed'], $GLOBALS['cbuild_test_primed_options'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_transients'], $GLOBALS['cbuild_test_transient_ttls'], $GLOBALS['cbuild_test_thumbnails'], $GLOBALS['cbuild_test_primed'], $GLOBALS['cbuild_test_primed_options'] );
	}

	/**
	 * Keep a reading as seen, with no file, as PhotoReading keeps one, by the kind's reader (#259, D-2191).
	 *
	 * @param string      $kind       What was read.
	 * @param int         $attachment The photo.
	 * @param mixed       $answer     What was read of it.
	 * @param string|null $url        Its address.
	 */
	private static function seen( string $kind, int $attachment, mixed $answer, ?string $url = 'https://shop.test/p.jpg' ): void {
		$GLOBALS['cbuild_test_transients'][ 'cbuild_' . $kind . 'seen_' . $attachment ] = array(
			'file'   => null,
			'reader' => PhotoReaders::version( $kind ),
			'url'    => $url,
			'answer' => $answer,
		);
	}

	/**
	 * A wheel seen face-on on white, its tread red.
	 *
	 * @return list<list<array{int, int, int, int}>>
	 */
	private static function wheel(): array {
		$grid = array();
		for ( $y = 0; $y < WpWheelFaces::SIDE; $y++ ) {
			$row = array();
			for ( $x = 0; $x < WpWheelFaces::SIDE; $x++ ) {
				$d     = ( ( $x - 32 ) ** 2 + ( $y - 32 ) ** 2 ) / ( 28 ** 2 );
				$row[] = $d > 1 ? self::WHITE : ( $d > 0.6 ? array( 200, 30, 40, 255 ) : array( 60, 60, 60, 255 ) );
			}
			$grid[] = $row;
		}
		return $grid;
	}

	// #266 (D-2197): the Catalogue check reads the wheels' kept faces ahead, in one query, by their photos.
	public function test_the_wheels_faces_are_read_ahead_by_their_photos(): void {
		$GLOBALS['cbuild_test_thumbnails'] = array(
			21 => 71,
			22 => 72,
		);
		( new WpWheelFaces() )->prime( array( 21, 22, 23 ) );
		self::assertSame(
			array( array( '_transient_cbuild_wheel_face_seen_71', '_transient_timeout_cbuild_wheel_face_seen_71', '_transient_cbuild_wheel_face_seen_72', '_transient_timeout_cbuild_wheel_face_seen_72' ) ),
			$GLOBALS['cbuild_test_primed_options'] ?? null,
			'23 has no photo'
		);
	}

	public function test_a_wheels_face_is_read_back_with_its_address(): void {
		$face = array(
			'x'     => 625,
			'y'     => 640,
			'size'  => 8906,
			'tread' => '#c81e28',
		);
		self::seen( 'wheel_face_', 7, $face );
		self::assertSame( array( 'url' => 'https://shop.test/p.jpg' ) + $face, ( new PhotoFaces( array() ) )->of( 7 ) );
		self::seen( 'wheel_face_', 7, $face, null );
		self::assertNull( ( new PhotoFaces( array() ) )->of( 7 ), 'no address, no face' );
		self::assertNull( ( new PhotoFaces( array() ) )->of( 0 ), 'no photo' );
	}

	public function test_a_wheels_face_of_the_wrong_shape_is_its_refusal_or_not_one_wheel(): void {
		$face = array(
			'x'     => 625,
			'y'     => 640,
			'size'  => 8906,
			'tread' => '#c81e28',
		);
		foreach ( array( 'x', 'y', 'size', 'tread' ) as $field ) {
			$wrong           = $face;
			$wrong[ $field ] = 'tread' === $field ? 7 : '625';
			self::seen( 'wheel_face_', 7, $wrong );
			self::assertSame( array( 'refused' => WheelFace::NOT_ONE_WHEEL ), ( new PhotoFaces( array() ) )->of( 7 ), $field );
		}
		self::seen( 'wheel_face_', 7, array( 'refused' => WheelFace::NOT_SQUARE ) );
		self::assertSame( array( 'refused' => WheelFace::NOT_SQUARE ), ( new PhotoFaces( array() ) )->of( 7 ) );
		self::seen( 'wheel_face_', 7, array( 'refused' => WheelFace::NOT_SQUARE ), null );
		self::assertSame( array( 'refused' => WheelFace::NOT_SQUARE ), ( new PhotoFaces( array() ) )->of( 7 ), 'refused, with no address' );
	}

	public function test_a_wheels_photo_gives_its_face_or_its_refusal(): void {
		$face  = ( new ReflectionMethod( PhotoFaces::class, 'face' ) )->getClosure();
		$asked = array();
		$photo = self::wheel();
		self::assertNotNull( $face );
		self::assertSame(
			array(
				'x'     => 625,
				'y'     => 625,
				'size'  => 8906,
				'tread' => '#c81e28',
			),
			$face(
				1200,
				1200,
				static function ( int $across, int $down ) use ( &$asked, $photo ): array {
					$asked[] = array( $across, $down );
					return $photo;
				}
			)
		);
		self::assertSame( array( array( WpWheelFaces::SIDE, WpWheelFaces::SIDE ) ), $asked );
		self::assertSame( array( 'refused' => WheelFace::NOT_SQUARE ), $face( 1600, 900, static fn(): array => $photo ) );
		$white = array_fill( 0, WpWheelFaces::SIDE, array_fill( 0, WpWheelFaces::SIDE, self::WHITE ) );
		$read  = WheelFace::read( 1200, 1200, $white );
		self::assertSame( array( 'refused' => $read->refused ?? WheelFace::NOT_ONE_WHEEL ), $face( 1200, 1200, static fn(): array => $white ), 'a white photo' );
	}

	public function test_a_packs_wheels_face_is_boxed_in_its_photo(): void {
		$boxed = ( new ReflectionMethod( WpWheelPacks::class, 'boxed' ) )->getClosure();
		self::assertNotNull( $boxed );
		$face = array(
			'url'   => 'https://shop.test/w.jpg',
			'x'     => 1,
			'y'     => 2,
			'size'  => 3,
			'tread' => '#000000',
		);
		self::assertSame(
			array(
				'url'   => 'https://shop.test/w.jpg',
				'x'     => 1,
				'y'     => 2,
				'w'     => 3,
				'h'     => 3,
				'tread' => '#000000',
			),
			$boxed( $face )
		);
		foreach ( array_keys( $face ) as $field ) {
			$part = $face;
			unset( $part[ $field ] );
			self::assertNull( $boxed( $part ), $field );
		}
		self::assertNull( $boxed( null ) );
		self::assertNull( $boxed( array( 'refused' => WheelFace::NOT_SQUARE ) ) );
	}

	public function test_a_pack_photos_split_is_each_face_at_its_address(): void {
		$packs = new WpWheelPacks( $this->createStub( WheelFaces::class ), new PhotoFaces( array() ), array() );
		$split = ( new ReflectionMethod( WpWheelPacks::class, 'split' ) )->getClosure( $packs );
		self::assertNotNull( $split );
		$one   = array(
			'x'     => 1,
			'y'     => 2,
			'w'     => 3,
			'h'     => 4,
			'tread' => '#000000',
		);
		$two   = array( 'x' => 5 ) + $one;
		self::seen( 'pack_split_', 7, array( 'faces' => array( $one, $two ) ) );
		self::assertSame( array( array( 'url' => 'https://shop.test/p.jpg' ) + $one, array( 'url' => 'https://shop.test/p.jpg' ) + $two ), $split( 7 ) );

		self::seen( 'pack_split_', 7, array( 'faces' => array( $one, $two ) ), null );
		self::assertNull( $split( 7 ), 'no address' );
		self::assertNull( $split( 0 ), 'no photo' );
		self::seen( 'pack_split_', 7, array( 'faces' => array() ) );
		self::assertNull( $split( 7 ), 'no face' );
		self::seen( 'pack_split_', 7, array( 'faces' => 'two' ) );
		self::assertNull( $split( 7 ), 'faces that are no list' );
		self::seen( 'pack_split_', 7, array() );
		self::assertNull( $split( 7 ), 'none said' );
		foreach ( array_keys( $one ) as $field ) {
			$wrong           = $one;
			$wrong[ $field ] = 'tread' === $field ? 7 : '1';
			self::seen( 'pack_split_', 7, array( 'faces' => array( $two, $wrong ) ) );
			self::assertNull( $split( 7 ), $field );
			unset( $wrong[ $field ] );
			self::seen( 'pack_split_', 7, array( 'faces' => array( $two, $wrong ) ) );
			self::assertNull( $split( 7 ), $field . ' missing' );
		}
		self::seen( 'pack_split_', 7, array( 'faces' => array( $two, 'face' ) ) );
		self::assertNull( $split( 7 ), 'a face that is none' );
	}

	public function test_a_parts_colour_is_read_back_as_kept_or_not_at_all(): void {
		$colour = ( new ReflectionMethod( WpPartColours::class, 'colour' ) )->getClosure();
		self::assertNotNull( $colour );
		$kept = array(
			'finish' => 'raw',
			'color'  => '#aabbcc',
		);
		self::assertSame( $kept, $colour( $kept + array( 'also' => 1 ) ) );
		self::assertNull( $colour( array( 'finish' => 1 ) + $kept ) );
		self::assertNull( $colour( array( 'color' => null ) + $kept ) );
		self::assertNull( $colour( array( 'color' => '#aabbcc' ) ) );
		self::assertNull( $colour( array( 'finish' => 'raw' ) ) );
		self::assertNull( $colour( 'raw' ) );
	}
}
