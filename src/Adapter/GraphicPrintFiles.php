<?php
/**
 * The print files a graphic has in the private folder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;
use CreativeBranding\SkateboardBuilder\Support\FolderFiles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A graphic's print files are named by a line's number no record keeps, so they are found by listing: by each prefix
 * the graphic's files may have, or, while a batch runs, from one listing of the folder (D-2729). Split from
 * `GraphicFolder`, which passes `prints()` and `batch()` on to its one copy, so the listing a batch keeps is the
 * object's, not a static's (the release audit's COH-P P-11, D-3020).
 *
 * @since 1.10.0
 */
final class GraphicPrintFiles implements GraphicPrints {

	/**
	 * The folder's print files by prefix while a batch runs, listed on the first need; empty until then, and null
	 * outside a batch (D-2729).
	 *
	 * @var array<string, list<string>>|null
	 */
	private ?array $listing = null;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicFileNames $names The names a graphic's files have in the folder.
	 */
	public function __construct( private GraphicFileNames $names ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function prints( string $token ): array {
		$folder = $this->names->folder();
		if ( null === $folder || ! GraphicToken::is( $token ) ) {
			return array();
		}
		$names = array();
		// Under each prefix its files may have; named by the token whichever.
		foreach ( $this->names->prefixes( $token ) as $prefix ) {
			foreach ( $this->printed( $folder, $prefix ) as $name ) {
				if ( PrintFile::of( $name ) === $prefix ) {
					$names[] = GraphicStem::named( $name, $token );
				}
			}
		}
		return array_values( array_unique( $names ) );
	}

	/**
	 * Run work with the folder listed once: inside it, `prints()` reads from that listing (D-2729).
	 *
	 * @since 1.10.0
	 *
	 * @template T
	 * @param Closure(): T $work The work.
	 * @return T
	 */
	public function batch( Closure $work ): mixed {
		$was           = $this->listing;
		$this->listing = array();
		try {
			return $work();
		} finally {
			$this->listing = $was;
		}
	}

	/**
	 * The print files named by a prefix, the name as stored: from the batch's one listing of the folder where a batch
	 * runs (D-2729), else looked for by the prefix, as text: the folder's own path may hold what a pattern reads
	 * (SEC-11, D-2836).
	 *
	 * @param string $folder The folder.
	 * @param string $prefix A stem or a token.
	 * @return list<string>
	 */
	private function printed( string $folder, string $prefix ): array {
		if ( null === $this->listing ) {
			return array_map( 'basename', FolderFiles::starting( $folder, $prefix . '.print.' ) );
		}
		if ( array() === $this->listing ) {
			$this->listing = self::listed( $folder );
		}
		return $this->listing[ $prefix ] ?? array();
	}

	/**
	 * The folder's print files by the prefix they are named by, in one pass, and an entry no prefix has, so a folder
	 * with none is not listed again.
	 *
	 * @param string $folder The folder.
	 * @return array<string, list<string>>
	 */
	private static function listed( string $folder ): array {
		$listed = array( '' => array() );
		$names  = scandir( $folder );
		foreach ( false === $names ? array() : $names as $name ) {
			// By the one reading of a print file's name (the 1.11.0 audit's ALL-E-6, D-3416); prints() checks it again.
			if ( str_contains( $name, '.print.' ) ) {
				$listed[ PrintFile::of( $name ) ?? '' ][] = $name;
			}
		}
		return $listed;
	}
}
