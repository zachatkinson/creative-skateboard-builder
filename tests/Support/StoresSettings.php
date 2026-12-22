<?php
/**
 * The shop's settings merged into those stored, for an integration test.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Support\Options;

/**
 * One home for a test's settings over the stored ones (the 1.13.0 audit's T2-10).
 */
trait StoresSettings {

	/**
	 * The shop's settings given, merged into those stored: the 1.13.0 audit's T2-10, one home for what four classes
	 * wrote by hand.
	 *
	 * @param array<string, mixed> $settings The settings, each over the stored one of its key.
	 */
	protected static function storeSettings( array $settings ): void {
		$stored = get_option( Options::SETTINGS );
		update_option( Options::SETTINGS, $settings + ( is_array( $stored ) ? $stored : array() ) );
	}
}
