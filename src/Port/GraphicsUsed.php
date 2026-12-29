<?php
/**
 * Whether the shop offers a shopper's own graphic at all.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether any deck takes a shopper's graphic or any graphic is stored: until then the settings' graphics cards stay
 * shut with one line, and Site Health leaves out the graphics' checks (D-2770). Asked on the settings screen and in
 * Site Health alone, never on a shopper's page.
 *
 * @since 1.10.0
 */
interface GraphicsUsed {

	/**
	 * Whether a deck, in any status but the trash and an auto-draft (D-2770), has its Takes your own graphic box ticked, or a graphic is stored.
	 *
	 * @since 1.10.0
	 */
	public function inUse(): bool;
}
