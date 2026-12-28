<?php
/**
 * The graphics a handover left with their owner.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How many graphics an owner still has once `GraphicHandover` gave them to another: those the site would not move,
 * as a refused `wp_update_post()` leaves them (the 1.14.0 rotation read's ROT-S-7). A class of its own, since
 * `GraphicHandover` shipped in 1.10.0 (D-1351).
 *
 * @since 1.14.0
 */
interface GraphicsLeft {

	/**
	 * How many graphics an owner has, to the most a handover moves at once.
	 *
	 * @since 1.14.0
	 *
	 * @param string $owner The owner's key.
	 */
	public function left( string $owner ): int;
}
