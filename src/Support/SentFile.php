<?php
/**
 * A file sent with a request, as PHP recorded it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where PHP put a file sent with a request, and its size: the graphics' route and the editor's plain form read one
 * the same way (D-2104, D-2155). A file PHP did not take whole is no file, and one it refused for its size is too big.
 *
 * @since 1.9.0
 */
final class SentFile {

	/**
	 * A file's path and bytes from PHP's record of it, or '' and 0 where none came whole; '' and `PHP_INT_MAX` where PHP
	 * refused it as over the host's or the form's size.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed                 $file     PHP's record of the file: `$_FILES`' entry, or the REST request's.
	 * @param Closure(string): bool $received Whether PHP received the file at a path as the request's upload; a
	 *                                        file it did not is no file (audit #12, D-2230).
	 * @return array{string, int}
	 */
	public static function of( mixed $file, Closure $received ): array {
		$file  = Cast::map( $file );
		$path  = Cast::str( $file['tmp_name'] ?? null );
		$error = Cast::int( $file['error'] ?? null, UPLOAD_ERR_NO_FILE );
		// Over the host's limit or the form's, PHP keeps none of it: no path, and more bytes than any limit, so the
		// refusal names the size and not a missing file (audit #4, spec review S2, D-2222).
		if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error ) {
			return array( '', PHP_INT_MAX );
		}
		$whole = UPLOAD_ERR_OK === $error && is_file( $path ) && $received( $path );
		return $whole ? array( $path, Cast::int( filesize( $path ) ) ) : array( '', 0 );
	}
}
