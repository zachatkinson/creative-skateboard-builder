<?php
/**
 * A field's label with its unit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A field's label with its unit's short sign, the one way a translation names each unit (the 1.6.0 audit's S3-30,
 * D-1176). Not on `Labels`, which a request that began on 1.6.0 can hold without it (D-1351).
 *
 * @since 1.7.0
 */
final class UnitLabel {

	/**
	 * A field's label with its unit's short sign: "Smallest wheel (mm)", "Plus petite roue (mm)" in French. Every label
	 * with a unit is drawn here, so a translation names each unit one way (the 1.6.0 audit's S3-30, D-1176).
	 *
	 * @since 1.7.0
	 *
	 * @param string $label The label, translated.
	 * @param string $sign  The unit's sign, from `Labels::sign()` or `Labels::short()`.
	 */
	public static function of( string $label, string $sign ): string {
		/* translators: 1: a spec's name, such as Deck width. 2: its unit, such as in or mm. */
		return sprintf( _x( '%1$s (%2$s)', 'the label of a field, with its unit', 'creative-skateboard-builder' ), $label, $sign );
	}
}
