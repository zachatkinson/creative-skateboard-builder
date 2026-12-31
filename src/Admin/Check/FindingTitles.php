<?php
/**
 * The two Catalogue check findings' titles both its lists and its findings table show.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The titles a kind of finding has as its list's heading (`CheckLists`) and as its kind in the findings table
 * (`FindingsTable::kinds()`): one home, so the two say the same (the 1.15.0 audit's P-4, D-4259). A class of its own,
 * as `FindingsTable` shipped before it and gains no member another class reaches (D-1351).
 *
 * @since 1.15.0
 */
final class FindingTitles {

	/**
	 * Parts drawn in 3D with a usual size for one they leave out.
	 *
	 * @since 1.15.0
	 */
	public static function scene(): string {
		return __( 'Sizes the 3D view assumes', 'creative-skateboard-builder' );
	}

	/**
	 * Wheels and mixed packs drawn in 3D with plain faces.
	 *
	 * @since 1.15.0
	 */
	public static function pack(): string {
		return __( 'Plain wheel faces in 3D', 'creative-skateboard-builder' );
	}
}
