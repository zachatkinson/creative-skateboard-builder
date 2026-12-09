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
 * either way (D-2504). Its own memory, which PHP's limit doesn't count, is held to what PHP's leaves image work
 * (`WpImageMemory::free()`), memory-mapped files too, so a large file's pixels go to ImageMagick's disk cache rather
 * than past what the host allows; its limits are put back after, as they hold for the whole process. Its colour chunks
 * give way to the sRGB profile, embedded as GD's file has it (`EmbeddedProfile`, D-2503).
 *
 * @since 1.10.0
 */
final class ImagickPrintSheet {

	/**
	 * A JPEG's quality, as GD's.
	 */
	private const int QUALITY = 95;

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
		$kept = array(
			Imagick::RESOURCETYPE_MEMORY => Imagick::getResourceLimit( Imagick::RESOURCETYPE_MEMORY ),
			Imagick::RESOURCETYPE_MAP    => Imagick::getResourceLimit( Imagick::RESOURCETYPE_MAP ),
		);
		$free = WpImageMemory::free();
		if ( null !== $free ) {
			Imagick::setResourceLimit( Imagick::RESOURCETYPE_MEMORY, $free );
			Imagick::setResourceLimit( Imagick::RESOURCETYPE_MAP, $free );
		}
		try {
			$made = self::drawn( $from, $layout, $type );
		} catch ( ImagickException ) {
			$made = null;
		} finally {
			foreach ( $kept as $resource => $limit ) {
				Imagick::setResourceLimit( $resource, $limit );
			}
		}
		if ( null === $made ) {
			return null;
		}
		return 'jpeg' === $type ? EmbeddedProfile::jpeg( $made, $profile ) : EmbeddedProfile::png( $made, $profile );
	}

	/**
	 * The file drawn, without a profile.
	 *
	 * @param string      $from   The original's path.
	 * @param PrintLayout $layout Where the graphic sits.
	 * @param string      $type   `png` or `jpeg`.
	 * @throws ImagickException Where ImageMagick can't read or draw it.
	 */
	private static function drawn( string $from, PrintLayout $layout, string $type ): string {
		$art = new Imagick( $from );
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
			$sheet->setImageCompressionQuality( self::QUALITY );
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
