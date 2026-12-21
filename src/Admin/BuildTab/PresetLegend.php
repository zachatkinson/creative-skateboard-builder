<?php
/**
 * A preset's name where it has none of its own.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A preset by its place, "Preset 2": its group's legend, its name in a notice where it has none, and a notice's name
 * for it, which `Presets` and `Refusals` each formatted (the 1.13.0 release audit's ADM-15, D-3899). A class of its own,
 * as both are 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class PresetLegend {

	/**
	 * The preset at a place, from 0.
	 *
	 * @since 1.13.0
	 *
	 * @param int $at The preset's place, from 0.
	 */
	public static function of( int $at ): string {
		/* translators: %s: a preset's number, 1 to 6. */
		return sprintf( __( 'Preset %s', 'creative-skateboard-builder' ), PlainNumber::of( $at + 1 ) );
	}
}
