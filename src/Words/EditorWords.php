<?php
/**
 * What is said where no image editor of the site can save a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shopper's words, Site Health's and the kit's Build tab's, where the editors a graphic is saved with can't save a
 * type (Cowork's 1.9.0 review, #294, D-2731). A class of its own, as `GraphicWords`, a 1.9.0 class, gains no static
 * method (D-1351).
 *
 * @since 1.10.0
 */
final class EditorWords {

	/**
	 * What the shopper is told: the shop can't take it, with nothing to try again.
	 *
	 * @since 1.10.0
	 */
	public static function refused(): string {
		return __( 'This shop can\'t save uploaded images, so it can\'t take your own graphic. Choose another deck, or contact the shop.', 'creative-skateboard-builder' );
	}

	/**
	 * What Site Health and the Build tab say of the types no editor saves.
	 *
	 * @since 1.10.0
	 *
	 * @param list<GraphicType> $unsaved The types, one at least.
	 */
	public static function says( array $unsaved ): string {
		return sprintf(
			/* translators: %s: the image types no editor saves, such as JPEG or PNG. */
			__( 'No image editor on this site can save a %s image, so a shopper who uploads one as their own graphic is refused every time.', 'creative-skateboard-builder' ),
			ListWords::either( array_map( static fn( GraphicType $type ): string => GraphicType::Jpeg === $type ? 'JPEG' : 'PNG', $unsaved ) )
		);
	}

	/**
	 * What the shop can do about it.
	 *
	 * @since 1.10.0
	 */
	public static function action(): string {
		return __( 'Ask your host to turn on PHP\'s Imagick or GD extension. An image plugin\'s own editor is used only where it extends WordPress\'s Imagick or GD editor.', 'creative-skateboard-builder' );
	}
}
