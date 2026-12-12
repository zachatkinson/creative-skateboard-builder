<?php
/**
 * The types of graphic the shop takes that no image editor of the site can save.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\GraphicImages;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each type the shop takes that the editors a graphic is saved with can't save: an upload of it is refused every time,
 * so Site Health and the kit's Build tab say so, and the shopper is told the shop can't take it, not to try again later
 * (Cowork's 1.9.0 review, #294, D-2731). Only the types the shop takes, after `cbuild_graphic_limits`, are asked of the
 * editors, so a shop that takes PNG alone is not warned of JPEG (#294's lane audit, 1, D-2733); where none of them is
 * saved, the editor offers no upload (D-2734).
 *
 * @since 1.10.0
 */
final readonly class UnsavedTypes {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicImages $images Whether the editors save a type.
	 * @param GraphicTerms  $terms  The types the shop takes.
	 */
	public function __construct( private GraphicImages $images, private GraphicTerms $terms ) {}

	/**
	 * The types the shop takes, in its order.
	 *
	 * @since 1.10.0
	 *
	 * @return list<GraphicType>
	 */
	public function taken(): array {
		return $this->terms->shown()->types;
	}

	/**
	 * The types the shop takes that no editor saves, in its order.
	 *
	 * @since 1.10.0
	 *
	 * @return list<GraphicType>
	 */
	public function unsaved(): array {
		return $this->of( $this->taken() );
	}

	/**
	 * Whether no editor saves any type the shop takes, so every upload would be refused.
	 *
	 * @since 1.10.0
	 */
	public function none(): bool {
		$taken = $this->taken();
		return count( $this->of( $taken ) ) === count( $taken );
	}

	/**
	 * Of these types, those no editor saves.
	 *
	 * @param list<GraphicType> $types The types.
	 * @return list<GraphicType>
	 */
	private function of( array $types ): array {
		return array_values( array_filter( $types, fn( GraphicType $type ): bool => ! $this->images->editable( $type ) ) );
	}
}
