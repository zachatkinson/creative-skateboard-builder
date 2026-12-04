<?php
/**
 * Files sent with this request.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Port\Uploads;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads an upload from PHP's temporary file, which PHP deletes when the request ends. The file is not passed to
 * `wp_handle_upload()`: that would move it into the uploads folder, where it could be fetched by its address.
 * The caller has checked the capability and the nonce before asking.
 *
 * @since 0.3.0
 */
final class RequestUploads implements Uploads {

	/**
	 * The text of the CSV file a form sent.
	 *
	 * @since 0.3.0
	 *
	 * @param string $field The file field's name.
	 * @param int    $most  The most bytes it may hold.
	 *
	 * @throws UploadRefused When it cannot be read.
	 */
	public function csv( string $field, int $most ): string {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- The screen checks the nonce before it asks; the name is only checked for its ending and the path only tested, below.
		$file  = isset( $_FILES[ $field ] ) && is_array( $_FILES[ $field ] ) ? $_FILES[ $field ] : array();
		$error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
		$name  = is_string( $file['name'] ?? null ) ? $file['name'] : '';
		$path  = is_string( $file['tmp_name'] ?? null ) ? $file['tmp_name'] : '';
		$size  = is_int( $file['size'] ?? null ) ? $file['size'] : 0;
		// phpcs:enable
		$why  = array() === $file ? UploadRefused::MISSING : self::refused( $error, $name, $path, $size, $most );
		$text = null;
		if ( '' === $why ) {
			$text = LocalDisk::open()->get_contents( $path );
		}
		if ( ! is_string( $text ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- One of the class's own codes, which the screen turns into a sentence and escapes.
			throw new UploadRefused( '' === $why ? UploadRefused::FAILED : $why );
		}
		return $text;
	}

	/**
	 * Why an upload is refused, or an empty string where it is not.
	 *
	 * @param mixed  $error PHP's upload error.
	 * @param string $name  The file's name, as the browser gave it.
	 * @param string $path  Where PHP put it.
	 * @param int    $size  Its size, in bytes.
	 * @param int    $most  The most it may be, in bytes.
	 */
	private static function refused( mixed $error, string $name, string $path, int $size, int $most ): string {
		if ( UPLOAD_ERR_NO_FILE === $error ) {
			return UploadRefused::MISSING;
		}
		if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error || $size > $most ) {
			return UploadRefused::BIG;
		}
		if ( UPLOAD_ERR_OK !== $error ) {
			return UploadRefused::FAILED;
		}
		if ( 'csv' !== wp_check_filetype( $name, array( 'csv' => 'text/csv' ) )['ext'] ) {
			return UploadRefused::NOT_CSV;
		}
		return is_uploaded_file( $path ) ? '' : UploadRefused::FAILED;
	}
}
