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
 * build's picture. The sRGB profile is embedded after (D-2503), and the memory was asked first (D-2504).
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
	 * The file's bytes with the profile embedded, or null where GD can't read the original or draw the file.
	 *
	 * @since 1.10.0
	 *
	 * @param string      $from    The original's path.
	 * @param PrintLayout $layout  Where the graphic sits.
	 * @param string      $type    `png` or `jpeg`.
	 * @param string      $profile The sRGB profile's bytes.
	 */
	public static function bytes( string $from, PrintLayout $layout, string $type, string $profile ): ?string {
		wp_raise_memory_limit( 'image' );
		$art = self::original( $from );
		if ( null === $art ) {
			return null;
		}
		$sheet = self::sheet( $art, $layout );
		$made  = null === $sheet ? null : self::saved( $sheet, $type, $layout->dpi );
		if ( null === $made ) {
			return null;
		}
		return EmbeddedProfile::in( $made, $type, $profile );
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
		set_error_handler( static fn(): bool => true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Held for one decode, and put back below.
		try {
			$art = GraphicType::Png === $kind ? imagecreatefrompng( $from ) : imagecreatefromjpeg( $from );
		} finally {
			restore_error_handler();
		}
		return $art instanceof GdImage ? $art : null;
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
	 * The sheet's file, with its resolution, or null where GD can't write it.
	 *
	 * @param GdImage $sheet The sheet.
	 * @param string  $type  `png` or `jpeg`.
	 * @param int     $dpi   Its pixels an inch.
	 */
	private static function saved( GdImage $sheet, string $type, int $dpi ): ?string {
		imageresolution( $sheet, $dpi, $dpi );
		ob_start();
		$written = 'jpeg' === $type ? imagejpeg( $sheet, null, self::QUALITY ) : imagepng( $sheet, null, 6 );
		$bytes   = ob_get_clean();
		return $written && is_string( $bytes ) && '' !== $bytes ? $bytes : null;
	}
}
