<?php
/**
 * The image editor WordPress would save a graphic with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor `_wp_image_editor_choose()` (wp-includes/media.php:4417 in WordPress 7.1.5) takes for a type, under the
 * graphics' list (`GraphicEditors`), asked here alone (A4's audit, Routes F8, D-2698): by `WpGdRoom` for the upload's
 * room and by `WpPrintImages` for the print file's library.
 *
 * @since 1.10.0
 */
final class ChosenEditor {

	/**
	 * The editor's class, or false where none takes the type.
	 *
	 * @since 1.10.0
	 *
	 * @param string $mime The type, as `image/png`.
	 */
	public static function of( string $mime ): string|false {
		return GraphicEditors::under( static fn(): string|false => _wp_image_editor_choose( array( 'mime_type' => $mime ) ) );
	}
}
