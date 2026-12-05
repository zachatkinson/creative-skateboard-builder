<?php
/**
 * A mixed wheel pack's four faces.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Scene;

use CreativeBranding\SkateboardBuilder\Domain\Scene\GridSplit;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PackFaces;
use PHPUnit\Framework\TestCase;

/**
 * L3-5 (m18-notes, 3D realism 4; D-1954): a pack of four wheels stays one product, and its wheels take their faces from,
 * in order, the wheels listed in it, four gallery photos where it is ticked as mixed, a grid split of its featured
 * photo, or none, and the plain fallback. Faces go in reading order: front left, front right, back left, back right.
 * The demo's three packs are the cases: Gel Party and Dark Party by their listed singles, Partners in Crime by its
 * gallery, each pack's own photo a fanned stack no split reads.
 */
final class PackFacesTest extends TestCase {

	/**
	 * Faces by ID: each a string naming where it came from, or none.
	 *
	 * @param array<int, string|null> $faces The faces.
	 * @return callable(int): (string|null)
	 */
	private static function faces( array $faces ): callable {
		return static fn( int $id ): ?string => $faces[ $id ] ?? null;
	}

	/**
	 * A split that gives these faces, and counts its calls.
	 *
	 * @param list<string>|null $faces The faces.
	 * @param int               $calls How many times it was asked, to add to.
	 * @return callable(): (list<string>|null)
	 */
	private static function split( ?array $faces, int &$calls ): callable {
		return static function () use ( $faces, &$calls ): ?array {
			++$calls;
			return $faces;
		};
	}

	public function test_gel_party_and_dark_party_take_their_listed_singles_faces_in_order(): void {
		$calls  = 0;
		$singles = self::faces(
			array(
				1949 => 'orange',
				1947 => 'purple',
				1945 => 'blue',
				1943 => 'grey',
				1962 => 'red',
				1960 => 'dark blue',
				1964 => 'green',
				1958 => 'dark purple',
			)
		);
		self::assertSame( array( 'orange', 'purple', 'blue', 'grey' ), PackFaces::of( array( 1949, 1947, 1945, 1943 ), false, array(), $singles, self::faces( array() ), self::split( null, $calls ) ), 'Gel Party' );
		self::assertSame( array( 'red', 'dark blue', 'green', 'dark purple' ), PackFaces::of( array( 1962, 1960, 1964, 1958 ), true, array( 1, 2, 3, 4 ), $singles, self::faces( array( 1 => 'g1', 2 => 'g2', 3 => 'g3', 4 => 'g4' ) ), self::split( array( 'c1', 'c2', 'c3', 'c4' ), $calls ) ), 'Dark Party: the listed wheels before the gallery and the split' );
		self::assertSame( 0, $calls, 'no photo split where the listed wheels gave every face' );
	}

	public function test_partners_in_crime_takes_its_four_gallery_photos(): void {
		$calls = 0;
		$photo = self::faces( array( 11 => 'blue', 12 => 'yellow', 13 => 'pink', 14 => 'green', 15 => 'fifth' ) );
		self::assertSame( array( 'blue', 'yellow', 'pink', 'green' ), PackFaces::of( array(), true, array( 11, 12, 13, 14, 15 ), self::faces( array() ), $photo, self::split( null, $calls ) ), 'the first four, in order' );
		self::assertSame( 0, $calls );
		self::assertSame( array(), PackFaces::of( array(), false, array( 11, 12, 13, 14 ), self::faces( array() ), $photo, self::split( null, $calls ) ), 'not ticked as mixed: the gallery is the product\'s other photos' );
		self::assertSame( array(), PackFaces::of( array(), true, array( 11, 12, 13 ), self::faces( array() ), $photo, self::split( null, $calls ) ), 'three photos are not four wheels' );
		self::assertSame( 2, $calls, 'each fell through to the split, which the fanned stack refuses' );
	}

	public function test_a_listed_wheel_or_gallery_photo_that_gives_no_face_falls_through_whole(): void {
		$calls = 0;
		$faces = PackFaces::of( array( 1, 2, 3, 4 ), true, array( 11, 12, 13, 14 ), self::faces( array( 1 => 'a', 2 => 'b', 3 => 'c' ) ), self::faces( array( 11 => 'g1', 12 => 'g2', 13 => 'g3', 14 => 'g4' ) ), self::split( null, $calls ) );
		self::assertSame( array( 'g1', 'g2', 'g3', 'g4' ), $faces, 'one listed wheel with no face: the gallery, not three faces and a gap' );
		$faces = PackFaces::of( array(), true, array( 11, 12, 13, 14 ), self::faces( array() ), self::faces( array( 11 => 'g1', 12 => 'g2', 14 => 'g4' ) ), self::split( array( 'c1', 'c2', 'c3', 'c4' ), $calls ) );
		self::assertSame( array( 'c1', 'c2', 'c3', 'c4' ), $faces, 'one gallery photo with no face: the split' );
		self::assertSame( array(), PackFaces::of( array( 1 ), false, array(), self::faces( array() ), self::faces( array() ), self::split( null, $calls ) ), 'nothing gives faces: the fallback' );
	}

	public function test_fewer_than_four_listed_wheels_take_turns_and_more_than_four_are_cut_to_four(): void {
		$calls = 0;
		$faces = self::faces( array( 1 => 'a', 2 => 'b', 3 => 'c', 4 => 'd', 5 => 'e' ) );
		$none  = self::faces( array() );
		self::assertSame( array( 'a', 'a', 'a', 'a' ), PackFaces::of( array( 1 ), false, array(), $faces, $none, self::split( null, $calls ) ), 'one wheel listed: all four' );
		self::assertSame( array( 'a', 'b', 'a', 'b' ), PackFaces::of( array( 1, 2 ), false, array(), $faces, $none, self::split( null, $calls ) ), 'two: one of each on each truck' );
		self::assertSame( array( 'a', 'b', 'c', 'a' ), PackFaces::of( array( 1, 2, 3 ), false, array(), $faces, $none, self::split( null, $calls ) ), 'three' );
		self::assertSame( array( 'a', 'b', 'c', 'd' ), PackFaces::of( array( 1, 2, 3, 4, 5 ), false, array(), $faces, $none, self::split( null, $calls ) ), 'five: the first four' );
		self::assertSame( array( 'a', 'b', 'c', 'd' ), PackFaces::of( array( 1, 2, 3, 4, 6 ), false, array(), $faces, $none, self::split( null, $calls ) ), 'a fifth with no face is not read' );
		self::assertSame( 0, $calls );
		self::assertSame( 4, PackFaces::WHEELS );
	}

	public function test_the_split_is_asked_where_nothing_before_it_answers(): void {
		$calls = 0;
		self::assertSame( array( 'c1', 'c2', 'c3', 'c4' ), PackFaces::of( array(), false, array(), self::faces( array() ), self::faces( array() ), self::split( array( 'c1', 'c2', 'c3', 'c4' ), $calls ) ) );
		self::assertSame( 1, $calls );
		self::assertSame( GridSplit::CELL, 64, 'each cell read at the wheel face\'s 64 samples a side' );
	}
}
