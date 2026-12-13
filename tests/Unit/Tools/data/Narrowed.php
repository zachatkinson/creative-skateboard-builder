<?php
/**
 * What PreviousMethodsRuleTest analyses: calls on a value narrowed to an interface.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools\data;

use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStems;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

/**
 * `GraphicFiles` and `GraphicStore` are the previous release's; `GraphicStems` is new, with `stemOf()` and `fresh()`.
 */
final class Narrowed {

	/**
	 * A value of a previous interface, known to be of a new one that has the method: the previous release's object
	 * is none of the new interface, so the call never reaches it.
	 *
	 * @param GraphicFiles $files The folder.
	 */
	public function toNew( GraphicFiles $files ): ?string {
		if ( $files instanceof GraphicStems ) {
			$files->fresh( 'a' );
		}
		return $files instanceof GraphicStems ? $files->stemOf( 'a' ) : null;
	}

	/**
	 * Narrowed to another of the previous release's interfaces, which lacks the method as much: reported for both.
	 *
	 * @param GraphicFiles $files The folder.
	 */
	public function toPrevious( GraphicFiles $files ): void {
		if ( $files instanceof GraphicStore ) {
			$files->fresh( 'a' );
		}
	}

	/**
	 * Not narrowed: the new interface's method called on the previous one.
	 *
	 * @param GraphicFiles $files The folder.
	 */
	public function plain( GraphicFiles $files ): void {
		$files->fresh( 'a' );
	}
}
