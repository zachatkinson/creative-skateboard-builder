<?php
/**
 * The address of the deck step with every pick kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\AloneBoard;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\LinkAdded;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Back at the deck step, with every pick, the assembly, the preset, the slots left empty, the width asked and deck-alone
 * mode kept; the cards asked in place of a deck are the caller's. Choose a different deck goes there (the 1.13.0 whole
 * read's F5-3). Made here, as `BuildLink` shipped and
 * gains no method (D-1351); a caller that may hold the previous release's link checks `LinkAdded::has()` first.
 *
 * @since 1.13.0
 */
final class DeckStepLink {

	/**
	 * The deck step's address.
	 *
	 * @since 1.13.0
	 *
	 * @param BuildLink $link     The address.
	 * @param string    $boardFor Until 1.14.0, who the board is for. Read by nothing from 1.14.0 (#420, D-4124), and
	 *                            taken still, as 1.14.0's code passes it in the request that replaces the files (D-208).
	 *                            It goes in 1.16.0 if 1.15.0's code no longer passes it.
	 * @param int       $choose   The picked deck the cards are asked in place of, or 0.
	 */
	public static function of( BuildLink $link, string $boardFor, int $choose ): BuildLink {
		unset( $boardFor );
		return new BuildLink( $link->picks, step: SlotKey::DECK, assembly: $link->assembly, preset: $link->preset, replace: $link->replace, none: $link->none, shelf: new ShelfQuery( $link->shelf->width ), choose: $choose, alone: LinkAdded::alone( $link ), board: AloneBoard::of( $link ) );
	}
}
