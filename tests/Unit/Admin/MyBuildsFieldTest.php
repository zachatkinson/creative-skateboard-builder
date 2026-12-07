<?php
/**
 * My builds' address, a field in WooCommerce's Account endpoints.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\MyBuildsField;
use CreativeBranding\SkateboardBuilder\Support\MyBuildsAddress;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #208 (options audit A4, D-2192): the field goes last in WooCommerce > Settings > Advanced > Account endpoints, before
 * the section's end, as WooCommerce's own endpoints are written (class-wc-settings-advanced.php:278 to :363), and what
 * is saved is made a slug, `my-builds` where none can be made.
 */
#[CoversClass( MyBuildsField::class )]
final class MyBuildsFieldTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_actions'] );
	}

	public function test_it_adds_the_field_and_makes_what_is_saved_a_slug_on_woocommerces_own_filters(): void {
		$field = new MyBuildsField();
		$field->register();
		self::assertSame( array( array( array( $field, 'fields' ), 10, 1 ) ), $GLOBALS['cbuild_test_actions']['woocommerce_settings_pages'] ?? null );
		self::assertSame( array( array( array( $field, 'sanitize' ), 10, 1 ) ), $GLOBALS['cbuild_test_actions']['woocommerce_admin_settings_sanitize_option_cbuild_my_builds_endpoint'] ?? null );
	}

	public function test_the_field_is_the_last_of_the_account_endpoints(): void {
		$orders  = array(
			'id'   => 'woocommerce_myaccount_orders_endpoint',
			'type' => 'text',
		);
		$account = array(
			'type' => 'sectionend',
			'id'   => 'account_endpoint_options',
		);
		$other   = array(
			'type' => 'sectionend',
			'id'   => 'checkout_endpoint_options',
		);
		$fields  = ( new MyBuildsField() )->fields( array( $other, 'not a field', $orders, $account, $other ) );
		self::assertIsArray( $fields );
		self::assertSame( array( $other, 'not a field', $orders ), array_slice( $fields, 0, 3 ) );
		self::assertSame(
			array(
				'title'       => 'My builds',
				'desc'        => 'Endpoint for the "My account &rarr; My builds" page. Left blank, it is my-builds.',
				'id'          => MyBuildsAddress::OPTION,
				'type'        => 'text',
				'default'     => MyBuildsAddress::DEFAULT,
				'placeholder' => MyBuildsAddress::DEFAULT,
				'desc_tip'    => true,
			),
			$fields[3]
		);
		self::assertSame( array( $account, $other ), array_slice( $fields, 4 ) );
	}

	public function test_settings_with_no_account_endpoints_are_left_as_they_are(): void {
		$other = array(
			array(
				'type' => 'sectionend',
				'id'   => 'checkout_endpoint_options',
			),
			array(
				'type' => 'title',
				'id'   => 'account_endpoint_options',
			),
		);
		self::assertSame( $other, ( new MyBuildsField() )->fields( $other ) );
		self::assertSame( 'not a list', ( new MyBuildsField() )->fields( 'not a list' ) );
	}

	public function test_what_is_saved_is_made_a_slug_or_my_builds(): void {
		self::assertSame( 'mes-montages', ( new MyBuildsField() )->sanitize( 'Mes montages' ) );
		self::assertSame( 'my-builds', ( new MyBuildsField() )->sanitize( '' ) );
		self::assertSame( 'my-builds', ( new MyBuildsField() )->sanitize( null ) );
	}
}
