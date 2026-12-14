<?php
/**
 * The private folder shoppers' graphics are kept in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;
use CreativeBranding\SkateboardBuilder\Port\GraphicStems;
use DirectoryIterator;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `wp-content/uploads/creative-skateboard-builder/graphics/` (spec: Your own graphic, Storage). Before a file is
 * written there, the folder gets an empty `index.php`, so it is never listed, and the rules that refuse every direct
 * request: `.htaccess` for Apache (2.4's `Require` and 2.2's `Deny`) and `web.config` for IIS. A server that reads
 * neither, as nginx, still never lists the folder, and each name is 128 bits no one outside the site can make (D-2102).
 * From 1.10.0 a file is written under its token's stem, keyed by the site's secret, not its token, which the graphic's
 * address and a log carry; a file written before keeps its token's name until it expires, and every read and delete
 * finds either (A4's audit, Routes F7, D-2700; Zach, 9 Dec). Callers name files by token alone. WordPress's direct
 * filesystem is used, whatever the site's method: the folder is the web server's own uploads, as the pictures' are.
 *
 * This class keeps the files: written, found, sized, sent, deleted and listed by age. Which name a file has is
 * `GraphicFileNames`', a graphic's print files `GraphicPrintFiles`', and the key the names are made under
 * `GraphicFolderKey`'s; it answers `GraphicPrints` and `GraphicStems` by passing each on, as the services ask the
 * folder they hold whether it is one (D-1351; the release audit's COH-P P-11, D-3020).
 *
 * @since 1.9.0
 */
final class GraphicFolder implements GraphicFiles, GraphicPrints, GraphicStems {

	/**
	 * The rules each server reads, by file.
	 */
	private const array RULES = array(
		'index.php'  => "<?php\n// Silence is golden.\n",
		'.htaccess'  => "# Creative Skateboard Builder: shoppers' graphics are served only through the shop.\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\n",
		'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n\t<system.webServer>\n\t\t<authorization>\n\t\t\t<deny users=\"*\" />\n\t\t</authorization>\n\t</system.webServer>\n</configuration>\n",
	);

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param int                     $floor The output buffers a file is sent past: those above it are flushed and closed
	 *                                       first. None on a request; a test keeps its own runner's (PERF-9, D-2301).
	 * @param GraphicRecordsRead|null $read  @since 1.10.0. The records this request has read, the container's one, which
	 *                                       the store fills; a folder built by hand keeps its own (D-3020).
	 */
	public function __construct( private int $floor = 0, ?GraphicRecordsRead $read = null ) {
		$this->names  = new GraphicFileNames( $read ?? new GraphicRecordsRead() );
		$this->prints = new GraphicPrintFiles( $this->names );
		$this->key    = new GraphicFolderKey( $this->names );
	}

	/**
	 * The names a graphic's files have in the folder.
	 *
	 * @var GraphicFileNames
	 */
	private GraphicFileNames $names;

	/**
	 * Each graphic's print files.
	 *
	 * @var GraphicPrintFiles
	 */
	private GraphicPrintFiles $prints;

