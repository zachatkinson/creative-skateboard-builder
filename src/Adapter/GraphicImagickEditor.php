<?php
/**
 * WordPress's Imagick editor, for shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Exception;
use Imagick;
use WP_Image_Editor_Imagick;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress's Imagick editor, which keeps an image's EXIF, IPTC and XMP profiles when it saves at full size (its
 * `strip_meta()` runs only on a resize, and keeps those three: wp-includes/class-wp-image-editor-imagick.php:604 and
 * :1267 in WordPress 7.1.5). A shopper's graphic keeps none of them: `forget()` turns a CMYK image to sRGB and strips
 * every profile and comment before it is saved (D-2100). Offered in place of WordPress's own only while a graphic is
 * saved (`WpGraphicImages`); WordPress loads its parent class before it asks the editors (wp-includes/media.php:4417).
 *
 * @since 1.9.0
 */
final class GraphicImagickEditor extends WP_Image_Editor_Imagick {

	/**
	 * Turn the image to sRGB and drop everything but its pixels. Whether it could.
	 *
	 * @since 1.9.0
	 */
	public function forget(): bool {
		$image = $this->image;
		if ( ! $image instanceof Imagick ) {
			return false;
		}
		try {
			if ( Imagick::COLORSPACE_CMYK === $image->getImageColorspace() ) {
				$image->transformImageColorspace( Imagick::COLORSPACE_SRGB );
			}
			return $image->stripImage();
		} catch ( Exception ) {
			return false;
		}
	}
}
