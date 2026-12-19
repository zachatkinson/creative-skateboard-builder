<?php
/**
 * A composed picture drawn with GD or Imagick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Composition;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Placement;
use Imagick;
use ImagickException;
use ImagickPixel;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws a composition on a white ground, each layer resampled into its rectangle with its transparency kept, and
 * writes it as a JPEG or a WebP at quality 82 (D-196). WordPress's image editors resize and convert, but cannot stack
 * one image on another, so the libraries are called here. GD is tried first, as WordPress's default editor for the
 * types the plugin writes; Imagick where GD cannot read a layer's type or write the picture's (C-107, D-1132).
 *
 * @since 1.7.0
 */
final class PictureRaster {

	/**
	 * The libraries, in the order tried.
	 *
	 * @since 1.7.0
	 */
	public const array LIBRARIES = array( 'gd', 'imagick' );

	/**
	 * The quality of the JPEGs and WebPs written.
	 *
	 * @since 1.7.0
	 */
	public const int QUALITY = WpLayerRenditions::QUALITY;

	/**
	 * How many cells a blurred layer is averaged down to across its shorter side (D-309).
	 */
	private const int CELLS = 6;

	/**
	 * The layer types a library must read to be counted able to compose at all, for Site Health: PNG and WebP. A
	 * composition with an AVIF layer is drawn by a library that reads AVIF too (D-210).
	 */
	private const array LAYERS = array( 'image/png', 'image/webp' );

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param list<string> $libraries The libraries to try, from LIBRARIES; tests name one, or none.
	 */
	public function __construct( private array $libraries = self::LIBRARIES ) {}

	/**
	 * The library a picture of this type is drawn with: the first that reads every layer type given, PNG and WebP
	 * when none is, and writes the picture's.
	 *
	 * @since 1.7.0 From 0.7.0 to 1.6.0, `WpPictureFiles::library()`.
	 *
	 * @param string $type      The picture's MIME type.
	 * @param string ...$layers The layers' types.
	 */
	public function library( string $type, string ...$layers ): ?string {
		$layers = array() === $layers ? self::LAYERS : $layers;
		foreach ( $this->libraries as $library ) {
			if ( 'gd' === $library && self::gdCan( $type, $layers ) ) {
				return 'gd';
			}
			if ( 'imagick' === $library && self::imagickCan( $type, $layers ) ) {
				return 'imagick';
			}
		}
		return null;
	}

	/**
	 * Draw the composition to a file with the library given, from each placement's layer file.
	 *
	 * @since 1.7.0
	 *
	 * @param Composition                            $composition The drawing.
	 * @param list<array{Placement, string, string}> $files       Each placement with its layer's file and type.
	 * @param string                                 $path        Where to write.
	 * @param string                                 $library     The library, as `library()` chose it.
	 */
	public function draw( Composition $composition, array $files, string $path, string $library ): bool {
		return 'gd' === $library ? self::gd( $composition, $files, $path ) : self::imagick( $composition, $files, $path );
	}

	/**
	 * Whether GD reads these layer types and writes this one.
	 *
	 * @param string        $type   The picture's MIME type.
	 * @param array<string> $layers The layers' types.
	 */
	private static function gdCan( string $type, array $layers ): bool {
		if ( ! function_exists( 'imagecreatetruecolor' ) || array() !== array_filter( $layers, static fn( string $layer ): bool => ! WpLayerFile::gdReads( $layer ) ) ) {
			return false;
		}
		return 'image/jpeg' === $type ? function_exists( 'imagejpeg' ) : function_exists( 'imagewebp' );
	}

	/**
	 * Whether Imagick reads these layer types and writes this one.
	 *
	 * @param string        $type   The picture's MIME type.
	 * @param array<string> $layers The layers' types.
	 */
	private static function imagickCan( string $type, array $layers ): bool {
		if ( ! class_exists( Imagick::class ) || array() !== array_filter( $layers, static fn( string $layer ): bool => ! WpLayerFile::imagickReads( $layer ) ) ) {
			return false;
		}
		return array() !== Imagick::queryFormats( 'image/jpeg' === $type ? 'JPEG' : 'WEBP' );
	}

	/**
	 * Draw with GD.
	 *
	 * @param Composition                            $composition The drawing.
	 * @param list<array{Placement, string, string}> $files       Each placement with its layer's file and type.
	 * @param string                                 $path        Where to write.
	 */
	private static function gd( Composition $composition, array $files, string $path ): bool {
		// A canvas has a pixel at least (Canvas): max() says so to static analysis. A new true-colour image blends what is
		// drawn on it.
		$canvas = imagecreatetruecolor( max( 1, $composition->canvas->width ), max( 1, $composition->canvas->height ) );
		imagefill( $canvas, 0, 0, (int) imagecolorallocate( $canvas, 255, 255, 255 ) );
		foreach ( $files as [ $placement, $file, $type ] ) {
			$layer = WpLayerFile::gd( $file, $type );
			if ( null === $layer ) {
				return false;
			}
			if ( $placement->blurred ) {
				$layer = self::gdBlurred( $layer, $placement->width, $placement->height, imagescale( ... ) );
				if ( null === $layer ) {
					return false;
				}
				imagecopy( $canvas, $layer, $placement->x, $placement->y, 0, 0, $placement->width, $placement->height );
				continue;
			}
			imagecopyresampled( $canvas, $layer, $placement->x, $placement->y, 0, 0, $placement->width, $placement->height, imagesx( $layer ), imagesy( $layer ) );
		}
		return 'image/jpeg' === $composition->canvas->type ? imagejpeg( $canvas, $path, self::QUALITY ) : imagewebp( $canvas, $path, self::QUALITY );
	}

