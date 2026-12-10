<?php
/**
 * A graphic's type, named by its format.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The format's own name, the same in every language, as a sentence names a type: the one place a type is named
 * (#294's lane audit, 2, D-2733). A class of its own, as `GraphicType`, a 1.9.0 enum, gains no method a later
 * release's code calls (D-1351, D-1352).
 *
 * @since 1.10.0
 */
final class TypeName {

	/**
	 * The type's format name.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicType $type The type.
	 */
	public static function of( GraphicType $type ): string {
		// Two types, so one test: a match on the enum leaves a branch, its unhandled case, no test reaches (D-2747).
		return GraphicType::Png === $type ? 'PNG' : 'JPEG';
	}
}
