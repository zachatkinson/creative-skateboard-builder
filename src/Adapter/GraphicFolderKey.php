<?php
/**
 * The key the private folder's files are named under.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Support\FolderFiles;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The folder keeps the mark of the key its first file was stored under (F2, D-2705). This says whether the site's key
 * is still that one, the stem a token has under it, takes the site's key as the folder's when staff ask (D-2838), and
 * renames an ordered graphic's files from its token to its stem (D-2715). Split from `GraphicFolder`, which makes the
 * folder and its mark's file before it asks here (the release audit's COH-P P-11, D-3020).
 *
 * @since 1.10.0
 */
final class GraphicFolderKey {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicFileNames $names The names a graphic's files have in the folder.
	 */
	public function __construct( private GraphicFileNames $names ) {}

	/**
	 * Whether the site's key is the one the folder's files are named under: no file was stored under a key yet, or the
	 * folder's mark is the site's key's.
	 *
	 * @since 1.10.0
	 */
	public function holds(): bool {
		$folder = $this->names->folder();
		$file   = null === $folder ? null : $folder . '/' . GraphicNameKey::MARK;
		if ( null === $file || ! is_file( $file ) ) {
			// No file was stored under a key yet.
			return true;
		}
		// A mark that can't be read can't say the key is the files', so they are kept.
		$mark = LocalDisk::open()->get_contents( $file );
		$key  = GraphicNameKey::current();
		return false !== $mark && null !== $key && hash_equals( GraphicStem::mark( $key ), trim( $mark ) );
	}

	/**
	 * The stem a token's files are stored under now, or null where the site's key is not the folder's or the site has
	 * none.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function stemOf( string $token ): ?string {
		return $this->holds() ? $this->names->stem( $token ) : null;
	}

	/**
	 * Take the site's key as the folder's, writing its mark. The key is made where the site has none, the case Site
	 * Health offers this for: with `current()` a lost key left "Use this site's key" doing nothing (the release
	 * audit's UPD-4, D-2838).
	 *
	 * @since 1.10.0
	 *
	 * @param string|null $mark The mark's file, in the folder made, or null where the folder can't be made.
	 */
	public function adopt( ?string $mark ): bool {
		$key = GraphicNameKey::made();
		return null !== $mark && null !== $key && LocalDisk::open()->put_contents( $mark, GraphicStem::mark( $key ), 0644 );
	}

	/**
	 * Rename each file stored under a graphic's token to the stem its record keeps, where none of that name is there.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $stem  The stem its record keeps.
	 */
	public function keyed( string $token, string $stem ): void {
		$folder = $this->names->folder();
		if ( null === $folder || ! GraphicToken::is( $token ) || ! GraphicToken::is( $stem ) ) {
			return;
		}
		$disk = LocalDisk::open();
		// Listed and compared as text: the folder's own path may hold what a pattern reads (SEC-11, D-2836).
		foreach ( array_map( 'basename', FolderFiles::starting( $folder, $token ) ) as $name ) {
			$to = $stem . substr( $name, strlen( $token ) );
			if ( GraphicToken::ofFile( $name ) === $token && ! is_file( $folder . '/' . $to ) ) {
				$disk->move( $folder . '/' . $name, $folder . '/' . $to );
			}
		}
	}
}
