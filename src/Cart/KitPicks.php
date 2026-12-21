<?php
/**
 * A complete's picks, as its add sends them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The build's picks: the Store API's line's where its build is this kit's, as `CartHooks::validate()` takes it, or the
 * form's, each by its one reader (COH-9, D-2288). `GraphicCartAnswer` and `ArtRequiredAnswer` each wrote it (the 1.13.0
 * release audit's SRV-1, D-3872). A class of its own, as `PostedBuild` is 1.9.0's (D-1351).
 *
 * @since 1.13.0
 */
final class KitPicks {

	/**
	 * The picks of a kit's add, by slot.
	 *
	 * @since 1.13.0
	 *
	 * @param int   $kit  The kit's ID.
	 * @param mixed $item The line's data, which the Store API fills before it asks.
	 * @return array<mixed>
	 */
	public static function of( int $kit, mixed $item ): array {
		$built = LineRoles::build( $item );
		return null !== $built && $kit === $built->kit ? $built->picks : PostedBuild::picks();
	}
}
