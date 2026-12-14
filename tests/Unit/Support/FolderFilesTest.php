<?php
/**
 * A folder's entries by the start of their names, with no glob().
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Support\FolderFiles;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's SEC-11 and ALL-E8 (D-2836): glob() reads `[`, `*` and `?` in the folder's own path, so under an
 * uploads path that holds one nothing matched.
 */
final class FolderFilesTest extends TestCase {

	private string $folder;

	protected function setUp(): void {
		$this->folder = sys_get_temp_dir() . '/cbuild-' . bin2hex( random_bytes( 6 ) ) . '/shop [old] *?';
		mkdir( $this->folder, 0700, true );
		foreach ( array( '12-b.png', '12-a.png', '120-a.png', '7-a.png' ) as $name ) {
			file_put_contents( $this->folder . '/' . $name, 'x' );
		}
	}

	protected function tearDown(): void {
		foreach ( (array) scandir( $this->folder ) as $name ) {
			if ( is_string( $name ) && is_file( $this->folder . '/' . $name ) ) {
				unlink( $this->folder . '/' . $name );
			}
		}
		rmdir( $this->folder );
		rmdir( dirname( $this->folder ) );
	}

	public function test_a_folder_whose_path_holds_a_bracket_is_listed_where_glob_found_nothing(): void {
		$found = glob( $this->folder . '/12-*' );
		self::assertSame( array(), false === $found ? array() : $found, 'glob() reads the path\'s own bracket as a pattern' );
		self::assertSame( array( $this->folder . '/12-a.png', $this->folder . '/12-b.png' ), FolderFiles::starting( $this->folder, '12-' ) );
	}

	public function test_no_prefix_lists_every_entry_and_a_missing_folder_none(): void {
		self::assertSame( array( '12-a.png', '12-b.png', '120-a.png', '7-a.png' ), array_map( 'basename', FolderFiles::starting( $this->folder, '' ) ) );
		self::assertSame( array(), FolderFiles::starting( $this->folder . '/none', '' ) );
	}

	public function test_a_prefix_is_text_and_never_a_pattern(): void {
		file_put_contents( $this->folder . '/[1]x', 'x' );
		self::assertSame( array( $this->folder . '/[1]x' ), FolderFiles::starting( $this->folder, '[1]' ) );
		self::assertSame( array(), FolderFiles::starting( $this->folder, '*' ) );
	}

	public function test_no_file_of_the_plugins_calls_glob(): void {
		$calls    = array();
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__, 3 ) . '/src', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( ! str_ends_with( (string) $file, '.php' ) ) {
				continue;
			}
			// Code alone: a comment may name the function.
			foreach ( token_get_all( (string) file_get_contents( (string) $file ) ) as $token ) {
				if ( is_array( $token ) && T_STRING === $token[0] && 'glob' === strtolower( $token[1] ) ) {
					$calls[] = basename( (string) $file );
				}
			}
		}
		sort( $calls );
		self::assertSame( array(), $calls, 'each lists its folder through FolderFiles, or scandir() in the network\'s file' );
		self::assertStringNotContainsString( 'glob(', NetworkFile::content() );
	}
}
