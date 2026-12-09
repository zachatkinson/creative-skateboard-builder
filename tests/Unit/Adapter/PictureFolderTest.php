<?php
/**
 * What the composed pictures' folder keeps, touches and prunes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\PictureFolder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): WpPictureFiles' rules for its folder (D-196, D-1777).
 */
#[CoversClass( PictureFolder::class )]
final class PictureFolderTest extends TestCase {

	public function test_a_prune_deletes_the_old_then_the_oldest_of_the_rest_until_the_folder_fits(): void {
		$files = array(
			array( 500, '/p/e', 10 ),
			array( 90, '/p/old', 1000 ),
			array( 300, '/p/c', 30 ),
			array( 200, '/p/b', 20 ),
			array( 400, '/p/d', 40 ),
			array( 99, '/p/older', 5 ),
		);

		self::assertSame( array( array( '/p/old', '/p/older', '/p/b', '/p/c' ), 50 ), PictureFolder::prune( $files, 100, 50 ) );
		self::assertSame( array( array( '/p/old', '/p/older', '/p/b' ), 80 ), PictureFolder::prune( $files, 100, 80 ), 'no more than it must' );
		self::assertSame( array( array( '/p/old' ), 105 ), PictureFolder::prune( $files, 99, 1100 ), 'a file used at the moment is kept' );
		self::assertSame( array( array(), 0 ), PictureFolder::prune( array(), 100, 0 ) );
		self::assertSame( array( array( '/p/e' ), 0 ), PictureFolder::prune( array( array( 500, '/p/e', 10 ) ), 100, -1 ), 'a size below nothing empties the folder, and stops' );
	}

	public function test_files_of_one_time_go_by_path(): void {
		self::assertSame( array( array( '/p/a' ), 5 ), PictureFolder::prune( array( array( 200, '/p/b', 5 ), array( 200, '/p/a', 5 ) ), 100, 5 ) );
	}

	public function test_a_shown_pictures_time_moves_on_once_a_day_and_never_for_no_file(): void {
		self::assertTrue( PictureFolder::stale( 1000, 1000 + 86401 ) );
		self::assertFalse( PictureFolder::stale( 1000, 1000 + 86400 ) );
		self::assertFalse( PictureFolder::stale( false, 1000 + 86401 ) );
		self::assertFalse( PictureFolder::stale( 0, 86399 ), 'time 0 is a time' );
		self::assertTrue( PictureFolder::stale( 0, 86401 ) );
	}

	public function test_the_folders_count_is_a_number_not_below_nothing_or_none(): void {
		self::assertSame( 42, PictureFolder::bytes( '42' ) );
		self::assertSame( 0, PictureFolder::bytes( -3 ) );
		self::assertSame( 7, PictureFolder::bytes( 7.9 ) );
		self::assertNull( PictureFolder::bytes( null ) );
		self::assertNull( PictureFolder::bytes( 'a lot' ) );
	}

	public function test_the_nearest_folder_there_is_found_up_to_the_root(): void {
		$there = array( '/srv', '/' );

		self::assertSame( '/srv', PictureFolder::existing( '/srv/uploads/csb/pictures', static fn( string $dir ): bool => in_array( $dir, $there, true ) ) );
		self::assertSame( '/srv/uploads', PictureFolder::existing( '/srv/uploads', static fn( string $dir ): bool => true ) );
		self::assertSame( '/', PictureFolder::existing( '/gone/away', static fn( string $dir ): bool => false ) );
	}
}
