<?php
/**
 * The shop's settings for proving, approving and printing shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read from and stored in the plugin's settings (spec: Proof, rights, approval and the print file (A3); D-2200). A
 * port of its own, not `GraphicTerms`, which 1.9.0 ships (docs/STANDARDS.md, Members across an update).
 *
 * @since 1.10.0
 */
interface PrintTerms {

	/**
	 * The settings as stored, each one that is stored wrong read as its default.
	 *
	 * @since 1.10.0
	 */
	public function settings(): PrintSettings;

	/**
	 * Store the settings beside the shop's others.
	 *
	 * @since 1.10.0
	 *
	 * @param PrintSettings $settings The settings.
	 */
	public function save( PrintSettings $settings ): void;
}
