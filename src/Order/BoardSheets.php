<?php
/**
 * The stylesheets a drawn board needs on the order's admin pages.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\Inline;
use CreativeBranding\SkateboardBuilder\Support\Sheets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order's drawn board, in the Build box and on the assembly ticket: the layers' placement first, then the board's
 * own rules, in D-3340's order. `BuildBox` and `TicketPage` each wrote the pair (the 1.13.0 audit's W4-18, D-3917).
 *
 * @since 1.13.0
 */
final class BoardSheets {

	/**
	 * The board's two stylesheets' text, the placement rule first.
	 *
	 * @since 1.13.0
	 */
	public static function text(): string {
		return Inline::text( Sheets::BOARD_LAYER ) . Inline::text( Sheets::ORDER_BOARD );
	}
}
