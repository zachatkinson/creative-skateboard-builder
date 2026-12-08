<?php
/**
 * Saving an image through WordPress's image editor, as asked or not at all.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use Throwable;
use WP_Image_Editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one save the layer images' renditions and a shopper's graphic and its display copy go through (COH-B5-7,
 * D-2299): at the quality asked, with any `image_editor_output_format` mapping of the type asked set aside, so a shop
 * that maps one type to another still gets the type asked (D-209); a save that throws is a save not made; and a save
 * that wrote another file, or another type, is a failure, and the other file it wrote is deleted unless the caller
 * says it is one of its own, so nothing is left where no record reaches it.
 *
 * @since 1.9.0
 */
final class EditorSave {

	/**
	 * Save the editor's image to a file, as a type: null where it wrote that file in that type, else the step that
	 * failed (`quality`, `save`, `type`) and the error a throw gave, if one did.
	 *
	 * @since 1.9.0
	 *
	 * @param WP_Image_Editor        $editor  The editor, its image loaded.
	 * @param string                 $path    Where it goes.
	 * @param string                 $mime    The type it is saved as.
	 * @param int                    $quality Its quality.
	 * @param callable(string): bool $ours    Whether another file the editor wrote is one the caller keeps.
	 * @return array{0: string, 1: string}|null
	 */
	public static function to( WP_Image_Editor $editor, string $path, string $mime, int $quality, callable $ours ): ?array {
		$aside = static function ( mixed $formats ) use ( $mime ): mixed {
			if ( is_array( $formats ) ) {
				unset( $formats[ $mime ] );
			}
			return $formats;
		};
		$fixed = static fn(): int => $quality;
		add_filter( 'wp_editor_set_quality', $fixed, PHP_INT_MAX );
		add_filter( 'image_editor_output_format', $aside, PHP_INT_MAX );
		// The step a throw came from, for the log (the auditor's 1.0.0 minor 6).
		$step = 'quality';
		try {
			$editor->set_quality( $quality );
			$step  = 'save';
			$saved = $editor->save( $path, $mime );
		} catch ( Throwable $failure ) {
			return array( $step, $failure->getMessage() );
		} finally {
			remove_filter( 'image_editor_output_format', $aside, PHP_INT_MAX );
			remove_filter( 'wp_editor_set_quality', $fixed, PHP_INT_MAX );
		}
		$failed = self::checked( is_wp_error( $saved ) ? false : $saved, $path, $mime );
		if ( null === $failed ) {
			return null;
		}
		if ( '' !== $failed[1] && ! $ours( $failed[1] ) ) {
			wp_delete_file( $failed[1] );
		}
		return array( $failed[0], is_wp_error( $saved ) ? Cast::str( $saved->get_error_code() ) : '' );
	}

	/**
	 * What an image editor's save did: null where it wrote the file asked for in the type asked for, else the step
	 * that failed and the other file it wrote, if it wrote one.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed  $saved What the save returned.
	 * @param string $path  The file asked for.
	 * @param string $mime  The type asked for.
	 * @return array{0: 'save'|'type', 1: string}|null
	 */
	public static function checked( mixed $saved, string $path, string $mime ): ?array {
		if ( ! is_array( $saved ) ) {
			return array( 'save', '' );
		}
		$written = Cast::str( $saved['path'] ?? null );
		if ( $written === $path && Cast::str( $saved['mime-type'] ?? null ) === $mime ) {
			return null;
		}
		return array( 'type', $written === $path ? '' : $written );
	}
}
