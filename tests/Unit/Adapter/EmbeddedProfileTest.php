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
