<?php
/**
 * The quality a shopper's JPEG was sent at, read by ImageMagick.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SaveQuality;
use Exception;
use Imagick;
use WP_Image_Editor;
use WP_Image_Editor_Imagick;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The quality `WpGraphicImages` saves a graphic at (D-3081). A JPEG saved by an Imagick editor is saved at its own,
 * through `SaveQuality`: the file is pinged, its header and tables read and no pixel decoded, and
 * `Imagick::getImageCompressionQuality()` answers ImageMagick's estimate from the quantization tables (coders/jpeg.c,
 * `JPEGSetImageQuality()`), 0 where it read none. It is read from the file sent, not from the editor's image: WordPress's
 * Imagick editor sets its default quality on the image when it loads it (`load()` ends in `set_quality()`,
 * wp-includes/class-wp-image-editor-imagick.php:386 in WordPress 7.1.5, and sets a JPEG's at :410), so the image would
 * answer that, not the file's.
 * GD reads no quality, so under GD, and for a PNG, the quality is `SaveQuality::MOST`, 92, as before.
 *
 * @since 1.10.0
 */
final class SourceQuality {

	/**
	 * The quality to save the graphic at.
	 *
	 * @since 1.10.0
	 *
	 * @param string          $path   The file sent.
	 * @param GraphicType     $type   Its type, read from its content.
	 * @param WP_Image_Editor $editor The editor that saves it.
	 */
	public static function of( string $path, GraphicType $type, WP_Image_Editor $editor ): int {
		if ( GraphicType::Jpeg !== $type || ! $editor instanceof WP_Image_Editor_Imagick ) {
			return SaveQuality::MOST;
		}
		try {
			$probe = new Imagick();
			// Read as a JPEG alone, the type its content was checked to be.
			$probe->pingImage( 'jpeg:' . $path );
			$estimate = $probe->getImageCompressionQuality();
			$probe->clear();
		} catch ( Exception ) {
			return SaveQuality::MOST;
		}
		return SaveQuality::from( $estimate );
	}
}
