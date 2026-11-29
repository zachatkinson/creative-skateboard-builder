<?php
/**
 * Plugin Name: Creative Skateboard Builder e2e request rate
 * Description: Test fixture, mapped as a must-use plugin by .wp-env.json: on the builder's state route, where the shop has set no rate of its own, the browser site allows the setting's most, 6000 requests a minute from one address, not the default 120 (D-700). Every browser test asks from one address, and one worker running short tests one after another asked the route over 120 times in a minute, so a test was refused for the suite's pace, not its own (#172). A test of the limit answers its own 429 (builder.spec.ts, shelf.spec.ts); the settings tests set a rate and read it back as before. Never shipped.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test fixture outside the plugin.

if ( preg_match( '#/cbuild/v1/kits/\d+/state#', rawurldecode( (string) ( $_SERVER['REQUEST_URI'] ?? '' ) ) ) ) {
	$cbuild_e2e_rate = static function ( $stored ) {
		$stored = is_array( $stored ) ? $stored : array();
		// BuildTerms::RATE_MAX; a rate the shop set is left as it is.
		if ( ! is_int( $stored['rate_limit'] ?? null ) ) {
			$stored['rate_limit'] = 6000;
		}
		return $stored;
	};
	add_filter( 'option_cbuild_settings', $cbuild_e2e_rate );
	add_filter( 'default_option_cbuild_settings', $cbuild_e2e_rate );
}
