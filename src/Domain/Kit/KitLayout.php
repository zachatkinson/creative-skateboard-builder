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
	 * The stage's sides on a desktop, the default first.
	 *
	 * @api 1.6.0's classes read it (members.json); this release reads `StageSide` (S1-12, D-1632).
	 */
	public const array SIDES = array( StageSide::Left->value, StageSide::Right->value );

	/**
	 * The board's sizes on a desktop, the default first: large takes 60 % of the width, balanced 50 %.
	 *
	 * @api 1.6.0's classes read it (members.json); this release reads `BoardSize` (S1-12, D-1632).
	 */
	public const array SIZES = array( BoardSize::Large->value, BoardSize::Balanced->value );

	/**
	 * The searches, the default first: Creative Search where it is active and the builder's own otherwise, or the
	 * builder's own always.
	 *
	 * @api 1.6.0's classes read it (members.json); this release reads `ShelfSearch` (S1-12, D-1632).
	 */
	public const array SEARCHES = array( ShelfSearch::CreativeSearch->value, ShelfSearch::Own->value );

	/**
	 * The motion, the default first (milestone 11, D-256): playful moves the board's parts, and subtle fades them for
	 * every shopper, as reduced motion does.
	 *
	 * @api 1.6.0's classes read it (members.json); this release reads `Motion` (S1-12, D-1632).
	 */
	public const array MOTIONS = array( Motion::Playful->value, Motion::Subtle->value );

	/**
	 * Constructor.
	 *
	 * @param string $stageSide   One of SIDES.
	 * @param string $boardSize   One of SIZES.
	 * @param string $search      One of SEARCHES.
	 * @param string $motion      One of MOTIONS (1.1.0).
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
		$shows = ! $root->has( 'show_presets' ) || $root->flag( 'show_presets' );
		return new self( $root->choice( 'stage_side', StageSide::values() ), $root->choice( 'board_size', BoardSize::values() ), $root->choice( 'search', ShelfSearch::values() ), $root->choice( 'motion', Motion::values() ), $shows );
	}
}
