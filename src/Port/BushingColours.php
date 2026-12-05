<?php
/**
 * The colour the 3D view draws a truck's bushings in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The trucks' bushings in the colour their `bushing_colour` spec names (D-2011), as the domain shades it
 * (`Domain\Scene\Bushings`).
 *
 * @since 1.8.0
 */
interface BushingColours {

	/**
	 * The scene's bushings for a truck part: their colour, `#rrggbb`, or null where the part names none.
	 *
	 * @since 1.8.0
	 *
	 * @param int $part The part's product or variation ID.
	 * @return array{color: string|null}
	 */
	public function of( int $part ): array;
}
