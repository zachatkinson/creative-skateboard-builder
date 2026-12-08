<?php
/**
 * A kit's layout settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * How a kit's builder is laid out, from 1.0.0 (spec: Settings, D-255): the side the stage takes on a desktop, how much
 * of the width the board takes there, which search the steps use, and from 1.1.0 how the board moves and whether the
 * kit's ready builds are shown. From the `_cbuild_layout` document (`schema/kit-layout.json`); a kit with none has the
 * defaults. There is one layout and no mode switch.
 *
 * @since 1.0.0
 */
final readonly class KitLayout {

	/**
	 * Constructor.
	 *
	 * @param string $stageSide   A `StageSide` case's value.
	 * @param string $boardSize   A `BoardSize` case's value.
	 * @param string $search      A `ShelfSearch` case's value.
	 * @param string $motion      A `Motion` case's value (1.1.0).
	 * @param bool   $showPresets Whether a shopper is shown the kit's ready builds (1.1.0, #104). The ready builds are
	 *                            kept either way.
	 */
	private function __construct( public string $stageSide, public string $boardSize, public string $search, public string $motion, public bool $showPresets ) {}

	/**
	 * From the decoded document, or the defaults where there is none.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $document The decoded `_cbuild_layout` document, or null.
	 *
	 * @throws InvalidDocument When it breaks the document's shape.
	 */
	public static function fromDocument( mixed $document ): self {
		if ( null === $document ) {
			return new self( StageSide::Left->value, BoardSize::Large->value, ShelfSearch::CreativeSearch->value, Motion::Playful->value, true );
		}
		$root = Fields::document( $document );
		// A layout saved before 1.1.0 has no show_presets, and shows its ready builds as it did.
		$shows = ! $root->has( LayoutKeys::SHOW_PRESETS ) || $root->flag( LayoutKeys::SHOW_PRESETS );
		return new self( $root->choice( LayoutKeys::STAGE_SIDE, StageSide::values() ), $root->choice( LayoutKeys::BOARD_SIZE, BoardSize::values() ), $root->choice( LayoutKeys::SEARCH, ShelfSearch::values() ), $root->choice( LayoutKeys::MOTION, Motion::values() ), $shows );
	}
}
