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
 * reads as the same image.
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

	// The milestone's mutation run (D-2952): four mutants of the lengths were caught only by a loop that never ends.
	// This case runs first and ends under three of them. A JPEG's JFIF length is read highest byte first, from
	// nothing, so the profile lands after it; and a PNG's last chunk, four bytes of data, is kept whole, its length
	// added to the twelve bytes round it.
	public function test_a_length_is_read_highest_byte_first_and_added_to_the_bytes_round_it(): void {
		$jpeg     = self::image( 'jpeg' );
		$app0     = 4 + (int) unpack( 'n', substr( $jpeg, 4, 2 ) )[1];
		$embedded = EmbeddedProfile::jpeg( $jpeg, self::profile() );
		self::assertNotNull( $embedded );
		self::assertSame( substr( $jpeg, 0, $app0 ) . "\xFF\xE2", substr( $embedded, 0, $app0 + 2 ), 'after the JFIF header, by its length' );
		$last = pack( 'N', 4 ) . 'tEXt' . "a\0bc" . pack( 'N', crc32( 'tEXt' . "a\0bc" ) );
		$png  = EmbeddedProfile::png( substr( self::image( 'png' ), 0, 33 ) . $last, self::profile() );
		self::assertNotNull( $png );
		self::assertSame( $last, substr( $png, -16 ), 'the last chunk whole' );
		self::assertSame( array( 'IHDR', 'iCCP', 'tEXt' ), array_column( self::chunks( $png ), 0 ) );
	}

	public function test_a_png_carries_the_profile_in_an_iccp_chunk_right_after_its_header(): void {
		$png    = EmbeddedProfile::png( self::image( 'png' ), self::profile() );
		self::assertNotNull( $png );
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

	public function test_a_pngs_own_colour_chunks_give_way_to_the_profile(): void {
		$png    = self::image( 'png' );
		$header = 33;
		$own    = '';
		foreach ( array( 'sRGB' => "\0", 'gAMA' => pack( 'N', 45455 ), 'iCCP' => "old\0\0" . gzcompress( 'x' ) ) as $type => $data ) {
			$own .= pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) );
		}
		$embedded = EmbeddedProfile::png( substr( $png, 0, $header ) . $own . substr( $png, $header ), self::profile() );
		self::assertNotNull( $embedded );
		$types = array_column( self::chunks( $embedded ), 0 );
		self::assertSame( array( 'IHDR', 'iCCP' ), array_slice( $types, 0, 2 ) );
		self::assertSame( array(), array_values( array_intersect( array_slice( $types, 2 ), array( 'iCCP', 'sRGB', 'gAMA' ) ) ) );
		self::assertNotFalse( imagecreatefromstring( $embedded ) );
	}

	public function test_a_file_of_either_type_takes_the_profile_as_its_type_does(): void {
		$png  = self::image( 'png' );
		$jpeg = self::image( 'jpeg' );
		self::assertSame( EmbeddedProfile::png( $png, self::profile() ), EmbeddedProfile::in( $png, 'png', self::profile() ) );
		self::assertSame( EmbeddedProfile::jpeg( $jpeg, self::profile() ), EmbeddedProfile::in( $jpeg, 'jpeg', self::profile() ) );
		self::assertNotNull( EmbeddedProfile::in( $jpeg, 'jpeg', self::profile() ) );
		self::assertNull( EmbeddedProfile::in( $jpeg, 'png', self::profile() ), 'by the type named, not by its bytes' );
		self::assertNull( EmbeddedProfile::in( $png, 'jpeg', self::profile() ) );
	}

	public function test_a_jpeg_carries_the_profile_in_an_app2_segment_after_its_jfif_header(): void {
		$jpeg = self::image( 'jpeg' );
		self::assertSame( "\xFF\xD8\xFF\xE0", substr( $jpeg, 0, 4 ), 'GD writes JFIF first' );
		$app0     = 4 + (int) unpack( 'n', substr( $jpeg, 4, 2 ) )[1];
		$embedded = EmbeddedProfile::jpeg( $jpeg, self::profile() );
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
		$embedded = EmbeddedProfile::jpeg( $bare, self::profile() );
		self::assertNotNull( $embedded );
		self::assertSame( "\xFF\xD8\xFF\xE2", substr( $embedded, 0, 4 ) );
		self::assertNotFalse( imagecreatefromstring( $embedded ) );
	}

	// The bounds and lengths the chunks are read by: a PNG that is its header and no more takes the profile; bytes too
	// few for a chunk after its last are left out; a chunk of 256 bytes or more, its length in more than one byte, is
	// kept whole and the chunks after it are read where they start: the sRGB chunk after it is found, and left out.
	public function test_a_pngs_chunks_are_read_by_their_lengths_to_its_end(): void {
		$png  = self::image( 'png' );
		$bare = EmbeddedProfile::png( substr( $png, 0, 33 ), self::profile() );
		self::assertNotNull( $bare, 'its signature and header alone' );
		self::assertSame( array( 'IHDR', 'iCCP' ), array_column( self::chunks( $bare ), 0 ) );
		$tail = EmbeddedProfile::png( $png . str_repeat( "\0", 11 ), self::profile() );
		self::assertNotNull( $tail );
		self::assertSame( 'IEND', substr( $tail, -8, 4 ), 'the eleven bytes after IEND, too few for a chunk, are left out' );
		$text  = 'Comment' . "\0" . str_repeat( 'w', 292 );
		$long  = pack( 'N', strlen( $text ) ) . 'tEXt' . $text . pack( 'N', crc32( 'tEXt' . $text ) );
		$srgb  = pack( 'N', 1 ) . 'sRGB' . "\0" . pack( 'N', crc32( 'sRGB' . "\0" ) );
		$after = EmbeddedProfile::png( substr( $png, 0, 33 ) . $long . $srgb . substr( $png, 33 ), self::profile() );
		self::assertNotNull( $after );
		$chunks = self::chunks( $after );
		self::assertSame( array( 'IHDR', 'iCCP', 'tEXt' ), array_slice( array_column( $chunks, 0 ), 0, 3 ) );
		self::assertSame( $text, $chunks[2][1], '300 bytes, whole' );
		self::assertFalse( strpos( $after, $srgb ), 'the sRGB chunk after it, read where it starts, left out' );
		self::assertSame( substr( $after, 0, 33 + 12 + strlen( $chunks[1][1] ) ) . $long . substr( $png, 33 ), $after );
		self::assertSame( 'IEND', $chunks[ count( $chunks ) - 1 ][0] );
		self::assertNotFalse( imagecreatefromstring( $after ), 'and the image after it reads' );
	}

	public function test_a_jpeg_of_its_start_and_end_alone_takes_the_profile(): void {
		$embedded = EmbeddedProfile::jpeg( "\xFF\xD8\xFF\xD9", self::profile() );
		self::assertNotNull( $embedded );
		self::assertSame( "\xFF\xD8\xFF\xE2", substr( $embedded, 0, 4 ) );
		self::assertSame( "\xFF\xD9", substr( $embedded, -2 ) );
	}

	public function test_what_is_not_the_type_named_or_a_profile_too_large_for_one_segment_is_refused(): void {
		$png  = self::image( 'png' );
		$jpeg = self::image( 'jpeg' );
		self::assertNull( EmbeddedProfile::png( $jpeg, self::profile() ) );
		self::assertNull( EmbeddedProfile::png( substr( $png, 0, 20 ), self::profile() ), 'cut short before its header ends' );
		self::assertNull( EmbeddedProfile::png( substr( $png, 0, 12 ) . 'XXXX' . substr( $png, 16 ), self::profile() ), 'a first chunk that is not its header' );
		self::assertNull( EmbeddedProfile::jpeg( $png, self::profile() ) );
		self::assertNull( EmbeddedProfile::jpeg( "\xFF\xD8", self::profile() ), 'nothing after its start' );
		self::assertNull( EmbeddedProfile::png( $png, '' ) );
		self::assertNull( EmbeddedProfile::jpeg( $jpeg, '' ) );
		self::assertNotNull( EmbeddedProfile::jpeg( $jpeg, str_repeat( 'p', 65519 ) ), 'the most one segment holds' );
		self::assertNull( EmbeddedProfile::jpeg( $jpeg, str_repeat( 'p', 65520 ) ) );
	}
}
