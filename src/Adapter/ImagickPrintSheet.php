<?php
/**
 * A graphic's print file, drawn with ImageMagick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use Imagick;
use ImagickException;
use ImagickPixel;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where ImageMagick is the image library, it draws the file as GD would (`GdPrintSheet`): a white sheet the layout's
 * size, the original resized to its placed size, turned clockwise and set on it; truecolour, so the file is the same
 * either way (D-2504). It runs under ImageMagick's own resource limits, which the host sets in its policy, as the
 * upload's save does. Until A4 it was held to the memory PHP's limit leaves image work, about 100 MB in a 256 MB shop:
 * past it the pixels went to ImageMagick's disk cache, and a 600 DPI file took five minutes, past any request's time,
 * where under ImageMagick's own limits it takes fifteen seconds (A4's benchmark, D-2686). Its colour chunks
 * give way to the sRGB profile, embedded as GD's file has it (`EmbeddedProfile`, D-2503).
 *
 * @since 1.10.0
 */
final class ImagickPrintSheet {

	/**
	 * The file's bytes with the profile embedded, or null where ImageMagick can't read the original or draw the file.
	 *
	 * @since 1.10.0
	 *
	 * @param string      $from    The original's path.
	 * @param PrintLayout $layout  Where the graphic sits.
	 * @param string      $type    `png` or `jpeg`.
	 * @param string      $profile The sRGB profile's bytes.
	 */
	public static function bytes( string $from, PrintLayout $layout, string $type, string $profile ): ?string {
		try {
			$made = self::drawn( $from, $layout, $type );
		} catch ( ImagickException ) {
			$made = null;
		}
		if ( null === $made ) {
			return null;
		}
		return EmbeddedProfile::in( $made, $type, $profile );
	}

	/**
	 * The file drawn, without a profile, or null where the original is no PNG or JPEG.
	 *
	 * @param string      $from   The original's path.
	 * @param PrintLayout $layout Where the graphic sits.
	 * @param string      $type   `png` or `jpeg`.
	 * @throws ImagickException Where ImageMagick can't read or draw it.
	 */
	private static function drawn( string $from, PrintLayout $layout, string $type ): ?string {
		// By the coder of its own type, never one ImageMagick chooses by the content (ALL-E7, D-3023).
		$coder = PrintOriginal::coder( $from );
		if ( null === $coder ) {
			return null;
		}
		$art = new Imagick();
		$art->readImage( $coder . ':' . $from );
		$art->setImageAlphaChannel( Imagick::ALPHACHANNEL_SET );
		$art->resizeImage( max( 1, $layout->artWidth ), max( 1, $layout->artHeight ), Imagick::FILTER_LANCZOS, 1 );
		if ( 0 !== $layout->turn % 360 ) {
			// ImageMagick turns clockwise, as the placement does, into the turned box, as GD's imagerotate() does.
			$art->rotateImage( new ImagickPixel( 'transparent' ), $layout->turn );
		}
		$sheet = new Imagick();
		$sheet->newImage( max( 1, $layout->width ), max( 1, $layout->height ), new ImagickPixel( 'white' ) );
		$sheet->compositeImage( $art, Imagick::COMPOSITE_OVER, $layout->x - intdiv( $art->getImageWidth(), 2 ), $layout->y - intdiv( $art->getImageHeight(), 2 ) );
		$art->clear();
		// A new sheet has no metadata of its own; `stripImage()` would drop the resolution with the rest, so only the
		// chunks GD doesn't write are left out, and `EmbeddedProfile` replaces the colour ones.
		$sheet->setOption( 'png:exclude-chunk', 'bKGD,date,tIME,tEXt,zTXt,iTXt' );
		$sheet->setImageUnits( Imagick::RESOLUTION_PIXELSPERINCH );
		$sheet->setImageResolution( $layout->dpi, $layout->dpi );
		$sheet->setImageAlphaChannel( Imagick::ALPHACHANNEL_REMOVE );
		if ( 'jpeg' === $type ) {
			$sheet->setImageFormat( 'jpeg' );
			$sheet->setImageCompressionQuality( GdPrintSheet::QUALITY );
		} else {
			$sheet->setImageFormat( 'png' );
			// Truecolour, as GD writes it, not a palette ImageMagick might choose for a few colours.
			$sheet->setOption( 'png:color-type', '2' );
		}
		$bytes = $sheet->getImageBlob();
		$sheet->clear();
		return $bytes;
	}
}
