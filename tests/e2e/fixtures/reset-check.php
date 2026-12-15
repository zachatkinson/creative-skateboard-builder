<?php
/**
 * fixture.spec.ts's hands on the site (the 1.10.0 audit's ALL-M-2, D-3003): `dirty` leaves what a stopped run of the
 * browser tests leaves, on the fixture's kits and parts and in the options; `read` prints, as JSON, each place it
 * dirtied, so the spec reads them before and after the fixture runs again. Run with `wp eval-file`.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;
use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cbuild_args = isset( $args ) && is_array( $args ) ? $args : array();
$cbuild_kit  = static function ( string $slug ): KitProduct {
	$post = get_page_by_path( $slug, OBJECT, 'product' );
	return new KitProduct( $post instanceof WP_Post ? $post->ID : 0 );
};
$cbuild_part = static fn ( string $sku ): WC_Product => wc_get_product( wc_get_product_id_by_sku( $sku ) );
$cbuild_mods = 'theme_mods_' . get_option( 'stylesheet' );
// A part a test made in the wheels' category and left, with no SKU to find it by.
$cbuild_left = static fn (): array => get_posts(
	array(
		'post_type'   => 'product',
		'post_status' => 'any',
		'title'       => 'Fixture check stray',
		'fields'      => 'ids',
	)
);

if ( 'dirty' === ( $cbuild_args[0] ?? '' ) ) {
	// A kit's switch off and its layout saved, as a test stopped before its `afterAll` leaves them; a copy's own
	// setting changed; the cart kit's fee; the shop's settings saved.
	$cbuild_builder = $cbuild_kit( 'builder-test-kit' );
	KitDocuments::write(
		$cbuild_builder,
		'_cbuild_settings',
		array(
			'schema_version' => 1,
			'save_build'     => false,
		)
	);
	KitDocuments::write(
		$cbuild_builder,
		'_cbuild_layout',
		array(
			'schema_version' => 1,
			'start_button'   => false,
		)
	);
	$cbuild_builder->save();
	$cbuild_three = $cbuild_kit( 'three-test-kit' );
	KitDocuments::write(
		$cbuild_three,
		'_cbuild_settings',
		array(
			'schema_version' => 1,
			'view_3d'        => false,
		)
	);
	$cbuild_three->save();
	$cbuild_cart     = $cbuild_kit( 'cart-test-kit' );
	$cbuild_assembly = (array) $cbuild_cart->document( '_cbuild_assembly' );
	KitDocuments::write( $cbuild_cart, '_cbuild_assembly', array( 'fee' => '99' ) + $cbuild_assembly );
	$cbuild_cart->save();
	update_option( 'cbuild_settings', array( 'schema_version' => 1 ) );
	// The notes builder.spec.ts keeps: what a setting held, and the theme's mods before a card's accent.
	update_option(
		'e2e_swaps_for_cbuild',
		array(
			'had'   => true,
			'value' => false,
		)
	);
	update_option( 'e2e_theme_mods_for_cbuild', array( 'mods' => get_option( $cbuild_mods, null ) ), false );
	update_option( $cbuild_mods, array( 'buttons_background' => array( 'color' => '#F7C948' ) ) + (array) get_option( $cbuild_mods, array() ) );
	// A product with part-specs-mixed-pack.spec.ts's fixed SKU, and a part with none in a slot's category.
	$cbuild_stray = new WC_Product_Simple( wc_get_product_id_by_sku( 'pack-test-wheels-party-yellow-54' ) );
	$cbuild_stray->set_name( 'Pack test wheels in party yellow 54' );
	$cbuild_stray->set_sku( 'pack-test-wheels-party-yellow-54' );
	$cbuild_stray->set_status( 'publish' );
	$cbuild_stray->save();
	if ( array() === $cbuild_left() ) {
		$cbuild_stray = new WC_Product_Simple();
		$cbuild_stray->set_name( 'Fixture check stray' );
		$cbuild_stray->set_status( 'publish' );
		$cbuild_stray->set_category_ids( $cbuild_part( 'builder-test-wheels-52' )->get_category_ids() );
		$cbuild_stray->save();
	}
	// A part's own meta: a pack, a part marked not offered, and specs typed into the smoke test's deck.
	update_post_meta( $cbuild_part( 'cart-test-wheels' )->get_id(), '_cbuild_pack', array( 'wheels' => array(), 'mixed' => false ) );
	update_post_meta( $cbuild_part( 'builder-test-deck-8-5' )->get_id(), '_cbuild_not_offered', 'yes' );
	update_post_meta( $cbuild_part( 'smoke-test-deck' )->get_id(), '_cbuild_specs', array( 'deck_width' => '9.0000' ) );
	// The smoke parts renamed, repriced and unpublished, as a stopped admin test leaves them (ALL-J-8).
	$cbuild_smoke = $cbuild_part( 'smoke-test-deck' );
	$cbuild_smoke->set_name( 'Smoke test deck renamed' );
	$cbuild_smoke->set_regular_price( '61' );
	$cbuild_smoke->set_status( 'draft' );
	$cbuild_smoke->save();
	$cbuild_panel = $cbuild_part( 'panel-test-trucks-149' );
	$cbuild_panel->set_regular_price( '31' );
	$cbuild_panel->save();
	return;
}

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a test fixture: WordPress has no way to list options by a prefix.
$cbuild_notes = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name <> %s ORDER BY option_name", 'e2e\\_%\\_for\\_cbuild', 'e2e_classic_pages_for_cbuild' ) );
$cbuild_theme = get_option( $cbuild_mods, array() );
echo wp_json_encode( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON, for the spec.
	array(
		'builder'  => array_keys( array_filter( $cbuild_kit( 'builder-test-kit' )->documents() ) ),
		'three'    => $cbuild_kit( 'three-test-kit' )->document( '_cbuild_settings' )['view_3d'] ?? null,
		'fee'      => $cbuild_kit( 'cart-test-kit' )->document( '_cbuild_assembly' )['fee'] ?? null,
		'shop'     => false !== get_option( 'cbuild_settings' ),
		'notes'    => $cbuild_notes,
		'accent'   => is_array( $cbuild_theme ) && isset( $cbuild_theme['buttons_background'] ),
		'sku'      => wc_get_product_id_by_sku( 'pack-test-wheels-party-yellow-54' ) > 0,
		'left'     => count( $cbuild_left() ),
		'pack'     => '' !== get_post_meta( $cbuild_part( 'cart-test-wheels' )->get_id(), '_cbuild_pack', true ),
		'unlisted' => get_post_meta( $cbuild_part( 'builder-test-deck-8-5' )->get_id(), '_cbuild_not_offered', true ),
		'smoke'    => get_post_meta( $cbuild_part( 'smoke-test-deck' )->get_id(), '_cbuild_specs', true ),
		'parts'    => array(
			$cbuild_part( 'smoke-test-deck' )->get_name(),
			$cbuild_part( 'smoke-test-deck' )->get_regular_price(),
			$cbuild_part( 'smoke-test-deck' )->get_status(),
			$cbuild_part( 'panel-test-trucks-149' )->get_regular_price(),
		),
	)
), "\n";
