<?php
/**
 * The print file's embedded sRGB profile.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\EmbeddedProfile;
use PHPUnit\Framework\TestCase;

/**
 * sRGB only (D-2491, D-2503): the print file is sRGB with the profile 1.9.0 ships embedded (`data/sRGB-v4.icc`,
 * D-2237), as print services take it, a PNG's in an `iCCP` chunk and a JPEG's in an `APP2` segment, and it still
 * reads as the same image. The class says where the profile goes and the bytes that hold it there; since D-3060
 * both libraries' files take them on the disk (`ProfiledFile`), and nothing joins them into a string but this test.
 */
final class EmbeddedProfileTest extends TestCase {

	private static function profile(): string {
		return (string) file_get_contents( __DIR__ . '/../../../data/sRGB-v4.icc' );
	}

	private static function image( string $type ): string {
		$image = imagecreatetruecolor( 4, 3 );
		self::assertNotFalse( $image );
		imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 255, 0, 0 ) );
		ob_start();
		'png' === $type ? imagepng( $image ) : imagejpeg( $image, null, 95 );
		return (string) ob_get_clean();
	}

	/**
	 * The file with the profile's piece put in at its place, as `ProfiledFile` puts it into a file on the disk.
	 *
	 * @param string $bytes   The file's bytes.
	 * @param string $type    `png` or `jpeg`.
	 * @param string $profile The profile.
	 */
	private static function with( string $bytes, string $type, string $profile ): ?string {
		$piece = EmbeddedProfile::piece( $bytes, $type, $profile );
		return null === $piece ? null : substr( $bytes, 0, $piece[0] ) . $piece[1] . substr( $bytes, $piece[0] );
	}

	/**
	 * Each chunk of a PNG: its type and data, in order.
	 *
	 * @return list<array{0: string, 1: string, 2: string}> Type, data and CRC.
	 */
	private static function chunks( string $png ): array {
		$chunks = array();
		for ( $at = 8; $at < strlen( $png ); ) {
			$length   = (int) unpack( 'N', substr( $png, $at, 4 ) )[1];
			$chunks[] = array( substr( $png, $at + 4, 4 ), substr( $png, $at + 8, $length ), substr( $png, $at + 8 + $length, 4 ) );
			$at      += 12 + $length;
		}
		return $chunks;
	}

	// The milestone's mutation run (D-2952): mutants of the length were caught only by what came after it. A JPEG's
	// JFIF length is read highest byte first, from nothing, so the profile lands after the header: one of 16 bytes,
	// as GD writes it, and one of 258, whose length is in both its bytes.
	public function test_a_length_is_read_highest_byte_first_and_added_to_the_bytes_round_it(): void {
		$jpeg  = self::image( 'jpeg' );
		$app0  = 4 + (int) unpack( 'n', substr( $jpeg, 4, 2 ) )[1];
		$piece = EmbeddedProfile::piece( $jpeg, 'jpeg', self::profile() );
		self::assertNotNull( $piece );
		self::assertSame( 20, $app0, 'GD\'s JFIF header is sixteen bytes after its marker' );
		self::assertSame( $app0, $piece[0], 'after the JFIF header, by its length' );
		$long  = "\xFF\xD8\xFF\xE0\x01\x02" . str_repeat( 'j', 256 ) . substr( $jpeg, $app0 );
		$piece = EmbeddedProfile::piece( substr( $long, 0, EmbeddedProfile::START ), 'jpeg', self::profile() );
		self::assertNotNull( $piece );
		self::assertSame( 4 + 258, $piece[0], 'a length of 258 is one times 256 and two' );
	}

	public function test_a_png_carries_the_profile_in_an_iccp_chunk_right_after_its_header(): void {
		$bare  = self::image( 'png' );
		$piece = EmbeddedProfile::piece( substr( $bare, 0, EmbeddedProfile::START ), 'png', self::profile() );
		self::assertNotNull( $piece, 'from its signature and header alone' );
		self::assertSame( 33, $piece[0], 'after the eight bytes of its signature and the 25 of its header' );
		$png = self::with( $bare, 'png', self::profile() );
		self::assertNotNull( $png );
		self::assertSame( strlen( $bare ) + strlen( $piece[1] ), strlen( $png ) );
		$chunks = self::chunks( $png );
		self::assertSame( array( 'IHDR', 'iCCP' ), array( $chunks[0][0], $chunks[1][0] ) );
		self::assertSame( 'IEND', $chunks[ count( $chunks ) - 1 ][0] );
		[ , $data, $crc ] = $chunks[1];
		self::assertSame( "sRGB\0\0", substr( $data, 0, 6 ), 'its name, and zlib' );
		self::assertSame( self::profile(), gzuncompress( substr( $data, 6 ) ) );
		self::assertSame( pack( 'N', crc32( 'iCCP' . $data ) ), $crc );
		self::assertSame( 1, count( array_filter( $chunks, static fn( array $chunk ): bool => 'iCCP' === $chunk[0] ) ) );
		$read = imagecreatefromstring( $png );
		self::assertNotFalse( $read, 'it still reads' );
		self::assertSame( array( 4, 3 ), array( imagesx( $read ), imagesy( $read ) ) );
		self::assertSame( array( 'red' => 255, 'green' => 0, 'blue' => 0, 'alpha' => 0 ), imagecolorsforindex( $read, (int) imagecolorat( $read, 2, 1 ) ) );
	}

	public function test_a_file_of_either_type_takes_the_profile_as_its_type_does(): void {
		$png  = self::image( 'png' );
		$jpeg = self::image( 'jpeg' );
		$in   = EmbeddedProfile::piece( $png, 'png', self::profile() );
		self::assertNotNull( $in );
		self::assertSame( 'iCCP', substr( $in[1], 4, 4 ) );
		$in = EmbeddedProfile::piece( $jpeg, 'jpeg', self::profile() );
		self::assertNotNull( $in );
		self::assertSame( "\xFF\xE2", substr( $in[1], 0, 2 ) );
		self::assertNull( EmbeddedProfile::piece( $jpeg, 'png', self::profile() ), 'by the type named, not by its bytes' );
		self::assertNull( EmbeddedProfile::piece( $png, 'jpeg', self::profile() ) );
	}

	public function test_a_jpeg_carries_the_profile_in_an_app2_segment_after_its_jfif_header(): void {
		$jpeg = self::image( 'jpeg' );
		self::assertSame( "\xFF\xD8\xFF\xE0", substr( $jpeg, 0, 4 ), 'GD writes JFIF first' );
		$app0     = 4 + (int) unpack( 'n', substr( $jpeg, 4, 2 ) )[1];
		$embedded = self::with( $jpeg, 'jpeg', self::profile() );
		self::assertNotNull( $embedded );
		self::assertSame( substr( $jpeg, 0, $app0 ), substr( $embedded, 0, $app0 ), 'SOI and JFIF first, unchanged' );
		$segment = "ICC_PROFILE\0\x01\x01" . self::profile();
		self::assertSame( "\xFF\xE2" . pack( 'n', 2 + strlen( $segment ) ) . $segment, substr( $embedded, $app0, 4 + strlen( $segment ) ) );
		self::assertSame( substr( $jpeg, $app0 ), substr( $embedded, $app0 + 4 + strlen( $segment ) ), 'the rest as it was' );
		$read = imagecreatefromstring( $embedded );
		self::assertNotFalse( $read, 'it still reads' );
		self::assertSame( array( 4, 3 ), array( imagesx( $read ), imagesy( $read ) ) );
	}

	public function test_a_jpeg_without_jfif_takes_the_profile_straight_after_its_start(): void {
		$jpeg     = self::image( 'jpeg' );
		$app0     = 4 + (int) unpack( 'n', substr( $jpeg, 4, 2 ) )[1];
		$bare     = "\xFF\xD8" . substr( $jpeg, $app0 );
		$embedded = self::with( $bare, 'jpeg', self::profile() );
		self::assertNotNull( $embedded );
		self::assertSame( "\xFF\xD8\xFF\xE2", substr( $embedded, 0, 4 ) );
		self::assertNotFalse( imagecreatefromstring( $embedded ) );
	}

	public function test_a_jpeg_of_its_start_and_end_alone_takes_the_profile(): void {
		$embedded = self::with( "\xFF\xD8\xFF\xD9", 'jpeg', self::profile() );
		self::assertNotNull( $embedded );
		self::assertSame( "\xFF\xD8\xFF\xE2", substr( $embedded, 0, 4 ) );
		self::assertSame( "\xFF\xD9", substr( $embedded, -2 ) );
	}

	public function test_what_is_not_the_type_named_or_a_profile_too_large_for_one_segment_is_refused(): void {
		$png  = self::image( 'png' );
		$jpeg = self::image( 'jpeg' );
		self::assertNull( EmbeddedProfile::piece( $jpeg, 'png', self::profile() ) );
		self::assertNull( EmbeddedProfile::piece( substr( $png, 0, 20 ), 'png', self::profile() ), 'cut short before its header ends' );
		self::assertNull( EmbeddedProfile::piece( substr( $png, 0, 32 ), 'png', self::profile() ), 'a byte short of its header\'s end' );
		self::assertNull( EmbeddedProfile::piece( substr( $png, 0, 12 ) . 'XXXX' . substr( $png, 16 ), 'png', self::profile() ), 'a first chunk that is not its header' );
		self::assertNull( EmbeddedProfile::piece( $png, 'jpeg', self::profile() ) );
		self::assertNull( EmbeddedProfile::piece( "\xFF\xD8", 'jpeg', self::profile() ), 'nothing after its start' );
		self::assertNull( EmbeddedProfile::piece( "\xFF\xD8\xFF", 'jpeg', self::profile() ), 'nor half a marker' );
		self::assertNull( EmbeddedProfile::piece( $png, 'png', '' ) );
		self::assertNull( EmbeddedProfile::piece( $jpeg, 'jpeg', '' ) );
		self::assertNotNull( EmbeddedProfile::piece( $jpeg, 'jpeg', str_repeat( 'p', 65519 ) ), 'the most one segment holds' );
		self::assertNull( EmbeddedProfile::piece( $jpeg, 'jpeg', str_repeat( 'p', 65520 ) ) );
	}
}
