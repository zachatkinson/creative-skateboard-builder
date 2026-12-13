<?php
/**
 * The names a shopper's graphic's files have in the private folder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Callers name a graphic's file by its token; the folder keeps it under a stem. This is the one home of which: the stem
 * its record keeps first (D-2715), then the stem of the site's key (D-2700), then the token itself, as a file written
 * before 1.10.0 has. It reads, and writes nothing. Split from `GraphicFolder`, which keeps the files, with
 * `GraphicFolderKey` and `GraphicPrintFiles`, which ask it too (the release audit's COH-P P-11, D-3020).
 *
 * @since 1.10.0
 */
final class GraphicFileNames {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicRecordsRead $read The records this request has read, for each one's stem.
	 */
	public function __construct( private GraphicRecordsRead $read ) {}

	/**
	 * The folder, or null where the site has no uploads folder.
	 *
	 * @since 1.10.0
	 */
	public function folder(): ?string {
		return UploadsFolder::of( Options::UPLOADS_FOLDER . '/' . GraphicKeys::FOLDER )['dir'] ?? null;
	}

	/**
	 * A file of the folder that is there, under its stem or its own name, or null.
	 *
	 * @since 1.10.0
	 *
	 * @param string $file The file's name.
	 */
	public function at( string $file ): ?string {
		foreach ( $this->names( $file ) as $name ) {
			$path = $this->one( $name );
			if ( null !== $path ) {
				return $path;
			}
		}
		return null;
	}

	/**
	 * A file of the folder by exactly this name that is there, or null. A name with a path in it is no file of the
	 * folder's.
	 *
	 * @since 1.10.0
	 *
	 * @param string $name The name.
	 */
	public function one( string $name ): ?string {
		$folder = $this->folder();
		if ( null === $folder || basename( $name ) !== $name || ! is_file( $folder . '/' . $name ) ) {
			return null;
		}
		return $folder . '/' . $name;
	}

	/**
	 * The names a file may be stored under: its stem's first, then its own.
	 *
	 * @since 1.10.0
	 *
	 * @param string $file The file's name.
	 * @return list<string>
	 */
	public function names( string $file ): array {
		$recorded = $this->recorded( $file );
		return array_values( array_unique( null === $recorded ? array( self::stored( $file, GraphicNameKey::current() ), $file ) : array( $recorded, self::stored( $file, GraphicNameKey::current() ), $file ) ) );
	}

	/**
	 * The name a file that is not there yet is written under: the stem its record keeps, where it keeps one, so a
	 * graphic's files share a name whatever the key since (D-2715); else the stem of the key given, the site's; else,
	 * with no key, its own.
	 *
	 * @since 1.10.0
	 *
	 * @param string      $file The file's name.
	 * @param string|null $key  The site's key, or null where it has none.
	 */
	public function written( string $file, ?string $key ): string {
		return $this->recorded( $file ) ?? self::stored( $file, $key );
	}

	/**
	 * What a graphic's print files' names may start with: the stem its record keeps, the site's key's, or the token
	 * where the graphic was uploaded before 1.10.0 (D-2700, D-2715).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @return array<int, string>
	 */
	public function prefixes( string $token ): array {
		return array_unique( array( $this->read->stemOf( $token ) ?? $token, $this->stem( $token ) ?? $token, $token ) );
	}

	/**
	 * The stem a token's files are stored under, or null where the site has no key.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function stem( string $token ): ?string {
		$key = GraphicNameKey::current();
		return null === $key || ! GraphicToken::is( $token ) ? null : GraphicStem::of( $token, $key );
	}

	/**
	 * A token no record has yet, so its files ask for none (D-2726).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The new graphic's token.
	 */
	public function fresh( string $token ): void {
		$this->read->remember( $token, null );
	}

	/**
	 * The name a graphic's file has under the stem its record keeps, or null where it keeps none (D-2715).
	 *
	 * @param string $file The file's name, by its token.
	 */
	private function recorded( string $file ): ?string {
		$token = GraphicToken::ofFile( $file );
		$stem  = null === $token ? null : $this->read->stemOf( $token );
		return null === $stem ? null : $stem . substr( $file, strlen( (string) $token ) );
	}

	/**
	 * The name a file is written under from 1.10.0: by its token's stem, where the site has its key.
	 *
	 * @param string      $file The file's name.
	 * @param string|null $key  The site's key, or null where it has none.
	 */
	private static function stored( string $file, ?string $key ): string {
		return null === $key ? $file : GraphicStem::name( $file, $key );
	}
}
