<?php
/**
 * The composed pictures' files, drawn with GD or Imagick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Composition;
use CreativeBranding\SkateboardBuilder\Port\PictureBytes;
use CreativeBranding\SkateboardBuilder\Port\PictureFailure;
use CreativeBranding\SkateboardBuilder\Port\PictureFiles;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\StoredNames;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the composed pictures' folder, `uploads/creative-skateboard-builder/pictures/` (D-196): a picture's file
 * drawn by `PictureRaster` from each layer's file in the Media Library, its address, its use, the pruning and the
 * last failure (C-107, D-1132). The file is written under a temporary name and moved into place, so a half-written
 * picture is never served. A layer whose file cannot be read leaves the picture undrawn: a picture missing a part
 * would show a build the shopper did not choose.
 *
 * @since 0.7.0
 */
final class WpPictureFiles implements PictureFiles, PictureFailure, PictureBytes {

	/**
	 * The folder in the uploads folder.
	 */
	public const FOLDER = Options::UPLOADS_FOLDER . '/pictures';

	/**
	 * The libraries, in the order tried.
	 */
	public const LIBRARIES = PictureRaster::LIBRARIES;

	/**
	 * How long a shown picture goes untouched: its file's time is a day's measure of when it was last used.
	 */
	private const TOUCHED = 86400;

	/**
	 * Constructor.
	 *
	 * @since 0.7.0
	 *
	 * @param list<string> $libraries The libraries to try, from LIBRARIES; tests name one, or none.
	 */
	public function __construct( private array $libraries = self::LIBRARIES ) {}

