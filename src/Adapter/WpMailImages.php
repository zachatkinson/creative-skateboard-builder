<?php
/**
 * An email's copy of a shopper's graphic, through WordPress's image editor.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\MailImages;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;
use WP_Image_Editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The display copy opened in `wp_get_image_editor()` (wp-includes/media.php), made no more than `MailImages::SIDE` on
 * its longest side, and saved through `EditorSave` as the type asked to a file of its own in the site's temporary
 * folder (`get_temp_dir()`), read, and deleted: the mail holds the bytes, and no copy of the shopper's art is left
 * (#336, D-3273). A JPEG at the display copy's quality.
 *
 * @since 1.11.0
 */
final class WpMailImages implements MailImages {

	/**
	 * A JPEG's quality, the display copy's (D-2297).
	 */
	private const int QUALITY = 80;

	/**
	 * Each copy made in this request, by its type and path, or null where none could be: an order's emails, the
	 * shopper's and the shop's, each carry the graphic, and it is opened and encoded once (the 1.11.0 release audit's
	 * P-4, D-3555).
	 *
	 * @var array<string, string|null>
	 */
	private array $made = array();

	/**
	 * The image at a path, no more than `SIDE` on its longest side, saved as a type: its bytes, or null where the image
	 * editor could not. Nothing is left on the disk.
	 *
	 * @since 1.11.0
	 *
	 * @param string      $path The image, a file the graphics' folder found.
	 * @param GraphicType $type The type to save it as.
	 */
	public function copy( string $path, GraphicType $type ): ?string {
		$key = $type->value . ' ' . $path;
		if ( ! array_key_exists( $key, $this->made ) ) {
			$this->made[ $key ] = $this->made( $path, $type );
		}
		return $this->made[ $key ];
	}

	/**
	 * The copy made.
	 *
	 * @param string      $path The image.
	 * @param GraphicType $type The type to save it as.
	 */
	private function made( string $path, GraphicType $type ): ?string {
		$editor = wp_get_image_editor( $path );
		if ( ! $editor instanceof WP_Image_Editor || ! $editor::supports_mime_type( $type->value ) ) {
			return null;
		}
		$size = $editor->get_size();
		$long = max( Cast::int( $size['width'] ?? null ), Cast::int( $size['height'] ?? null ) );
		if ( $long > self::SIDE && true !== $editor->resize( self::SIDE, self::SIDE, false ) ) {
			return null;
		}
		$temp = get_temp_dir() . 'cbuild-mail-' . wp_generate_password( 20, false ) . '.' . $type->extension();
		try {
			if ( null !== EditorSave::to( $editor, $temp, $type->value, self::QUALITY, static fn(): bool => false ) ) {
				return null;
			}
			$bytes = LocalDisk::open()->get_contents( $temp );
			return is_string( $bytes ) && '' !== $bytes ? $bytes : null;
		} finally {
			wp_delete_file( $temp );
		}
	}
}
