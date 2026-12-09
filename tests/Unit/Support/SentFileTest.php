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
		$sent = static fn( string $path ): bool => true;
		self::assertSame( array( $path, 12 ), SentFile::of( array( 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK ), $sent ) );
		self::assertSame( array( '', 0 ), SentFile::of( array( 'tmp_name' => $path, 'error' => UPLOAD_ERR_PARTIAL ), $sent ), 'part of a file' );
		self::assertSame( array( '', 0 ), SentFile::of( array( 'tmp_name' => $path ), $sent ), 'no error recorded is no file' );
		self::assertSame( array( '', 0 ), SentFile::of( array( 'tmp_name' => $path . '-gone', 'error' => UPLOAD_ERR_OK ), $sent ), 'a path with nothing there' );
		self::assertSame( array( '', 0 ), SentFile::of( null, $sent ), 'nothing sent' );
		// Audit #4, spec review S2 (D-2222): over the host's or the form's size is too large, not missing.
		self::assertSame( array( '', PHP_INT_MAX ), SentFile::of( array( 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE ), $sent ), 'over upload_max_filesize' );
		self::assertSame( array( '', PHP_INT_MAX ), SentFile::of( array( 'tmp_name' => $path, 'error' => UPLOAD_ERR_FORM_SIZE ), $sent ), 'over the form\'s MAX_FILE_SIZE, its path passed over' );
		unlink( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- the test's own file.
	}

	// Audit #12 (D-2230): a file PHP did not itself receive as the request's upload is no file, whatever the record says.
	public function test_a_file_php_did_not_receive_with_the_request_is_none(): void {
		$path  = (string) tempnam( sys_get_temp_dir(), 'cbuild' );
		$asked = array();
		$sent  = static function ( string $path ) use ( &$asked ): bool {
			$asked[] = $path;
			return false;
		};
		self::assertSame( array( '', 0 ), SentFile::of( array( 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK ), $sent ) );
		self::assertSame( array( $path ), $asked, 'asked of the path the record names' );
		unlink( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- the test's own file.
	}
}
