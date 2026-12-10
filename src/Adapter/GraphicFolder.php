<?php
/**
 * The private folder shoppers' graphics are kept in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;
use DirectoryIterator;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `wp-content/uploads/creative-skateboard-builder/graphics/` (spec: Your own graphic, Storage). Before a file is
 * written there, the folder gets an empty `index.php`, so it is never listed, and the rules that refuse every direct
 * request: `.htaccess` for Apache (2.4's `Require` and 2.2's `Deny`) and `web.config` for IIS. A server that reads
 * neither, as nginx, still never lists the folder, and each name is 128 random bits (D-2102). WordPress's direct
 * filesystem is used, whatever the site's method: the folder is the web server's own uploads, as the pictures' are.
 *
 * @since 1.9.0
 */
final class GraphicFolder implements GraphicFiles, GraphicPrints {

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
		if ( null === $folder || ! wp_mkdir_p( $folder ) ) {
			return null;
		}
		$disk = LocalDisk::open();
		foreach ( self::RULES as $name => $rules ) {
			if ( ! is_file( $folder . '/' . $name ) && ! $disk->put_contents( $folder . '/' . $name, $rules, 0644 ) ) {
				return null;
			}
		}
		return $folder . '/' . $file;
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
		$path = self::at( $file );
		if ( null === $path ) {
			return true;
		}
		// wp_delete_file() says whether it deleted only from WordPress 6.7, and a filter may stop it, so the file is looked
		// for again, past PHP's record of what was there.
		wp_delete_file( $path );
		clearstatcache( true, $path );
		return ! is_file( $path );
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
		// The token is 32 hexadecimal characters, so the pattern has nothing glob() reads but its own `*`.
		$found = glob( $folder . '/' . $token . '.print.*' );
		$names = array_map( 'basename', false === $found ? array() : $found );
		return array_values( array_filter( $names, static fn( string $name ): bool => PrintFile::of( $name ) === $token ) );
	}

	/**
	 * A file of the folder that is there, or null. A name with a path in it is no file of the folder's.
	 *
	 * @param string $file The file's name.
	 */
	private static function at( string $file ): ?string {
		$folder = self::folder();
		if ( null === $folder || basename( $file ) !== $file || ! is_file( $folder . '/' . $file ) ) {
			return null;
		}
		return $folder . '/' . $file;
	}

	/**
	 * The folder, or null where the site has no uploads folder.
	 */
	private static function folder(): ?string {
		return UploadsFolder::of( Options::UPLOADS_FOLDER . '/' . GraphicKeys::FOLDER )['dir'] ?? null;
	}
}
