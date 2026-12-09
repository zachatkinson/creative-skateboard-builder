<?php
/**
 * PHP's own record of the request's uploads.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\SentFiles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `is_uploaded_file()`: true only for a file PHP wrote as this request's upload, so a path any code puts in the
 * request's record of files (a REST request built on the site, say) is never read (audit #12, D-2230).
 *
 * @since 1.9.0
 */
final class PhpSentFiles implements SentFiles {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $path Where the request's record says the file is.
	 */
	public function received( string $path ): bool {
		return is_uploaded_file( $path );
	}
}
