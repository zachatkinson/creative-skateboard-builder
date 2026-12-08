<?php
/**
 * The image editors a shopper's graphic is saved with.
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
 * One list for the save and for the memory's room (COH-4, PERF-2, D-2291): the shop's own `wp_image_editors`, with
 * WordPress's Imagick editor swapped for `GraphicImagickEditor`, which strips the profiles WordPress keeps, and any
 * editor neither of WordPress's left out, since nothing says it drops what it is given (D-2100). The save and
 * `WpGdRoom` both choose under it, so the editor the room is worked out for is the one that saves.
 *
 * @since 1.9.0
 */
final class GraphicEditors {

	/**
	 * Run some work with `wp_image_editors` answering the graphics' list, last, and taken off again after.
	 *
	 * @since 1.9.0
	 *
	 * @template T
	 * @param callable(): T $work The work.
	 * @return T
	 */
	public static function under( callable $work ): mixed {
		$editors = static fn( mixed $editors ): array => self::kept( $editors );
		add_filter( 'wp_image_editors', $editors, PHP_INT_MAX );
		try {
			return $work();
		} finally {
			remove_filter( 'wp_image_editors', $editors, PHP_INT_MAX );
		}
	}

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
