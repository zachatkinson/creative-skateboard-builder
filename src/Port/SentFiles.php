<?php
/**
 * Whether a file came with the request as its upload.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A graphic is read only from a file PHP itself received with the request, never from a path the request's record
 * names otherwise (audit #12, D-2230).
 *
 * @since 1.9.0
 */
interface SentFiles {

	/**
	 * Whether PHP received the file at this path as the request's upload.
	 *
	 * @since 1.9.0
	 *
	 * @param string $path Where the request's record says the file is.
	 */
	public function received( string $path ): bool;
}