	/**
	 * The key the folder's files are named under.
	 *
	 * @var GraphicFolderKey
	 */
	private GraphicFolderKey $key;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function path( string $file ): ?string {
		$folder = $this->names->folder();
		// A name with a path in it, or one that names a folder, is no file of the folder's, as `one()` says for a read
		// (A4's routes audit, F4, D-2710).
		if ( null === $folder || basename( $file ) !== $file || in_array( $file, array( '', '.', '..' ), true ) || ! wp_mkdir_p( $folder ) ) {
			return null;
		}
		$disk = LocalDisk::open();
		foreach ( self::RULES as $name => $rules ) {
			if ( ! is_file( $folder . '/' . $name ) && ! $disk->put_contents( $folder . '/' . $name, $rules, 0644 ) ) {
				return null;
			}
		}
		// A file that is there is written in place, by whichever name; a new one goes under its stem, the key made where
		// it is missing (A4's lane audit, F3, D-2704).
		$found = $this->names->at( $file );
		if ( null !== $found ) {
			return $found;
		}
		$key = GraphicNameKey::made();
		// The folder keeps the mark of the key its first file is stored under, so another key is told (F2, D-2705).
		if ( null !== $key && ! is_file( $folder . '/' . GraphicNameKey::MARK ) && ! $disk->put_contents( $folder . '/' . GraphicNameKey::MARK, GraphicStem::mark( $key ), 0644 ) ) {
			return null;
		}
		// Under the stem its record keeps, where it keeps one, so a graphic's files share a name whatever the key since
		// (D-2715); else under the site's key.
		return $folder . '/' . $this->names->written( $file, $key );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function found( string $file ): ?string {
		return $this->names->at( $file );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function size( string $file ): int {
		$path = $this->names->at( $file );
		$size = null === $path ? false : filesize( $path );
		return false === $size ? 0 : $size;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function send( string $file ): bool {
		$path = $this->names->at( $file );
		if ( null === $path ) {
			return false;
		}
		// What is buffered goes out first, and each buffer is closed: one a host's `output_buffering` or a plugin's
		// `ob_start()` opened would hold the whole file in memory before a byte left (PERF-9, D-2301).
		while ( ob_get_level() > $this->floor && ob_end_flush() ) {
			continue;
		}
		// A file of the folder's own by its checked name, never an address: readfile() writes it out in PHP's chunks,
		// so a 10 MB graphic is not held in memory (audit #18, D-2235). Exempted by name in gate 5 and PHPStan's list.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- WP_Filesystem has no way to stream a file to the answer.
		return false !== readfile( $path );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function delete( string $file ): bool {
		$gone = true;
		// By both names: a file written before 1.10.0 has its token's (D-2700).
		foreach ( $this->names->names( $file ) as $name ) {
			$path = $this->names->one( $name );
			if ( null === $path ) {
				continue;
			}
			// wp_delete_file() says whether it deleted only from WordPress 6.7, and a filter may stop it, so the file is
			// looked for again, past PHP's record of what was there.
			wp_delete_file( $path );
			clearstatcache( true, $path );
			$gone = ! is_file( $path ) && $gone;
		}
		return $gone;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $before The moment, as a UTC timestamp.
	 * @param int $most   How many at most.
	 * @return list<string>
	 */
	public function older( int $before, int $most ): array {
		$folder = $this->names->folder();
		$names  = array();
		if ( null === $folder || ! is_dir( $folder ) || $most < 1 ) {
			return $names;
		}
		foreach ( new DirectoryIterator( $folder ) as $entry ) {
			if ( $entry->isFile() && null !== GraphicToken::ofFile( $entry->getFilename() ) && $entry->getMTime() < $before ) {
				$names[] = $entry->getFilename();
				if ( count( $names ) >= $most ) {
					break;
				}
			}
		}
		return $names;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function prints( string $token ): array {
		return $this->prints->prints( $token );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function keyHolds(): bool {
		return $this->key->holds();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function stemOf( string $token ): ?string {
		// The folder made, with its rules, its key and the key's mark, as for any file stored now.
		$mark = GraphicToken::is( $token ) ? $this->path( GraphicNameKey::MARK ) : null;
		return null === $mark ? null : $this->key->stemOf( $token );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $stem  The stem its record keeps.
	 */
	public function keyed( string $token, string $stem ): void {
		$this->key->keyed( $token, $stem );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @template T
	 * @param Closure(): T $work The work.
	 * @return T
	 */
	public function batch( Closure $work ): mixed {
		return $this->prints->batch( $work );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The new graphic's token.
	 */
	public function fresh( string $token ): void {
		$this->names->fresh( $token );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function adopt(): bool {
		return $this->key->adopt( $this->path( GraphicNameKey::MARK ) );
	}
}
