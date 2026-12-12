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
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;
use CreativeBranding\SkateboardBuilder\Port\GraphicStems;
use DirectoryIterator;
use CreativeBranding\SkateboardBuilder\Support\FolderFiles;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;
use CreativeBranding\SkateboardBuilder\Support\Options;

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
 * @since 1.9.0
 */
final class GraphicFolder implements GraphicFiles, GraphicPrints, GraphicStems {

	/**
	 * The folder's print files by prefix while a batch runs, listed on the first need; empty until then, and null
	 * outside a batch (D-2729).
	 *
	 * @var array<string, list<string>>|null
	 */
	private static ?array $listing = null;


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
	 * @param int $floor The output buffers a file is sent past: those above it are flushed and closed first. None on a
	 *                   request; a test keeps its own runner's (PERF-9, D-2301).
	 */
	public function __construct( private int $floor = 0 ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function path( string $file ): ?string {
		$folder = self::folder();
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
		$found = self::at( $file );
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
		return $folder . '/' . ( self::recorded( $file ) ?? self::stored( $file, $key ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function found( string $file ): ?string {
		return self::at( $file );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param string $file The file's name.
	 */
	public function size( string $file ): int {
		$path = self::at( $file );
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
		$path = self::at( $file );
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
		foreach ( self::names( $file ) as $name ) {
			$path = self::one( $name );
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
		$folder = self::folder();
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
		$folder = self::folder();
		if ( null === $folder || ! GraphicToken::is( $token ) ) {
			return array();
		}
		$names = array();
		// Under the stem its record keeps, the site's key's, or the token where the graphic was uploaded before 1.10.0
		// (D-2700, D-2715); named by the token either way.
		foreach ( array_unique( array( GraphicPosts::stemOf( $token ) ?? $token, $this->stem( $token ) ?? $token, $token ) ) as $prefix ) {
			foreach ( self::printed( $folder, $prefix ) as $name ) {
				if ( PrintFile::of( $name ) === $prefix ) {
					$names[] = GraphicStem::named( $name, $token );
				}
			}
		}
		return array_values( array_unique( $names ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function keyHolds(): bool {
		$folder = self::folder();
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
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function stemOf( string $token ): ?string {
		// The folder made, with its rules, its key and the key's mark, as for any file stored now.
		$mark = GraphicToken::is( $token ) ? $this->path( GraphicNameKey::MARK ) : null;
		return null === $mark || ! $this->keyHolds() ? null : $this->stem( $token );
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
		$folder = self::folder();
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
		$was           = self::$listing;
		self::$listing = array();
		try {
			return $work();
		} finally {
			self::$listing = $was;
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
	private static function printed( string $folder, string $prefix ): array {
		if ( null === self::$listing ) {
			return array_map( 'basename', FolderFiles::starting( $folder, $prefix . '.print.' ) );
		}
		if ( array() === self::$listing ) {
			self::$listing = self::listed( $folder );
		}
		return self::$listing[ $prefix ] ?? array();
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
			if ( str_contains( $name, '.print.' ) ) {
				$listed[ substr( $name, 0, 32 ) ][] = $name;
			}
		}
		return $listed;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The new graphic's token.
	 */
	public function fresh( string $token ): void {
		GraphicPosts::remember( $token, null );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function adopt(): bool {
		$mark = $this->path( GraphicNameKey::MARK );
		// The key is made where the site has none, the case Site Health offers this for: with `current()` a lost key
		// left "Use this site's key" doing nothing (the release audit's UPD-4, D-2838).
		$key = GraphicNameKey::made();
		return null !== $mark && null !== $key && LocalDisk::open()->put_contents( $mark, GraphicStem::mark( $key ), 0644 );
	}


	/**
	 * The stem a token's files are stored under, or null where the site has no key.
	 *
	 * @param string $token The graphic's token.
	 */
	private function stem( string $token ): ?string {
		$key = GraphicNameKey::current();
		return null === $key || ! GraphicToken::is( $token ) ? null : GraphicStem::of( $token, $key );
	}

	/**
	 * A file of the folder that is there, under its stem or its own name, or null.
	 *
	 * @param string $file The file's name.
	 */
	private static function at( string $file ): ?string {
		foreach ( self::names( $file ) as $name ) {
			$path = self::one( $name );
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
	 * @param string $name The name.
	 */
	private static function one( string $name ): ?string {
		$folder = self::folder();
		if ( null === $folder || basename( $name ) !== $name || ! is_file( $folder . '/' . $name ) ) {
			return null;
		}
		return $folder . '/' . $name;
	}

	/**
	 * The names a file may be stored under: its stem's first, then its own.
	 *
	 * @param string $file The file's name.
	 * @return list<string>
	 */
	private static function names( string $file ): array {
		$recorded = self::recorded( $file );
		return array_values( array_unique( null === $recorded ? array( self::stored( $file, GraphicNameKey::current() ), $file ) : array( $recorded, self::stored( $file, GraphicNameKey::current() ), $file ) ) );
	}

	/**
	 * The name a graphic's file has under the stem its record keeps, or null where it keeps none (D-2715).
	 *
	 * @param string $file The file's name, by its token.
	 */
	private static function recorded( string $file ): ?string {
		$token = GraphicToken::ofFile( $file );
		$stem  = null === $token ? null : GraphicPosts::stemOf( $token );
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

	/**
	 * The folder, or null where the site has no uploads folder.
	 */
	private static function folder(): ?string {
		return UploadsFolder::of( Options::UPLOADS_FOLDER . '/' . GraphicKeys::FOLDER )['dir'] ?? null;
	}
}
