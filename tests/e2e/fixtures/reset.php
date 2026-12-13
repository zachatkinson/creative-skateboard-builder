<?php
/**
 * What a run of the browser tests may have left on the site, taken off before the fixture makes the shop (the 1.10.0
 * audit's ALL-M-2, D-3003). A run that is stopped, as verify.sh stops one at its first failure (D-567), skips every
 * `afterAll` and `finally`, so what a test changed for a moment stayed on a lane's site for every run after: a kit's
 * switch off (D-721 was this), the shop's settings, a theme's colours. CI's fresh sites never showed it. Required by
 * fixtures/shop.php first; safe to run again.
 *
 * - The shop's settings go, as a site that never saved them has none: a kit's switch that follows the shop is written
 *   with the shop's value (D-2492), so they go before any kit is made.
 * - The theme's mods builder.spec.ts changed for a card's accent are put back from the note it kept.
 * - Every note a test kept in an option named `e2e_…_for_cbuild` goes, and one under `cbuild_e2e_…`, as they were named before D-3009: what a setting held before a test changed it, an
 *   image a test made, the admin kit fixture's saved values. An image a note names is deleted with it. A note left
 *   behind would be read by the next run as what to put back (`settingPutBack()` in builder.spec.ts).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

delete_option( CreativeBranding\SkateboardBuilder\Support\Options::SETTINGS );

$cbuild_note = get_option( 'e2e_theme_mods_for_cbuild', null );
if ( is_array( $cbuild_note ) ) {
	if ( is_array( $cbuild_note['mods'] ?? null ) ) {
		update_option( 'theme_mods_' . get_option( 'stylesheet' ), $cbuild_note['mods'] );
	} else {
		delete_option( 'theme_mods_' . get_option( 'stylesheet' ) );
	}
}

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a test fixture: WordPress has no way to list options by a prefix.
$cbuild_notes = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", 'e2e\\_%\\_for\\_cbuild', 'cbuild\\_e2e\\_%' ) );
foreach ( $cbuild_notes as $cbuild_name ) {
	$cbuild_held = get_option( (string) $cbuild_name );
	if ( is_numeric( $cbuild_held ) && 'attachment' === get_post_type( (int) $cbuild_held ) ) {
		wp_delete_attachment( (int) $cbuild_held, true );
	}
	delete_option( (string) $cbuild_name );
}
