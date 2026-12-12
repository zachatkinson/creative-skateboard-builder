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
 * and its type's ending (`Graphic::file()`) until 1.10.0, and from it by the token's keyed stem, which the token
 * alone does not give (`Domain\Graphic\GraphicStem`, D-2700); never by anything a request sent.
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
	 * The names of the graphics' files last written before a moment, at most so many, in no order: each a token or,
	 * from 1.10.0, its keyed stem (D-2700), and its type's ending, nothing else of the folder's (audit SEC-3, D-2272).
	 *
	 * @since 1.9.0
	 *
	 * @param int $before The moment, as a UTC timestamp.
	 * @param int $most   How many at most.
	 * @return list<string>
	 */
	public function older( int $before, int $most ): array;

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
