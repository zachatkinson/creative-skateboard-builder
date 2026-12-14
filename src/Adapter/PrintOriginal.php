<?php
/**
 * The coder a print file's original is read with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\TypeName;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A shopper's graphic is kept as the plugin's own re-encode, a PNG or a JPEG, so its print file is drawn from a file
 * of one of those two and no other: the type is read from the file's first bytes (`wp_get_image_mime()`), and each
 * library reads it with that type's coder, never one it chooses by the content, as `WpLayerFile` and `PhotoGrid` read
 * theirs (D-1761; the release audit's ALL-E7, D-3023).
 *
 * @since 1.10.0
 */
final class PrintOriginal {

	/**
	 * The file's type by its first bytes, or null where there is no file or it is neither a PNG nor a JPEG.
	 *
	 * @since 1.10.0
	 *
	 * @param string $from The original's path.
	 */
	public static function type( string $from ): ?GraphicType {
		$type = is_file( $from ) ? wp_get_image_mime( $from ) : false;
		return is_string( $type ) ? GraphicType::tryFrom( $type ) : null;
	}

	/**
	 * `PNG` or `JPEG`, the coder ImageMagick reads the file with, written before its path; null where `type()` is.
	 *
	 * @since 1.10.0
	 *
	 * @param string $from The original's path.
	 */
	public static function coder( string $from ): ?string {
		$type = self::type( $from );
		return null === $type ? null : TypeName::of( $type );
	}
}
