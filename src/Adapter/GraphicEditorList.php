<?php
/**
 * The image editors a shopper's graphic may be saved with, from the shop's list.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use WP_Image_Editor_GD;
use WP_Image_Editor_Imagick;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The list `GraphicEditors` answers `wp_image_editors` with, on plain values, so it is mutated apart from the filter
 * (COH-4, D-2291; D-2141).
 *
 * @since 1.9.0
 */
final class GraphicEditorList {

	/**
	 * The shop's editors, WordPress's Imagick swapped for the plugin's, and only WordPress's two kept.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $editors The editors' class names, in the shop's order.
	 * @return list<string>
	 */
	public static function kept( mixed $editors ): array {
		$kept = array();
		foreach ( Cast::strings( $editors ) as $editor ) {
			if ( WP_Image_Editor_Imagick::class === $editor ) {
				$kept[] = GraphicImagickEditor::class;
			} elseif ( WP_Image_Editor_GD::class === $editor ) {
				$kept[] = $editor;
			}
		}
		return $kept;
	}
}
