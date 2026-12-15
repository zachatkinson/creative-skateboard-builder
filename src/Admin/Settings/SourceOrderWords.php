<?php
/**
 * The source order's label.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the order of the specs' sources is called, on the Settings tab and on Site Health's Info tab: each wrote it (the
 * 1.11.0 release audit's D-2, D-3562). A class of its own, as the previous release ships both readers
 * (docs/STANDARDS.md: Members across an update).
 *
 * @since 1.11.0
 */
final class SourceOrderWords {

	/**
	 * The label.
	 *
	 * @since 1.11.0
	 */
	public static function label(): string {
		return __( 'Which source wins', 'creative-skateboard-builder' );
	}
}
