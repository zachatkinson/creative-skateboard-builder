<?php
/**
 * The 3D view card's labels.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ChoiceKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Words\ControlWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 3D view card's fields' labels, which `Switches::label()` held beside the switches' own, with a fallback that gave
 * any key it did not know See it at real size (the 1.14.0 audit's ADM-213). A class of its own, since `ThreeCard` and
 * `Switches` are 1.13.0's (D-1351).
 *
 * @since 1.14.0
 */
final class ThreeWords {

	/**
	 * A 3D view field's label, or '' for a key the card has not.
	 *
	 * @since 1.14.0
	 *
	 * @param string $key The field's key in the settings.
	 */
	public static function of( string $key ): string {
		// A trick's and a view button's words are the shopper's button's, said once (COH-D-1, D-2351).
		$named = ControlWords::keyed( $key );
		if ( '' !== $named ) {
			return $named;
		}
		return match ( $key ) {
			ViewControls::ZOOM     => _x( 'Zoom', 'the 3D view\'s zoom, a switch', 'creative-skateboard-builder' ),
			ViewControls::PAN      => _x( 'Pan', 'the 3D view\'s pan, a switch', 'creative-skateboard-builder' ),
			SettingsKeys::TRICKS   => __( 'Trick buttons', 'creative-skateboard-builder' ),
			ChoiceKeys::VIEW_OPENS => __( 'The 3D view opens on', 'creative-skateboard-builder' ),
			SettingsKeys::AR       => __( 'See it at real size', 'creative-skateboard-builder' ),
			default                => '',
		};
	}
}
