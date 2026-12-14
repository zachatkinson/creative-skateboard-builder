<?php
/**
 * A shopper's graphic refused as no image editor of the site can save its type.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use RuntimeException;

/**
 * Its message is its code, for the edge to put into words: the shop can't take the graphic, and trying again won't
 * change that (Cowork's 1.9.0 review, #294, D-2731). A class of its own, not a case of `UploadRefusal`, as a 1.9.0
 * enum gains no case another class reaches (D-1351, D-2547).
 *
 * @since 1.10.0
 */
final class EditorRefused extends RuntimeException {

	/**
	 * The code.
	 *
	 * @since 1.10.0
	 */
	public const string CODE = 'cbuild_graphic_no_editor';

	/**
	 * The refusal.
	 *
	 * @since 1.10.0
	 */
	public static function now(): self {
		return new self( self::CODE );
	}
}
