<?php
/**
 * What an image editor's save returned, read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The check `EditorSave` makes of a save, on plain values, so it is mutated apart from the WordPress calls around it
 * (COH-B5-7, D-2299; D-2141).
 *
 * @since 1.9.0
 */
final class SavedImage {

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
