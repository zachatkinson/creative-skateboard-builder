<?php
/**
 * A slot's label on an order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Front\StateAnswer\OwnerWords;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A slot's label wherever an order names it, so the build's description and each part's line name it one way (the
 * 1.6.0 audit's S4-1). A class of its own, as 1.6.0's `WorkshopView` has no such method (D-1351).
 *
 * @since 1.7.0
 */
final class OrderSlotLabel {

	/**
	 * A slot's label on an order, wherever the order names it: the kit's now, through the slot label filter in the
	 * language in force, or the one sold where the kit has no such slot. The build's description and each part's line
	 * both ask it, so an email in French names the deck one way (the 1.6.0 audit's S4-1).
	 *
	 * @since 1.7.0
	 *
	 * @param Kits   $kits The shop's kits.
	 * @param int    $kit  The kit product's ID, 0 where the snapshot does not say.
	 * @param string $slot The slot's key.
	 * @param string $sold The label it had when the order was placed.
	 */
	public static function of( Kits $kits, int $kit, string $slot, string $sold ): string {
		$current = $kit > 0 ? $kits->kit( $kit )?->slots->get( $slot ) : null;
		return null === $current ? $sold : OwnerWords::label( $current->label, $slot, $kit );
	}
}
