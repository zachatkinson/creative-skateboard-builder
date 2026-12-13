<?php
/**
 * The print file's profile, put into the file where it lies.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\EmbeddedProfile;
use CreativeBranding\SkateboardBuilder\Adapter\ProfiledFile;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\ShortDisk;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's PERF-1 (D-3051): ImageMagick writes the print file to the disk, and the sRGB profile goes into
 * it there, the file's end moved up a block at a time, so PHP never holds the file. The bytes are the file's with
 * the piece `EmbeddedProfile::piece()` gives put in at its place, which `EmbeddedProfileTest` holds.
 */
final class ProfiledFileTest extends TestCase {

	/**
	 * The files to delete after a test.
	 *
	 * @var list<string>
	 */
	private array $made = array();

	protected function tearDown(): void {
		foreach ( $this->made as $path ) {
			if ( is_file( $path ) ) {
				unlink( $path );
			}
		}
		parent::tearDown();
	}

	private static function profile(): string {
		return (string) file_get_contents( __DIR__ . '/../../../data/sRGB-v4.icc' );
	}

	/**
	 * A file of a type with no colour chunk of its own, as ImageMagick is told to write one: a PNG's header and an
	 * `IDAT` chunk of the length, or a JPEG's start, JFIF header and that many bytes after.
	 *
	 * @param string $type   `png` or `jpeg`.
	 * @param int    $length The bytes after its header.
	 */
	private static function image( string $type, int $length ): string {
		$data = '';
		for ( $block = 0; strlen( $data ) < $length; ++$block ) {
			$data .= hash( 'sha256', (string) $block, true );
		}
		$data = substr( $data, 0, $length );
		if ( 'jpeg' === $type ) {
			return "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x01\x01\x2C\x01\x2C\x00\x00" . $data . "\xFF\xD9";
		}
		$header = 'IHDR' . pack( 'NNCCCCC', 4, 3, 8, 2, 0, 0, 0 );
		return "\x89PNG\r\n\x1a\n" . pack( 'N', 13 ) . $header . pack( 'N', crc32( $header ) ) . pack( 'N', $length ) . 'IDAT' . $data . pack( 'N', crc32( 'IDAT' . $data ) ) . pack( 'N', 0 ) . 'IEND' . pack( 'N', crc32( 'IEND' ) );
	}

	/**
	 * The bytes with the profile's piece put in at its place: what the file on the disk must come to.
	 *
	 * @param string $bytes The file's bytes.
	 * @param string $type  `png` or `jpeg`.
	 */
	private static function wanted( string $bytes, string $type ): string {
		$piece = EmbeddedProfile::piece( $bytes, $type, self::profile() );
		self::assertNotNull( $piece );
		return substr( $bytes, 0, $piece[0] ) . $piece[1] . substr( $bytes, $piece[0] );
	}

	private function written( string $bytes ): string {
		$path         = (string) tempnam( sys_get_temp_dir(), 'cbuild-profiled-' );
		$this->made[] = $path;
		file_put_contents( $path, $bytes );
		return $path;
	}

	/**
	 * A file shorter than a block, one of a block and a byte, and one of two blocks and some, in each type.
	 *
	 * @return iterable<string, array{string, int}>
	 */
	public static function files(): iterable {
		foreach ( array( 'png', 'jpeg' ) as $type ) {
			yield $type . ', nothing after its header' => array( $type, 0 );
			yield $type . ', less than a block' => array( $type, 5000 );
			yield $type . ', a block to the byte after the profile\'s place' => array( $type, 1048576 - ( 'png' === $type ? 24 : 2 ) );
			yield $type . ', a block and a byte' => array( $type, 1048577 );
			yield $type . ', two blocks and some' => array( $type, 2 * 1048576 + 70000 );
		}
	}

	#[DataProvider( 'files' )]
	public function test_the_file_on_the_disk_is_the_one_the_bytes_would_have_made( string $type, int $length ): void {
		$bytes = self::image( $type, $length );
		$path  = $this->written( $bytes );
		self::assertTrue( ProfiledFile::embed( $path, $type, self::profile() ) );
		$wanted = self::wanted( $bytes, $type );
		// Hashes, so a failure says which file and not three megabytes of it.
		self::assertSame( strlen( $wanted ), filesize( $path ), 'longer by the profile\'s chunk or segment alone' );
		self::assertSame( hash( 'sha256', $wanted ), hash_file( 'sha256', $path ), 'byte for byte' );
	}

	public function test_a_file_that_is_not_the_type_named_is_left_as_it_was(): void {
		$png  = self::image( 'png', 100 );
		$path = $this->written( $png );
		self::assertFalse( ProfiledFile::embed( $path, 'jpeg', self::profile() ), 'a PNG is no JPEG' );
		self::assertFalse( ProfiledFile::embed( $path, 'png', '' ), 'no profile' );
		self::assertSame( $png, file_get_contents( $path ) );
		$short = $this->written( substr( $png, 0, 20 ) );
		self::assertFalse( ProfiledFile::embed( $short, 'png', self::profile() ), 'cut off inside its header' );
		self::assertSame( substr( $png, 0, 20 ), file_get_contents( $short ) );
	}

	// A disk that takes no more part way: the file's end is moved up first, and the first block that is not written
	// whole ends it there, with the profile not put in, so the job deletes the part and says the file was not made.
	public function test_a_disk_that_takes_no_more_while_the_end_moves_up_ends_it(): void {
		$image = self::image( 'png', 5000 );
		self::assertFalse( ProfiledFile::embed( ShortDisk::with( $image, 0 ), 'png', self::profile() ) );
		self::assertSame( 1, ShortDisk::$writes, 'nothing is written after the block the disk refused' );
		self::assertFalse( ProfiledFile::embed( ShortDisk::with( $image, 1 ), 'png', self::profile() ), 'nor where the profile itself is not written whole' );
		self::assertTrue( ProfiledFile::embed( ShortDisk::with( $image, -1 ), 'png', self::profile() ), 'the same stream with room' );
		self::assertSame( self::wanted( $image, 'png' ), ShortDisk::$bytes );
	}

	public function test_a_file_that_is_not_there_takes_none(): void {
		$path = sys_get_temp_dir() . '/cbuild-profiled-none-' . getmypid() . '.png';
		self::assertFalse( ProfiledFile::embed( $path, 'png', self::profile() ) );
		self::assertFileDoesNotExist( $path, 'and none is made' );
	}

	// PHP holds a block and the profile, never the file: three megabytes take the profile in under two of memory.
	public function test_php_holds_a_block_of_the_file_and_not_the_file(): void {
		$path    = $this->written( self::image( 'png', 3 * 1048576 ) );
		$profile = self::profile();
		memory_reset_peak_usage();
		$held = memory_get_usage();
		self::assertTrue( ProfiledFile::embed( $path, 'png', $profile ) );
		self::assertLessThan( 2 * 1048576, memory_get_peak_usage() - $held );
	}
}
