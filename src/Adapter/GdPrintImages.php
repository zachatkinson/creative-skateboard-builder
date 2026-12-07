<?php
/**
 * Makes a graphic's print file with GD, and with ImageMagick for CMYK.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Port\PrintImages;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;
use GdImage;
use Imagick;
use ImagickException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GD, which WordPress's own image editor needs and every host has, draws the file: a white sheet the layout's size,
 * the original resampled to its placed size, turned and set on it, cropped by the sheet's edges; a PNG, or a JPEG at
 * quality 95, with the resolution written in (D-2207). WordPress's image editors scale and crop one image, but none
 * lays one on another, so GD's own functions draw it, as `PictureRaster` draws the build's picture. For CMYK, only
 * where it is asked for a JPEG and ImageMagick is here, the JPEG is converted after: a plain conversion, with no
 * print supplier's profile. Otherwise the file stays sRGB, and says so.
 *
 * @since 1.10.0
 */
final class GdPrintImages implements PrintImages {

	/**
	 * A JPEG's quality.
	 */
	private const int QUALITY = 95;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param string      $from   The original's path.
	 * @param PrintLayout $layout Where the graphic sits.
	 * @param string      $to     The file's path.
	 * @param string      $type   `png` or `jpeg`.
	 * @param bool        $cmyk   Whether CMYK is asked for.
	 */
	public function make( string $from, PrintLayout $layout, string $to, string $type, bool $cmyk ): ?string {
		wp_raise_memory_limit( 'image' );
		$bytes = LocalDisk::open()->get_contents( $from );
		$art   = is_string( $bytes ) && '' !== $bytes ? imagecreatefromstring( $bytes ) : false;
		if ( false === $art ) {
			return null;
		}
		$sheet = self::sheet( $art, $layout );
		if ( null === $sheet || ! self::save( $sheet, $to, $type, $layout->dpi ) ) {
			return null;
		}
		return $cmyk && 'jpeg' === $type && self::cmyk( $to, $layout->dpi ) ? 'cmyk' : 'srgb';
	}

	/**
	 * The sheet with the graphic set on it, or null where GD can't make it.
	 *
	 * @param GdImage     $art    The original.
	 * @param PrintLayout $layout Where it sits.
	 */
	private static function sheet( GdImage $art, PrintLayout $layout ): ?GdImage {
		$sheet  = imagecreatetruecolor( max( 1, $layout->width ), max( 1, $layout->height ) );
		$scaled = imagecreatetruecolor( max( 1, $layout->artWidth ), max( 1, $layout->artHeight ) );
		$white  = imagecolorallocate( $sheet, 255, 255, 255 );
		$clear  = imagecolorallocatealpha( $scaled, 255, 255, 255, 127 );
		if ( false === $white || false === $clear ) {
			return null;
		}
		imagefill( $sheet, 0, 0, $white );
		imagealphablending( $scaled, false );
		imagesavealpha( $scaled, true );
		imagefill( $scaled, 0, 0, $clear );
		imagecopyresampled( $scaled, $art, 0, 0, 0, 0, $layout->artWidth, $layout->artHeight, imagesx( $art ), imagesy( $art ) );
		// GD turns counter-clockwise; the placement's turn is clockwise.
		$turned = 0 === $layout->turn % 360 ? $scaled : imagerotate( $scaled, -$layout->turn, $clear );
		if ( false === $turned ) {
			return null;
		}
		imagealphablending( $sheet, true );
		imagecopy( $sheet, $turned, $layout->x - intdiv( imagesx( $turned ), 2 ), $layout->y - intdiv( imagesy( $turned ), 2 ), 0, 0, imagesx( $turned ), imagesy( $turned ) );
		return $sheet;
	}

	/**
	 * Write the sheet, with its resolution.
	 *
	 * @param GdImage $sheet The sheet.
	 * @param string  $to    The file's path.
	 * @param string  $type  `png` or `jpeg`.
	 * @param int     $dpi   Its pixels an inch.
	 */
	private static function save( GdImage $sheet, string $to, string $type, int $dpi ): bool {
		imageresolution( $sheet, $dpi, $dpi );
		return 'jpeg' === $type ? imagejpeg( $sheet, $to, self::QUALITY ) : imagepng( $sheet, $to, 6 );
	}

	/**
	 * Convert a JPEG to CMYK with ImageMagick, where it is here. Whether it was converted.
	 *
	 * @param string $path The JPEG.
	 * @param int    $dpi  Its pixels an inch.
	 */
	private static function cmyk( string $path, int $dpi ): bool {
		if ( ! class_exists( Imagick::class ) ) {
			return false;
		}
		try {
			$image = new Imagick( $path );
			$image->transformImageColorspace( Imagick::COLORSPACE_CMYK );
			$image->setImageUnits( Imagick::RESOLUTION_PIXELSPERINCH );
			$image->setImageResolution( $dpi, $dpi );
			$image->setImageCompressionQuality( self::QUALITY );
			$written = $image->writeImage( $path );
			$image->clear();
			return $written;
		} catch ( ImagickException ) {
			return false;
		}
	}
}
