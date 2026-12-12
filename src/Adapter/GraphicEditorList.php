<?php
/**
 * The image editors a shopper's graphic may be saved with, from the shop's list.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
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
	 * The shop's editors, each one of WordPress's two or a subclass of it: WordPress's Imagick, or an editor that extends
	 * it, swapped for the plugin's, and WordPress's GD, or an editor that extends it, kept as WordPress's GD, so a graphic
	 * is saved with code whose handling of metadata is known (D-2100). An image plugin's editor that takes the place of
	 * one of them, as Interim Fixes for WP Core's `IFWC_GD_Editor` does, no longer leaves no editor that saves (#294,
	 * D-2730). Any other editor is left out, and each is kept once, in the shop's order.
	 *
	 * @since 1.9.0
	 * @since 1.10.0 A subclass of either stands for it; `$parents` added.
	 *
	 * @param mixed                                 $editors The editors' class names, in the shop's order.
	 * @param (Closure(string): array<string>)|null $parents An editor's parent classes; null reads the classes PHP knows.
	 * @return list<string>
	 */
	public static function kept( mixed $editors, ?Closure $parents = null ): array {
		$parents ??= self::parents( ... );
		$kept      = array();
		foreach ( Cast::strings( $editors ) as $editor ) {
			$line = array( $editor, ...$parents( $editor ) );
			if ( in_array( WP_Image_Editor_Imagick::class, $line, true ) ) {
				$kept[] = GraphicImagickEditor::class;
			} elseif ( in_array( WP_Image_Editor_GD::class, $line, true ) ) {
				$kept[] = WP_Image_Editor_GD::class;
			}
		}
		return array_values( array_unique( $kept ) );
	}

	/**
	 * An editor's parent classes, as PHP knows them: none for a name that is no class. WordPress loads its two editors
	 * before it asks for the list (wp-includes/media.php:4419 and :4420 in WordPress 7.1.5, the filter at :4430), and
	 * calls each name's `test()` itself (:4449), which loads a plugin's class the same way.
	 *
	 * PHP keys each by its own name, and `kept()` reads the values alone.
	 *
	 * @param string $editor The editor's class name.
	 * @return array<string>
	 */
	private static function parents( string $editor ): array {
		$parents = class_exists( $editor ) ? class_parents( $editor ) : false;
		return false === $parents ? array() : $parents;
	}
}
