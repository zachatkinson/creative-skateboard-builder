<?php
/**
 * An ICC profile written into a PNG or a JPEG on the disk.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use RuntimeException;
use SplFileObject;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The print file an image library wrote takes its profile where it lies (the release audit's PERF-1, D-3051; GD's
 * file too, D-3060). Held as a string to take it, a photo's file was in PHP three times over, its bytes, the chunks
 * kept and the two joined: a 600 DPI sheet of a photo, 99 MB, ended a 256 MB shop's job. Here the file's end moves up
 * by the profile's length a block at a time, its last block first, so no byte is written over before it is read, and
 * the profile goes into the room that leaves: PHP holds one block and the profile. The file has no colour chunk of
 * its own, which is how `ImagickPrintSheet` and `GdPrintSheet` write it, so none is taken out. WordPress's filesystem
 * reads and writes a file whole, so PHP's own file object does this.
 *
 * @since 1.10.0
 */
final class ProfiledFile {

	/**
	 * The bytes moved at a time.
	 */
	private const int BLOCK = 1048576;

	/**
	 * Put the profile into a file of either type, as `EmbeddedProfile` places it. Whether it is in: false where the
	 * file is not there, is not the type's, there is no profile, or the disk takes no more.
	 *
	 * @since 1.10.0
	 *
	 * @param string $path    The file's path.
	 * @param string $type    `jpeg`, or anything else for a PNG.
	 * @param string $profile The ICC profile's bytes.
	 */
	public static function embed( string $path, string $type, string $profile ): bool {
		try {
			$file = new SplFileObject( $path, 'r+b' );
		} catch ( RuntimeException ) {
			return false;
		}
		$piece = EmbeddedProfile::piece( (string) $file->fread( EmbeddedProfile::START ), $type, $profile );
		if ( null === $piece ) {
			return false;
		}
		[ $at, $bytes ] = $piece;
		for ( $end = $file->getSize(); $end > $at; $end -= $length ) {
			$length = min( self::BLOCK, $end - $at );
			if ( ! self::put( $file, $end - $length + strlen( $bytes ), self::got( $file, $end - $length, $length ) ) ) {
				return false;
			}
		}
		return self::put( $file, $at, $bytes );
	}

	/**
	 * A stretch of the file.
	 *
	 * @param SplFileObject $file   The file.
	 * @param int           $from   Where it starts.
	 * @param int           $length Its length.
	 */
	private static function got( SplFileObject $file, int $from, int $length ): string {
		$file->fseek( $from );
		return (string) $file->fread( $length );
	}

	/**
	 * Write bytes at a place in the file. Whether all of them were written.
	 *
	 * @param SplFileObject $file  The file.
	 * @param int           $at    The place.
	 * @param string        $bytes The bytes.
	 */
	private static function put( SplFileObject $file, int $at, string $bytes ): bool {
		$file->fseek( $at );
		return strlen( $bytes ) === $file->fwrite( $bytes );
	}
}
