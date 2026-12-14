<?php
/**
 * WordPress's Imagick editor, for shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\SrgbFile;
use Exception;
use Imagick;
use WP_Image_Editor_Imagick;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress's Imagick editor, which keeps an image's EXIF, IPTC and XMP profiles when it saves at full size (its
 * `strip_meta()` runs only on a resize, and keeps those three: wp-includes/class-wp-image-editor-imagick.php:604 and
 * :1267 in WordPress 7.1.5). A shopper's graphic keeps none of them: `forget()` turns the image to sRGB and strips every
 * profile and comment before it is saved (D-2100): through its own ICC profile where it has one, a Display P3 or Adobe
 * RGB photo's colours kept as they look (D-2237), and a CMYK image without one by ImageMagick's own sums. Offered in place of WordPress's own only while a graphic is
 * saved (`WpGraphicImages`); WordPress loads its parent class before it asks the editors (wp-includes/media.php:4417).
 *
 * @since 1.9.0
 */
final class GraphicImagickEditor extends WP_Image_Editor_Imagick {

	/**
	 * Turn the image to sRGB and drop everything but its pixels. Whether it could. An image with an ICC profile is
	 * converted from it to the shipped sRGB profile (`SrgbFile`) before the profile goes, since stripping it alone would read a wide
	 * gamut's numbers as sRGB's and dull them (spec review S4, D-2237).
	 *
	 * @since 1.9.0
	 * @since 1.10.0 Given the profile, `$srgb` (D-2735).
	 *
	 * @param SrgbFile $srgb The sRGB profile; the shipped one unless given, as 1.9.0's caller gives none.
	 */
	public function forget( SrgbFile $srgb = new SrgbFile() ): bool {
		$image = $this->image;
		if ( ! $image instanceof Imagick ) {
			return false;
		}
		try {
			if ( array() !== $image->getImageProfiles( 'icc', false ) ) {
				// Without the shipped profile the colours cannot be turned, so the graphic is not saved (logged, D-2224).
				$bytes = $srgb->bytes();
				if ( null === $bytes ) {
					return false;
				}
				$image->profileImage( 'icc', $bytes );
			} elseif ( Imagick::COLORSPACE_CMYK === $image->getImageColorspace() ) {
				$image->transformImageColorspace( Imagick::COLORSPACE_SRGB );
			}
			return $image->stripImage();
		} catch ( Exception ) {
			return false;
		}
	}
}
