<?php
/**
 * A graphic's print file, drawn with GD.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use GdImage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GD, which WordPress's own image editor needs and every host has, draws the file where it is the image library: a
 * white sheet the layout's size, the original resampled to its placed size, turned and set on it, cropped by the
 * sheet's edges; a PNG, or a JPEG at quality 95, with the resolution written in (D-2207). WordPress's image editors
 * scale and crop one image, but none lays one on another, so GD's own functions draw it, as `PictureRaster` draws the
 * build's picture. GD writes the file to the disk itself, as ImageMagick does, and the sRGB profile is put into it
 * there (`ProfiledFile`, D-2503, D-3060). The memory was asked first (D-2504); a graphic that is not turned is drawn
 * with less than was asked, the original and the sheet alone (D-3061).
 *
 * @since 1.10.0
 */
final class GdPrintSheet {

	/**
	 * A JPEG's quality, for either library's file (COH-P's P-14, D-2985).
	 *
	 * @since 1.10.0
	 */
	public const int QUALITY = 95;

	/**
	 * The level a PNG is deflated at, zlib's fastest, with GD's own choice of filter, as ImageMagick's file is
	 * (`ImagickPrintSheet`, D-3053). A photo is most of what a shopper sends, and deflate at the level GD's file had,
	 * 6, shrinks one little and slowly: a 600 DPI photo's file took 43.8 s to write, past the 12 s the file has, where
	 * at this level it takes 6.3 s and is a fifth larger, 118 MB for 99 MB (D-3060).
	 */
	private const int DEFLATE = 1;

	/**
	 * Draw the file and write it at a path with the profile embedded. Whether it was made: not where GD can't read
	 * the original, draw the file or write it. GD writes it to the disk itself and the profile goes into it there
	 * (`ProfiledFile`), as ImageMagick's does (D-3051), so PHP never holds the file: it was written into
	 * PHP's output buffer, taken from it as a string and copied again as the profile was joined in, beside the
	 * images GD holds (D-3060). It is written under another name and moved into place once whole (`PartFile`).
	 *
	 * @since 1.10.0
	 *
	 * @param string      $from    The original's path.
	 * @param PrintLayout $layout  Where the graphic sits.
	 * @param string      $to      The file's path.
	 * @param string      $type    `png` or `jpeg`.
	 * @param string      $profile The sRGB profile's bytes.
	 */
	public static function write( string $from, PrintLayout $layout, string $to, string $type, string $profile ): bool {
		wp_raise_memory_limit( 'image' );
		$art   = self::original( $from );
		$sheet = null === $art ? null : self::sheet( $art, $layout );
		// The original has been drawn: its memory is given back before the file is written.
		unset( $art );
		if ( null === $sheet ) {
			return false;
		}
		return PartFile::whole(
			$to,
			static fn( string $part ): bool => self::saved( $sheet, $type, $layout->dpi, $part ) && ProfiledFile::embed( $part, $type, $profile )
		);
	}

	/**
	 * The original, read by its own type's function, or null where it is no PNG or JPEG or GD can't decode it. A file
	 * cut short raises a warning though its type is right, so PHP's handler is held for the one decode, as
	 * `WpLayerFile::gd()` holds it (ALL-E7 and the tests lane's finding, D-3023).
	 *
	 * @param string $from The original's path.
	 */
	private static function original( string $from ): ?GdImage {
		$kind = PrintOriginal::type( $from );
		if ( null === $kind ) {
			return null;
		}
		$art = self::quietly( static fn(): GdImage|false => GraphicType::Png === $kind ? imagecreatefrompng( $from ) : imagecreatefromjpeg( $from ) );
		return $art instanceof GdImage ? $art : null;
	}

