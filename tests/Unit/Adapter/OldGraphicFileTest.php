<?php
/**
 * Which files of the graphics' folder are old.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\OldGraphicFile;
use PHPUnit\Framework\TestCase;
use SplFileInfo;

/**
 * The 1.11.0 audit's ALL-E-3 (D-3404): a graphic's file last written before the moment, and nothing else.
 */
final class OldGraphicFileTest extends TestCase {

	private const string TOKEN = '0123456789abcdef0123456789abcdef';

	private string $folder;

	protected function setUp(): void {
		$this->folder = sys_get_temp_dir() . '/cbuild-old-' . bin2hex( random_bytes( 4 ) );
		mkdir( $this->folder );
	}

	protected function tearDown(): void {
		foreach ( (array) glob( $this->folder . '/{,.}*', GLOB_BRACE ) as $entry ) {
			$entry = (string) $entry;
			if ( is_dir( $entry ) && ! in_array( basename( $entry ), array( '.', '..' ), true ) ) {
				rmdir( $entry );
			} elseif ( is_file( $entry ) ) {
				unlink( $entry );
			}
		}
		rmdir( $this->folder );
	}

	public function test_a_graphics_file_written_before_the_moment_is_old_and_one_written_at_it_is_not(): void {
		$file = $this->file( self::TOKEN . '.print.1.png', 1000 );
		self::assertTrue( OldGraphicFile::is( $file, 1001 ) );
		self::assertFalse( OldGraphicFile::is( $file, 1000 ), 'written at the moment' );
		self::assertFalse( OldGraphicFile::is( $file, 999 ), 'written after it' );
	}

	public function test_a_file_not_named_as_a_graphics_or_a_folder_is_never_old(): void {
		self::assertFalse( OldGraphicFile::is( $this->file( 'index.php', 1000 ), 5000 ), 'another name' );
		mkdir( $this->folder . '/' . self::TOKEN . '.print.1.png' );
		touch( $this->folder . '/' . self::TOKEN . '.print.1.png', 1000 );
		self::assertFalse( OldGraphicFile::is( new SplFileInfo( $this->folder . '/' . self::TOKEN . '.print.1.png' ), 5000 ), 'a folder' );
	}

	/**
	 * A file in the folder, last written at this time.
	 *
	 * @param string $name The file's name.
	 * @param int    $at   When it was last written.
	 */
	private function file( string $name, int $at ): SplFileInfo {
		$path = $this->folder . '/' . $name;
		file_put_contents( $path, 'x' );
		touch( $path, $at );
		clearstatcache();
		return new SplFileInfo( $path );
	}
}
