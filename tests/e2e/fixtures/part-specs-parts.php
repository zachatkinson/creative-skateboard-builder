<?php
/**
 * The Part specs panel's parts, the smoke test deck and the panel test trucks with its two variations, with none of
 * the plugin's meta a Part specs test typed into them: fixtures/shop.php writes them so, and part-specs.spec.ts runs
 * this file alone before each of its tests, as build-tab-*.spec.ts runs build-tab-kit.php (ALL-K-3, D-3000), so a test
 * saves only what it proves and need not save again to put a part back. Safe to run again.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

require_once __DIR__ . '/kit.php';

$cbuild_panel_parts = array();
foreach ( array( 'smoke-test-deck', 'panel-test-trucks', 'panel-test-trucks-139', 'panel-test-trucks-149' ) as $cbuild_sku ) {
	$cbuild_item = wc_get_product( wc_get_product_id_by_sku( $cbuild_sku ) );
	if ( $cbuild_item instanceof WC_Product ) {
		cbuild_e2e_part_meta( $cbuild_item, array() );
		$cbuild_item->save();
		$cbuild_panel_parts[] = $cbuild_item->get_id();
	}
}