	/**
	 * Draw a composition.
	 *
	 * @since 0.7.0
	 *
	 * @param Composition $composition The drawing.
	 */
	public function draw( Composition $composition ): ?string {
		if ( $composition->isEmpty() ) {
			return self::EMPTY;
		}
		$folder = UploadsFolder::of( self::FOLDER );
		if ( null === $folder || ! wp_mkdir_p( $folder['dir'] ) ) {
			return self::NO_FOLDER;
		}
		$path = $folder['dir'] . '/' . $composition->name();
		if ( file_exists( $path ) ) {
			return null;
		}
		// Each layer's file and its own type, then a library that reads every one of those types.
		$files = array();
		$types = array();
		foreach ( $composition->placements as $placement ) {
			$file = WpLayerFile::of( $placement->attachment, $this->libraries );
			if ( null === $file ) {
				return self::LAYER_UNREADABLE;
			}
			$files[]                = array( $placement, $file['path'], $file['type'] );
			$types[ $file['type'] ] = $file['type'];
		}
		$raster  = new PictureRaster( $this->libraries );
		$library = $raster->library( $composition->canvas->type, ...array_values( $types ) );
		if ( null === $library ) {
			return self::NO_LIBRARY;
		}
		$temporary = $path . '.' . wp_generate_password( 8, false ) . '.tmp';
		$drawn     = $raster->draw( $composition, $files, $temporary, $library );
		if ( ! $drawn || ! file_exists( $temporary ) ) {
			wp_delete_file( $temporary );
			return self::DRAW_FAILED;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_rename -- Both paths are in wp_get_upload_dir()'s folder: a move within the plugin's own folder, so a half-written file is never served.
		if ( ! rename( $temporary, $path ) ) {
			wp_delete_file( $temporary );
			return self::MOVE_FAILED;
		}
		// The folder's count, where a prune has made one, grows by what was drawn (D-1777).
		$bytes = $this->bytes();
		if ( null !== $bytes ) {
			update_option( StoredNames::PICTURE_BYTES, $bytes + (int) filesize( $path ), false );
		}
		return null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
	 */
	public function bytes(): ?int {
		$bytes = get_option( StoredNames::PICTURE_BYTES, null );
		return is_numeric( $bytes ) ? max( 0, (int) $bytes ) : null;
	}

	/**
	 * The file's address.
	 *
	 * @since 0.7.0
	 *
	 * @param string $name A composition's name.
	 */
	public function url( string $name ): ?string {
		$folder = UploadsFolder::of( self::FOLDER );
		return null !== $folder && file_exists( $folder['dir'] . '/' . $name ) ? $folder['url'] . '/' . $name : null;
	}

	/**
	 * Note that a picture was shown, at most once a day.
	 *
	 * @since 0.7.0
	 *
	 * @param string $name A composition's name.
	 * @param int    $now  The moment, a UTC timestamp.
	 */
	public function used( string $name, int $now ): void {
		$folder = UploadsFolder::of( self::FOLDER );
		$path   = null === $folder ? '' : $folder['dir'] . '/' . basename( $name );
		$then   = '' !== $path && file_exists( $path ) ? filemtime( $path ) : false;
		if ( false !== $then && $then < $now - self::TOUCHED ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch, WordPressVIPMinimum.Functions.RestrictedFunctions.file_ops_touch -- The path is in wp_get_upload_dir()'s folder, the plugin's own.
			touch( $path, $now );
		}
	}

	/**
	 * Delete the pictures last used before a moment, then the oldest of the rest until the folder holds no more than
	 * a size.
	 *
	 * @since 0.7.0
	 *
	 * @param int $before    The moment, a UTC timestamp.
	 * @param int $mostBytes The most the folder may hold.
	 */
	public function prune( int $before, int $mostBytes ): int {
		$folder = UploadsFolder::of( self::FOLDER );
		if ( null === $folder || ! is_dir( $folder['dir'] ) ) {
			return 0;
		}
		$kept = array();
		$gone = 0;
		foreach ( (array) glob( $folder['dir'] . '/*' ) as $path ) {
			$path = (string) $path;
			$then = is_file( $path ) ? filemtime( $path ) : false;
			if ( false === $then ) {
				continue;
			}
			if ( $then < $before ) {
				wp_delete_file( $path );
				++$gone;
				continue;
			}
			$kept[] = array( $then, $path, (int) filesize( $path ) );
		}
		sort( $kept );
		$total = array_sum( array_column( $kept, 2 ) );
		foreach ( $kept as [ , $path, $bytes ] ) {
			if ( $total <= $mostBytes ) {
				break;
			}
			wp_delete_file( $path );
			$total -= $bytes;
			++$gone;
		}
		update_option( StoredNames::PICTURE_BYTES, $total, false );
		return $gone;
	}

	/**
	 * Why the last picture could not be drawn, or an empty string.
	 *
	 * @since 1.7.0
	 */
	public function failure(): string {
		$kept = get_option( StoredNames::PICTURE_FAILED, '' );
		return is_string( $kept ) ? $kept : '';
	}

	/**
	 * Keeps why a picture could not be drawn, or forgets it once one is drawn; written only when it changes.
	 *
	 * @since 1.7.0
	 *
	 * @param string $reason One of the reasons, or an empty string.
	 */
	public function failed( string $reason ): void {
		if ( $this->failure() === $reason ) {
			return;
		}
		if ( '' === $reason ) {
			delete_option( StoredNames::PICTURE_FAILED );
			return;
		}
		update_option( StoredNames::PICTURE_FAILED, $reason, false );
	}

	/**
	 * Whether pictures can be written.
	 *
	 * @since 0.7.0
	 */
	public function writable(): bool {
		$folder = UploadsFolder::of( self::FOLDER );
		if ( null === $folder ) {
			return false;
		}
		$dir = $folder['dir'];
		while ( ! is_dir( $dir ) && dirname( $dir ) !== $dir ) {
			$dir = dirname( $dir );
		}
		return wp_is_writable( $dir );
	}

	/**
	 * The library a picture of this type is drawn with: the first that reads every layer type given, PNG and WebP
	 * when none is, and writes the picture's.
	 *
	 * @since 0.7.0
	 *
	 * @param string $type      The picture's MIME type.
	 * @param string ...$layers The layers' types.
	 */
	public function library( string $type, string ...$layers ): ?string {
		return ( new PictureRaster( $this->libraries ) )->library( $type, ...$layers );
	}
}
