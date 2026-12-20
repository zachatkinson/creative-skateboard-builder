<?php
/**
 * The specs import set up by the plugin's own import in this process, as `wp cbuild specs import` runs one, where a
 * test drove the import tab's form only to start from it: import.spec.ts proves that form. Run with
 * `wp eval-file … <what>`; safe to run again. Each starts by putting away the import in hand.
 *
 * - `reset`: the smoke test deck's wheelbase emptied by an import run to its end, then put away, so the tab opens on
 *   its first step as a shop that never imported has it: import.spec.ts's start and end.
 * - `waiting`: a file checked and waiting to be confirmed, with a change for the deck and a row that cannot be read,
 *   as admin-tables.spec.ts measures the import's check.
 * - `discard`: the import in hand put away, and nothing more.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cbuild_args   = isset( $args ) && is_array( $args ) ? $args : array();
$cbuild_wait   = 'waiting' === ( $cbuild_args[0] ?? '' );
$cbuild_import = Plugin::container()->get( SpecImport::class );
$cbuild_import->discard();
if ( 'discard' === ( $cbuild_args[0] ?? '' ) ) {
	return;
}
$cbuild_refused = $cbuild_import->read(
	$cbuild_wait ? "sku,wheelbase,deck_width\nsmoke-test-deck,14.375,\nno-such-part,14,wide\n" : "sku,wheelbase\nsmoke-test-deck,\n",
	SpecSheet::SKU,
	'.',
	1
);
$cbuild_state = $cbuild_import->state();
if ( array() !== $cbuild_refused || null === $cbuild_state || ImportState::WAITING !== $cbuild_state->status ) {
	WP_CLI::error( 'The import was not read: ' . implode( ', ', $cbuild_refused ) );
}
if ( ! $cbuild_wait ) {
	$cbuild_done = $cbuild_import->runNow( $cbuild_state->token, 1 );
	if ( null === $cbuild_done || ImportState::DONE !== $cbuild_done->status ) {
		WP_CLI::error( 'The import did not finish.' );
	}
	$cbuild_import->discard();
}
