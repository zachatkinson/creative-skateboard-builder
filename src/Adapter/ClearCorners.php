<?php
/**
 * Whether a layer image's corners are transparent.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Imagick;
use ImagickException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the background is transparent, read from the four corners, where a cut-out shot nose up has no board (D-190):
 * GD where it reads the type, Imagick where it has the type's coder, and not known with neither. Only the corners are
 * read, so a large image costs one decode and four lookups. It reads a file and needs no WordPress, so it is unit
 * tested (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `WpLayerImages::clear()`, `::gd()` and `::imagick()`.
 */
final class ClearCorners {

	/**
	 * Whether the four corners are fully transparent; null when no library named reads the type.
	 *
	 * @since 1.9.0
	 *
	 * @param list<string> $libraries The libraries, in the order tried.
	 * @param string       $file      The file.
	 * @param string       $type      Its media type.
	 */
	public static function of( array $libraries, string $file, string $type ): ?bool {
		foreach ( $libraries as $library ) {
			if ( 'gd' === $library && WpLayerFile::gdReads( $type ) ) {
				return self::gd( $file, $type );
			}
			if ( 'imagick' === $library && WpLayerFile::imagickReads( $type ) ) {
				return self::imagick( $file, $type );
			}
		}
		return null;
	}

	/**
	 * The corners, read by GD. GD's alpha runs from 0, opaque, to 127, transparent.
	 *
	 * @param string $file The file.
	 * @param string $type Its media type.
	 */
	private static function gd( string $file, string $type ): ?bool {
		$image = WpLayerFile::gd( $file, $type );
		if ( null === $image ) {
			return null;
		}
		$right = imagesx( $image ) - 1;
		$foot  = imagesy( $image ) - 1;
		foreach ( self::corners( $right, $foot ) as $corner ) {
			$colour = imagecolorat( $image, $corner[0], $corner[1] );
			if ( false === $colour || 127 !== ( imagecolorsforindex( $image, $colour )['alpha'] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * The corners, read by Imagick with the type's own coder. Its alpha runs from 0, transparent, to 1, opaque.
	 *
	 * @param string $file The file.
	 * @param string $type Its media type.
	 */
	private static function imagick( string $file, string $type ): ?bool {
		$image = WpLayerFile::imagick( $file, $type );
		if ( null === $image ) {
			return null;
		}
		try {
			$right = $image->getImageWidth() - 1;
			$foot  = $image->getImageHeight() - 1;
			foreach ( self::corners( $right, $foot ) as $corner ) {
				if ( $image->getImagePixelColor( $corner[0], $corner[1] )->getColorValue( Imagick::COLOR_ALPHA ) > 0.0 ) {
					return false;
				}
			}
			return true;
		} catch ( ImagickException ) {
			return null;
		}
	}

	/**
	 * The four corners' pixels, each as its column and row, for both libraries (the whole read's W3-9).
	 *
	 * @param int $right The last column.
	 * @param int $foot  The last row.
	 * @return list<array{int, int}>
	 */
	private static function corners( int $right, int $foot ): array {
		return array( array( 0, 0 ), array( $right, 0 ), array( 0, $foot ), array( $right, $foot ) );
	}
}
