<?php
/**
 * The private folder shoppers' graphics are kept in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `wp-content/uploads/creative-skateboard-builder/graphics/`, with an `index.php` and server rules that refuse direct
 * requests, never the Media Library (spec: Your own graphic, Storage; D-2075). A file is named by its graphic's token
 * and its type's ending (`Graphic::file()`), never by anything a request sent.
 *
 * @since 1.9.0
 */
interface GraphicFiles {

	/**
	 * Where a file of the folder is, the folder made with its rules first, or null where the site has no uploads folder.
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function path( string $file ): ?string;

	/**
	 * Where a file of the folder is, or null where it is not there; nothing is made.
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function found( string $file ): ?string;

	/**
	 * The file's size in bytes, or 0 where it is not there.
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function size( string $file ): int;

	/**
	 * Send the file's bytes to the answer as they are read, never held whole in memory (audit #18, D-2235). Whether it
	 * was there to send.
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function send( string $file ): bool;

	/**
	 * Delete a file, where it is there. Whether it is gone: true where it was not there, false where it is there still,
	 * as when the host refused to delete it (audit UPD-4, D-2271).
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function delete( string $file ): bool;
}
