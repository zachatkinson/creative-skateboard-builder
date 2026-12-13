<?php
/**
 * The status the Store API answers each refusal of a build's graphic with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One status a refusal, wherever the Store API answers it: as a build is added, and as the cart's lines are checked
 * before paying (the release audit's ALL-F-2, D-3024). Until 1.10.0's audit `cbuild_graphic_not_on_deck` was 400 at
 * the first and 409 at the second.
 *
 * @since 1.10.0
 */
final class GraphicRefusalStatus {

	/**
	 * The status.
	 *
	 * - Not on the deck, 409: the request is whole, and what it asks for is not what the shop holds now, a graphic
	 *   gone or placed on another deck. The shopper places it again and sends the same request. It is what the cart
	 *   answers for a build that lost a part since it was carted (`cbuild_build_incomplete`).
	 * - Too soft and unconfirmed, 400: what was sent can't be taken as it is, as a build with problems is refused
	 *   (`cbuild_build_refused`).
	 *
	 * @since 1.10.0
	 *
	 * @param OrderRefusal $refusal Why the graphic can't be ordered.
	 */
	public static function of( OrderRefusal $refusal ): int {
		return match ( $refusal ) {
			OrderRefusal::NotOnDeck   => 409,
			OrderRefusal::TooSoft,
			OrderRefusal::Unconfirmed => 400,
		};
	}
}