	/**
	 * A layer blurred at its drawn size, so its artwork can't be made out and its shape stays: averaged down to CELLS
	 * across its shorter side, which is about the 22 px Mature Content blurs a part with on the page, then scaled back
	 * up by the smoothest of smoothing()'s that GD here gives, its transparency with it (D-309, #265). Null where GD cannot make
	 * the image.
	 *
	 * @param \GdImage                                            $layer  The layer image.
	 * @param int                                                 $width  Its drawn width.
	 * @param int                                                 $height Its drawn height.
	 * @param \Closure(\GdImage, int, int, int): (\GdImage|false) $scale  How the cells are scaled up: GD's imagescale().
	 */
	private static function gdBlurred( \GdImage $layer, int $width, int $height, \Closure $scale ): ?\GdImage {
		[ $across, $down ] = self::cells( $width, $height );
		$small             = imagecreatetruecolor( $across, $down );
		imagealphablending( $small, false );
		imagecopyresampled( $small, $layer, 0, 0, 0, 0, $across, $down, imagesx( $layer ), imagesy( $layer ) );
		foreach ( self::smoothing( (bool) GD_BUNDLED ) as $mode ) {
			$blurred = $scale( $small, max( 1, $width ), max( 1, $height ), $mode );
			if ( false !== $blurred ) {
				return self::softened( $blurred );
			}
		}
		return null;
	}

	/**
	 * How GD scales a blurred layer's cells back up, smoothest first. PHP's bundled GD: bicubic, then Catmull-Rom. A
	 * system libgd: Catmull-Rom alone, since libgd 2.3.3's bicubic reads past its buffers, refusing on ARM (#265) and
	 * crashing PHP on x64 with Xdebug loaded (D-2176).
	 *
	 * @param bool $bundled Whether GD is PHP's bundled one (GD_BUNDLED).
	 * @return non-empty-list<int>
	 */
	private static function smoothing( bool $bundled ): array {
		return $bundled ? array( IMG_BICUBIC, IMG_CATMULLROM ) : array( IMG_CATMULLROM );
	}

	/**
	 * A layer's cells scaled up, blurred four times more, its transparency kept (D-309).
	 *
	 * @param \GdImage $blurred The cells scaled up.
	 */
	private static function softened( \GdImage $blurred ): \GdImage {
		imagealphablending( $blurred, false );
		for ( $pass = 0; $pass < 4; $pass++ ) {
			imagefilter( $blurred, IMG_FILTER_GAUSSIAN_BLUR );
		}
		return $blurred;
	}

	/**
	 * How many cells a blurred layer is averaged down to: CELLS across its shorter side, as many along the other as keep
	 * its shape.
	 *
	 * @param int $width  The drawn width.
	 * @param int $height The drawn height.
	 * @return array{int<1, max>, int<1, max>}
	 */
	private static function cells( int $width, int $height ): array {
		$shorter = max( 1, min( $width, $height ) );
		$across  = (int) round( max( 1, $width ) * self::CELLS / $shorter );
		$down    = (int) round( max( 1, $height ) * self::CELLS / $shorter );
		// Each is CELLS at least, as neither side is shorter than the shorter one; max() says so to static analysis.
		return array( max( 1, $across ), max( 1, $down ) );
	}

	/**
	 * Draw with Imagick.
	 *
	 * @param Composition                            $composition The drawing.
	 * @param list<array{Placement, string, string}> $files       Each placement with its layer's file and type.
	 * @param string                                 $path        Where to write.
	 */
	private static function imagick( Composition $composition, array $files, string $path ): bool {
		try {
			$canvas = new Imagick();
			$canvas->newImage( $composition->canvas->width, $composition->canvas->height, new ImagickPixel( 'white' ) );
			foreach ( $files as [ $placement, $file, $type ] ) {
				// The type's own coder, never one Imagick would guess from the file (Cowork's M7 review, M7).
				$layer = WpLayerFile::imagick( $file, $type );
				if ( null === $layer ) {
					return false;
				}
				if ( $placement->blurred ) {
					// As GD's: down to a few cells across its shorter side, averaged, then back up smoothly (D-309).
					[ $across, $down ] = self::cells( $placement->width, $placement->height );
					$layer->resizeImage( $across, $down, Imagick::FILTER_BOX, 1 );
					$layer->resizeImage( $placement->width, $placement->height, Imagick::FILTER_GAUSSIAN, 1 );
					$layer->blurImage( 0, max( 1, min( $placement->width, $placement->height ) / ( 2 * self::CELLS ) ) );
				} else {
					$layer->resizeImage( $placement->width, $placement->height, Imagick::FILTER_LANCZOS, 1 );
				}
				$canvas->compositeImage( $layer, Imagick::COMPOSITE_OVER, $placement->x, $placement->y );
			}
			$canvas->setImageFormat( 'image/jpeg' === $composition->canvas->type ? 'jpeg' : 'webp' );
			$canvas->setImageCompressionQuality( self::QUALITY );
			return $canvas->writeImage( $path );
		} catch ( ImagickException ) {
			return false;
		}
	}
}