	/**
	 * GD's work with PHP's handler held for it and put back after: GD raises a warning for a file it can't decode
	 * or a path it can't write, and answers false as well, which is what the job reads.
	 *
	 * @template T
	 * @param \Closure(): T $work The one call.
	 * @return T
	 */
	private static function quietly( \Closure $work ): mixed {
		set_error_handler( static fn(): bool => true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Held for one call, and put back below.
		try {
			return $work();
		} finally {
			restore_error_handler();
		}
	}

	/**
	 * The sheet with the graphic set on it, or null where GD can't make it.
	 *
	 * @param GdImage     $art    The original.
	 * @param PrintLayout $layout Where it sits.
	 */
	private static function sheet( GdImage $art, PrintLayout $layout ): ?GdImage {
		$sheet = imagecreatetruecolor( max( 1, $layout->width ), max( 1, $layout->height ) );
		$white = imagecolorallocate( $sheet, 255, 255, 255 );
		if ( false === $white ) {
			return null;
		}
		// A rectangle, not `imagefill()`: a flood fill keeps a stack of four bytes for every pixel of the image while
		// it runs, 393 MB more for a 600 DPI sheet, and takes half as long again (D-3061).
		imagefilledrectangle( $sheet, 0, 0, imagesx( $sheet ) - 1, imagesy( $sheet ) - 1, $white );
		imagealphablending( $sheet, true );
		if ( 0 === $layout->turn % 360 ) {
			// A graphic that is not turned is resampled straight onto the sheet, each pixel blended as it is set, which
			// is what a copy of the scaled graphic does a pixel at a time: the same pixels, with no second image the
			// sheet's size held and copied (D-3061).
			imagecopyresampled( $sheet, $art, $layout->x - intdiv( $layout->artWidth, 2 ), $layout->y - intdiv( $layout->artHeight, 2 ), 0, 0, $layout->artWidth, $layout->artHeight, imagesx( $art ), imagesy( $art ) );
			return $sheet;
		}
		$turned = self::turned( $art, $layout );
		if ( null === $turned ) {
			return null;
		}
		imagecopy( $sheet, $turned, $layout->x - intdiv( imagesx( $turned ), 2 ), $layout->y - intdiv( imagesy( $turned ), 2 ), 0, 0, imagesx( $turned ), imagesy( $turned ) );
		return $sheet;
	}

	/**
	 * The graphic at its placed size, turned into the turned box, clear round it, or null where GD can't make it.
	 *
	 * @param GdImage     $art    The original.
	 * @param PrintLayout $layout Where it sits.
	 */
	private static function turned( GdImage $art, PrintLayout $layout ): ?GdImage {
		$scaled = imagecreatetruecolor( max( 1, $layout->artWidth ), max( 1, $layout->artHeight ) );
		$clear  = imagecolorallocatealpha( $scaled, 255, 255, 255, 127 );
		if ( false === $clear ) {
			return null;
		}
		// The scaled copy needs no fill: the resampled original is written over every pixel of it, its alpha with it.
		imagealphablending( $scaled, false );
		imagesavealpha( $scaled, true );
		imagecopyresampled( $scaled, $art, 0, 0, 0, 0, $layout->artWidth, $layout->artHeight, imagesx( $art ), imagesy( $art ) );
		// GD turns counter-clockwise; the placement's turn is clockwise.
		$turned = imagerotate( $scaled, -$layout->turn, $clear );
		return false === $turned ? null : $turned;
	}

	/**
	 * The sheet written to a path as a file of the type, with its resolution. Whether GD wrote it.
	 *
	 * @param GdImage $sheet The sheet.
	 * @param string  $type  `png` or `jpeg`.
	 * @param int     $dpi   Its pixels an inch.
	 * @param string  $to    Where to write it.
	 */
	private static function saved( GdImage $sheet, string $type, int $dpi, string $to ): bool {
		imageresolution( $sheet, $dpi, $dpi );
		return self::quietly( static fn(): bool => 'jpeg' === $type ? imagejpeg( $sheet, $to, self::QUALITY ) : imagepng( $sheet, $to, self::DEFLATE ) );
	}
}
