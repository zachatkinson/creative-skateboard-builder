<?php
/**
 * What is said where no image editor of the site can save a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\TypeName;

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
	 * What the shopper is told where an upload's type is one no editor saves, while another the shop takes is saved:
	 * another type, not another deck, since every deck is the same (#294's lane audit, 6, D-2734). Where none is saved,
	 * no upload is offered (`GraphicView`'s `closed`).
	 *
	 * @since 1.10.0
	 */
	public static function refused(): string {
		return __( 'This shop can\'t save this type of image right now. Try another type of image, or contact the shop.', 'creative-skateboard-builder' );
	}

	/**
	 * What Site Health says where each type the shop takes is saved, naming them (#294's lane audit, 1, D-2733).
	 *
	 * @since 1.10.0
	 *
	 * @param list<GraphicType> $taken The types the shop takes, one at least.
	 */
	public static function saved( array $taken ): string {
		return sprintf(
			/* translators: %s: the image types the shop takes, such as JPEG and PNG. */
			__( 'This site\'s image editor saves %s images, so a shopper\'s own graphic can be taken.', 'creative-skateboard-builder' ),
			ListWords::joined( array_map( TypeName::of( ... ), $taken ) )
		);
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
			ListWords::either( array_map( TypeName::of( ... ), $unsaved ) )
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
