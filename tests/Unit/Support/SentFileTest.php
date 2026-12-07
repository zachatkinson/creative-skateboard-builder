<?php
/**
 * SentFile.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\SentFile;
use PHPUnit\Framework\TestCase;

/**
 * A file sent with a request is read as PHP recorded it, and one PHP did not take whole is no file (D-2155).
 */
final class SentFileTest extends TestCase {

	public function test_a_file_taken_whole_is_its_path_and_size_and_anything_else_is_none(): void {
		$path = (string) tempnam( sys_get_temp_dir(), 'cbuild' );
		file_put_contents( $path, 'twelve bytes' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- the test's own file.
		self::assertSame( array( $path, 12 ), SentFile::of( array( 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK ) ) );
		self::assertSame( array( '', 0 ), SentFile::of( array( 'tmp_name' => $path, 'error' => UPLOAD_ERR_PARTIAL ) ), 'part of a file' );
		self::assertSame( array( '', 0 ), SentFile::of( array( 'tmp_name' => $path ) ), 'no error recorded is no file' );
		self::assertSame( array( '', 0 ), SentFile::of( array( 'tmp_name' => $path . '-gone', 'error' => UPLOAD_ERR_OK ) ), 'a path with nothing there' );
		self::assertSame( array( '', 0 ), SentFile::of( null ), 'nothing sent' );
		unlink( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- the test's own file.
	}
}
