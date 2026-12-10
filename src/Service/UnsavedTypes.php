<?php
/**
 * The types of graphic no image editor of the site can save.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicImages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each type a shopper may upload that the editors a graphic is saved with can't save: an upload of it is refused every
 * time, so Site Health and the kit's Build tab say so, and the shopper is told the shop can't take it, not to try
 * again later (Cowork's 1.9.0 review, #294, D-2731).
 *
 * @since 1.10.0
 */
final class UnsavedTypes {

	/**
	 * The types, in the order `GraphicType` lists them.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicImages $images Whether the editors save a type.
	 * @return list<GraphicType>
	 */
	public static function of( GraphicImages $images ): array {
		return array_values( array_filter( GraphicType::cases(), static fn( GraphicType $type ): bool => ! $images->editable( $type ) ) );
	}
}
