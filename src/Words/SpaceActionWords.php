<?php
/**
 * What the shop can do where the disk is low on space for shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site Health's action line for the disk's free space, as plain text that `Health\SpaceHealth` escapes where it writes
 * it, as `GraphicHealth` does `CountWords::action()` and `EditorWords::action()` (the 1.13.0 whole read's W5-9, D-3913).
 * `SpaceWords::actions()` still returns it escaped: 1.12.0's `SpaceHealth` reaches it and writes it as it comes, so a
 * request that began on 1.12.0 still gets escaped text (D-1351).
 *
 * @since 1.13.0
 */
final class SpaceActionWords {

	/**
	 * What to do, where the space is low or short. Plain text.
	 *
	 * @since 1.13.0
	 */
	public static function action(): string {
		/* translators: "Free space to keep" is the setting of that name; word it, and the settings' path, as they are there. */
		return __( 'Free some space on the host, ask your host for more, or lower Free space to keep in WooCommerce > Settings > Builder, Shoppers\' own graphics.', 'creative-skateboard-builder' );
	}
}
