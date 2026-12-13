<?php
/**
 * A graphic's print file, drawn with ImageMagick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;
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
 * give way to the sRGB profile, embedded as GD's file has it (`EmbeddedProfile`, D-2503), in the file as it lies on
 * the disk (`ProfiledFile`, D-3051).
 *
 * @since 1.10.0
 */
final class ImagickPrintSheet {

	/**
	 * The level a PNG is deflated at, zlib's fastest, with ImageMagick's own choice of filter. A photo is most of what
	 * a shopper sends, and deflate at ImageMagick's own level, 7, shrinks one little and slowly: a 600 DPI photo's
	 * file took 66 s to write, past any request's 30 s, where at this level it takes 11 s and is a fifth larger,
	 * 126 MB for 106 MB (D-3053).
	 */
	private const string DEFLATE = '1';

	/**
	 * What a file being written is named after until it is whole: the line's file's name with this after it, so a
	 * file half written is never the one staff download, and one a stopped job left goes with its graphic, whose
	 * token its name starts with.
	 */
	private const string PART = '.part';

	/**
	 * Draw the file and write it at a path with the profile embedded. Whether it was made: not where ImageMagick
	 * can't read the original, draw the file or write it. ImageMagick writes it to the disk itself and the profile
	 * goes into it there (`ProfiledFile`), so PHP never holds the file: held as a string it was in PHP's memory three
	 * times over, and a 600 DPI photo's 99 MB ended a 256 MB shop's job (the release audit's PERF-1, D-3051). It is
	 * written under another name and moved into place once whole.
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
		$part = $to . self::PART;
		$disk = LocalDisk::open();
		try {
			$made = self::drawn( $from, $layout, $type, $part ) && ProfiledFile::embed( $part, $type, $profile );
		} catch ( ImagickException ) {
			$made = false;
		}
		if ( $made && $disk->move( $part, $to, true ) ) {
			$disk->chmod( $to, 0644 );
			return true;
		}
		$disk->delete( $part );
		return false;
	}

	/**
	 * The file drawn and written, without a profile. Whether it was: not where the original is no PNG or JPEG.
	 *
	 * @param string      $from   The original's path.
	 * @param PrintLayout $layout Where the graphic sits.
	 * @param string      $type   `png` or `jpeg`.
	 * @param string      $to     Where to write it.
	 * @throws ImagickException Where ImageMagick can't read, draw or write it.
	 */
	private static function drawn( string $from, PrintLayout $layout, string $type, string $to ): bool {
		// By the coder of its own type, never one ImageMagick chooses by the content (ALL-E7, D-3023).
		$coder = PrintOriginal::coder( $from );
		if ( null === $coder ) {
			return false;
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
		// chunks GD doesn't write are left out, and the colour ones, which the profile's chunk stands for
		// (`EmbeddedProfile`): `ProfiledFile` adds that one to the file and takes none out.
		$sheet->setOption( 'png:exclude-chunk', 'bKGD,date,tIME,tEXt,zTXt,iTXt,iCCP,sRGB,gAMA,cHRM' );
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
			$sheet->setOption( 'png:compression-level', self::DEFLATE );
		}
		// The type named before the path, so ImageMagick reads nothing of the path as one.
		$sheet->writeImage( $type . ':' . $to );
		$sheet->clear();
		return true;
	}
}
