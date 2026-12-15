<?php
/**
 * My builds' address: an account endpoint the shop names in Account endpoints.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\MyBuildsField;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Support\MyBuildsAddress;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PostsSavedBuildForms;

/**
 * Roadmap, milestone 8: "saved builds under My builds" (D-217). The account endpoint and its menu item, and its
 * address as the shop's field in WooCommerce's Account endpoints (#208, D-2192).
 */
final class MyBuildsEndpointTest extends CartTestCase {

	use PostsSavedBuildForms;

	public function test_my_builds_is_an_account_endpoint_with_its_menu_item_before_log_out(): void {
		self::assertSame( SavedBuildHooks::ENDPOINT, WC()->query->get_query_vars()['my-builds'] ?? null );
		$items = wc_get_account_menu_items();
		$keys  = array_keys( $items );
		self::assertSame( 'My builds', $items['my-builds'] ?? null );
		self::assertSame( array_search( 'customer-logout', $keys, true ) - 1, array_search( 'my-builds', $keys, true ) );
		self::assertStringContainsString( 'my-builds', SavedBuildHooks::url() );
	}

	// #208 (options audit A4, D-2192): the address is a field in WooCommerce > Settings > Advanced > Account endpoints,
	// saved as WooCommerce saves its own, a slug, and read as the endpoint; the key, and so the hooks, stay `my-builds`.
	public function test_my_builds_address_is_the_shops_field_in_account_endpoints(): void {
		include_once WC_ABSPATH . 'includes/admin/settings/class-wc-settings-page.php';
		include_once WC_ABSPATH . 'includes/admin/settings/class-wc-settings-advanced.php';
		include_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
		self::assertSame( 10, has_filter( 'woocommerce_settings_pages', array( MyBuildsField::class, 'fields' ) ), 'added with My builds\' hooks' );
		$settings = ( new \WC_Settings_Advanced() )->get_settings_for_section( '' );
		$ids      = array_column( $settings, 'id' );
		$at       = array_search( MyBuildsAddress::OPTION, $ids, true );
		self::assertIsInt( $at, 'a field of Advanced' );
		self::assertSame( array( 'woocommerce_logout_endpoint', 'account_endpoint_options' ), array( $ids[ $at - 1 ], $ids[ $at + 1 ] ), 'the last of the account endpoints' );

		$_POST[ MyBuildsAddress::OPTION ] = 'Mes Montages';
		\WC_Admin_Settings::save_fields( $settings );
		unset( $_POST[ MyBuildsAddress::OPTION ] );
		self::assertSame( 'mes-montages', get_option( MyBuildsAddress::OPTION ), 'saved as a slug' );
		WC()->query->init_query_vars();
		self::assertSame( 'mes-montages', WC()->query->get_query_vars()['my-builds'] ?? null );
		self::assertStringContainsString( 'mes-montages', SavedBuildHooks::url() );
		self::assertSame( 'My builds', wc_get_account_menu_items()['my-builds'] ?? null );

		// The rules are made again once for the new address.
		$this->set_permalink_structure( '/%postname%/' );
		WC()->query->add_endpoints();
		update_option( Options::ENDPOINTS, 'my-builds' );
		$this->service( SavedBuildHooks::class )->rewrite();
		self::assertSame( 'mes-montages', get_option( Options::ENDPOINTS ) );
		self::assertArrayHasKey( '(.?.+?)/mes-montages(/(.*))?/?$', (array) get_option( 'rewrite_rules' ) );

		$_POST[ MyBuildsAddress::OPTION ] = '';
		\WC_Admin_Settings::save_fields( $settings );
		unset( $_POST[ MyBuildsAddress::OPTION ] );
		self::assertSame( 'my-builds', get_option( MyBuildsAddress::OPTION ), 'left blank, my-builds' );
		WC()->query->init_query_vars();
		self::assertSame( 'my-builds', WC()->query->get_query_vars()['my-builds'] ?? null );
	}

	public function test_a_shop_that_never_saved_the_field_keeps_its_address_and_its_rules(): void {
		// An update from 1.8.0: no option, and the rules made with my-builds, which are not made again.
		delete_option( MyBuildsAddress::OPTION );
		update_option( Options::ENDPOINTS, 'my-builds' );
		update_option( 'rewrite_rules', array( 'kept' => 'index.php' ) );
		$this->service( SavedBuildHooks::class )->rewrite();
		self::assertSame( array( 'kept' => 'index.php' ), get_option( 'rewrite_rules' ) );
		WC()->query->init_query_vars();
		self::assertSame( 'my-builds', WC()->query->get_query_vars()['my-builds'] ?? null );
		self::assertStringContainsString( 'my-builds', SavedBuildHooks::url() );
	}
}
