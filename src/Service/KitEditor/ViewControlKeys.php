<?php
/**
 * The 3D view's controls, as the kit's settings name them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of the 3D view's controls by its key in the kit's settings, in the order the Build tab shows them: each trick,
 * zoom, pan and each view button (D-1904). `SettingsDocument` and `Admin\BuildTab\ThreeCard` each put the list
 * together (the 1.14.0 whole read's SRV-23); a class of its own, as both are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class ViewControlKeys {

	/**
	 * The keys.
	 *
	 * @since 1.14.0
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array( ...array_values( ViewControls::TRICKS ), ViewControls::ZOOM, ViewControls::PAN, ...array_values( ViewControls::VIEWS ) );
	}
}
