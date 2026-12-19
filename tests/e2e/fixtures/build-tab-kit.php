<?php
/**
 * The Build tab's kit (milestone 4), written whole: fixtures/shop.php makes it with the shop, and build-tab-*.spec.ts
 * runs this file alone before each of its tests (the 1.10.0 audit's ALL-K-3, D-3000), so a test that failed between
 * its save and its putting back leaves the next test the kit the fixture made. Safe to run again.
 *
 * Its last slot names the smoke test's deck and the panel test's trucks: where a shop has kits, a product no kit takes
 * has no Part specs fields (D-105), and those products' specs are tested. It is not a slot the rules read and takes
 * one unit, so it opens no group on them and asks no set size of them. A kit reads only with every document (D-1058,
 * #194), so its rules, presets and assembly are written with its slots.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

require_once __DIR__ . '/kit.php';

$cbuild_tab_slots = array();
foreach ( cbuild_e2e_slots() + array( 'extras' => array( 'Extras', false, 1 ) ) as $cbuild_tab_key => $cbuild_tab_slot ) {
	$cbuild_tab_slots[] = array(
		'key'      => $cbuild_tab_key,
		'label'    => $cbuild_tab_slot[0],
		'required' => $cbuild_tab_slot[1],
		'units'    => $cbuild_tab_slot[2],
	) + ( 'extras' === $cbuild_tab_key ? array( 'sources' => array( 'products' => array( wc_get_product_id_by_sku( 'smoke-test-deck' ), wc_get_product_id_by_sku( 'panel-test-trucks' ) ) ) ) : array() );
}
cbuild_e2e_kit(
	'build-tab-test-kit',
	'Build tab test kit',
	array(
		'_cbuild_slots'    => array(
			'schema_version' => 1,
			'slots'          => $cbuild_tab_slots,
		),
		'_cbuild_rules'    => CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings::DEFAULTS,
		'_cbuild_presets'  => array(
			'schema_version' => 1,
			'presets'        => array(),
		),
		'_cbuild_assembly' => array(
			'schema_version' => 1,
			'default_on'     => false,
			'fee'            => '0',
			'lead_time'      => '',
			'returns_notice' => '',
		),
	)
);
