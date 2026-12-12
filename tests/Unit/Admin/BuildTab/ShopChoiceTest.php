<?php
/**
 * A kit switch's Shop default choice.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\ShopChoice;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;

/**
 * D-2492: each kit switch reads "Shop default (On)" or "Shop default (Off)", naming the shop's default now, or the kit's
 * own On or Off, as WooCommerce's "Store-wide threshold (%d)".
 */
final class ShopChoiceTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_options'][ Options::SETTINGS ] );
		parent::tearDown();
	}

	public function test_the_shops_default_is_read_from_its_settings(): void {
		self::assertEquals( ShopSwitches::read( null ), ShopChoice::shop() );
		$GLOBALS['cbuild_test_options'][ Options::SETTINGS ] = array( 'switch_defaults' => array( 'guide' => false ) );
		self::assertFalse( ShopChoice::shop()->value( 'guide' ) );
		self::assertSame( array( 'shop' => 'Shop default (Off)', '1' => 'On', '0' => 'Off' ), ShopChoice::choices( 'guide' ) );
		self::assertSame( array( '1' ), ShopChoice::on( 'guide' ), 'the shop\'s default is off, so only the kit\'s On turns it on' );
	}

	// The release audit's ALL-A-1 (D-2902): the Build tab reads and puts the kit's settings with the shop's values, as
	// every other reader of the kit has them, and leaves any other document as it is.
	public function test_the_settings_are_followed_with_the_shops_values_and_no_other_document_is(): void {
		$GLOBALS['cbuild_test_options'][ Options::SETTINGS ] = array( 'switch_defaults' => array( 'guide' => false, 'board_view' => '2d' ) );
		$document = array(
			'shop_switches' => array( 'guide', 'board_view' ),
			'guide'         => true,
			'picks'         => false,
		);
		self::assertSame(
			array(
				'shop_switches' => array( 'guide', 'board_view' ),
				'guide'         => false,
				'picks'         => false,
				'board_view'    => '2d',
				'view_3d'       => false,
			),
			ShopChoice::followed( 'settings', $document ),
			'the shop\'s values for the two that follow it, the 3D switch beside the view, picks the kit\'s own'
		);
		self::assertSame( $document, ShopChoice::followed( 'layout', $document ), 'another document is left as it is' );
	}

	public function test_the_choices_name_the_shops_default(): void {
		$shop = ShopSwitches::read( array( 'switch_defaults' => array( 'picks' => false, 'board_view' => '3d' ) ) );
		self::assertSame( array( 'shop' => 'Shop default (On)', '1' => 'On', '0' => 'Off' ), ShopChoice::choices( 'guide', array(), $shop ) );
		self::assertSame( 'Shop default (Off)', ShopChoice::choices( 'picks', array(), $shop )['shop'] );
		$views = array(
			'2d'   => 'Flat',
			'3d'   => 'Solid',
			'both' => 'Both',
		);
		self::assertSame( array( 'shop' => 'Shop default (Solid)' ) + $views, ShopChoice::choices( 'board_view', $views, $shop ) );
	}

	public function test_what_turns_a_switch_on(): void {
		$shop = ShopSwitches::read( array( 'switch_defaults' => array( 'tricks' => false, 'board_view' => '2d' ) ) );
		self::assertSame( array( '1', 'shop' ), ShopChoice::on( 'ar', $shop ) );
		self::assertSame( array( '1' ), ShopChoice::on( 'tricks', $shop ) );
		self::assertSame( array( '3d', 'both' ), ShopChoice::on( 'board_view', $shop ), 'the shop\'s view is flat' );
		self::assertSame( array( '3d', 'both', 'shop' ), ShopChoice::on( 'board_view', ShopSwitches::read( null ) ) );
	}

	public function test_the_value_is_shop_where_the_kit_follows_it_else_the_kits_own(): void {
		$follows = array( 'shop_switches' => array( 'guide', 'board_view' ), 'guide' => false, 'board_view' => '3d' );
		self::assertSame( 'shop', ShopChoice::value( $follows, 'guide' ) );
		self::assertSame( 'shop', ShopChoice::value( $follows, 'board_view' ) );
		self::assertSame( '1', ShopChoice::value( $follows, 'picks' ) );
		self::assertSame( '0', ShopChoice::value( array( 'picks' => false ), 'picks' ) );
		self::assertSame( '3d', ShopChoice::value( array( 'board_view' => '3d', 'view_3d' => true ), 'board_view' ) );
		self::assertSame( '0', ShopChoice::value( array(), 'own_graphic' ), 'Your own graphic is off where the kit says nothing (D-2076)' );
		self::assertSame( '1', ShopChoice::value( array( 'own_graphic' => true ), 'own_graphic' ) );
		self::assertTrue( ShopChoice::has( 'view_graphic' ) );
		self::assertFalse( ShopChoice::has( 'view_top' ), 'the other view buttons have no shop default' );
	}

	public function test_the_admin_kits_field_is_a_list_of_the_choices(): void {
		$field = ShopChoice::field( 'guide', 'Help me choose', array( 'shop_switches' => array( 'guide' ) ) )->toArray();
		self::assertSame( array( 'guide', 'cbuild_kit[settings][guide]', 'Help me choose', 'text', 'select', 'shop' ), array( $field['id'], $field['name'], $field['label'], $field['type'], $field['control'] ?? null, $field['value'] ) );
		self::assertSame( array( 'shop', '1', '0' ), array_column( (array) ( $field['elements'] ?? array() ), 'value' ) );
		self::assertSame( 'cbuild-kit-settings-guide', ShopChoice::field( 'guide', 'Help me choose', array() )->controlId() );
	}
}
