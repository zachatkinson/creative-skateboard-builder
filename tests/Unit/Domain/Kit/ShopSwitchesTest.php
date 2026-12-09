<?php
/**
 * ShopSwitches.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * D-2492: each kit switch is the kit's own value, or where the kit follows the shop, the shop's default, and where the
 * shop has set none, the plugin's. D-2495: "Your own graphic" is on in the shop's default and for a new kit, and a kit
 * saved before 1.10.0 keeps what it reads, the switch off where it left it out.
 */
final class ShopSwitchesTest extends TestCase {

	private const SWITCHES = array( 'start_button', 'swaps', 'guide', 'picks', 'ratings', 'board_view', 'tricks', 'view_graphic', 'ar', 'save_build', 'build_link', 'own_graphic' );

	public function test_the_switches_are_the_plans_in_the_cards_order(): void {
		self::assertSame( self::SWITCHES, ShopSwitches::SWITCHES );
		self::assertSame( array( 'shop_switches', 'switch_defaults' ), array( ShopSwitches::FOLLOWS, ShopSwitches::SETTING ) );
	}

	public function test_the_plugins_defaults_are_every_switch_on_and_both_views(): void {
		$expected = array_fill_keys( self::SWITCHES, true );
		$expected['board_view'] = 'both';
		self::assertSame( $expected, ShopSwitches::read( null )->toArray() );
		self::assertSame( $expected, ShopSwitches::read( array() )->toArray(), 'settings without the key' );
		self::assertSame( $expected, ShopSwitches::read( 'not settings' )->toArray(), 'an option that is no array' );
		self::assertSame( $expected, ShopSwitches::read( array( 'switch_defaults' => 'off' ) )->toArray(), 'defaults that are no array' );
		self::assertTrue( ShopSwitches::read( null )->value( 'own_graphic' ), 'Your own graphic is on in the shop default (D-2495)' );
	}

	public function test_a_stored_default_is_read_only_where_it_is_of_its_switchs_kind(): void {
		$read = ShopSwitches::read(
			array(
				'switch_defaults' => array(
					'guide'        => false,
					'picks'        => 0,
					'ratings'      => 'no',
					'board_view'   => '2d',
					'own_graphic'  => false,
					'start_button' => true,
					'unknown'      => false,
				),
			)
		);
		self::assertFalse( $read->value( 'guide' ) );
		self::assertTrue( $read->value( 'picks' ), 'anything but false is on' );
		self::assertTrue( $read->value( 'ratings' ) );
		self::assertSame( '2d', $read->value( 'board_view' ) );
		self::assertFalse( $read->value( 'own_graphic' ) );
		self::assertTrue( $read->value( 'start_button' ) );
		self::assertFalse( $read->value( 'unknown' ), 'a key that is no switch has no default' );
		self::assertArrayNotHasKey( 'unknown', $read->toArray() );
		foreach ( array( true, 'flat', 7 ) as $wrong ) {
			self::assertSame( 'both', ShopSwitches::read( array( 'switch_defaults' => array( 'board_view' => $wrong ) ) )->value( 'board_view' ), 'a board view that is none' );
		}
	}

	public function test_with_changes_one_default_only_to_a_value_of_its_kind(): void {
		$plugins = ShopSwitches::read( null );
		self::assertFalse( $plugins->with( 'guide', false )->value( 'guide' ) );
		self::assertTrue( $plugins->value( 'guide' ), 'the defaults it came from are kept' );
		self::assertSame( '3d', $plugins->with( 'board_view', '3d' )->value( 'board_view' ) );
		self::assertSame( $plugins, $plugins->with( 'board_view', 'flat' ), 'a board view that is none' );
		self::assertSame( $plugins, $plugins->with( 'board_view', false ), 'a flag for the board view' );
		self::assertSame( $plugins, $plugins->with( 'guide', '2d' ), 'a board view for a flag' );
		self::assertSame( $plugins, $plugins->with( 'unknown', false ), 'a key that is no switch' );
		self::assertSame( $plugins->toArray(), ShopSwitches::read( array( 'switch_defaults' => $plugins->with( 'picks', false )->with( 'picks', true )->toArray() ) )->toArray(), 'stored as read' );
	}

	/**
	 * The cascade's truth table: the kit's own on, off or Shop default, by the shop's on, off or none set.
	 *
	 * @return iterable<string, array{string, bool|null, bool}>
	 */
	public static function cascade(): iterable {
		foreach ( array( 'on' => true, 'off' => false ) as $own => $value ) {
			foreach ( array( 'on' => true, 'off' => false, 'none set' => null ) as $shop => $default ) {
				yield "the kit's own {$own}, the shop {$shop}" => array( $own, $default, $value );
			}
		}
		yield 'Shop default, the shop on' => array( 'shop', true, true );
		yield 'Shop default, the shop off' => array( 'shop', false, false );
		yield "Shop default, the shop none set: the plugin's" => array( 'shop', null, true );
	}

	#[DataProvider( 'cascade' )]
	public function test_the_cascade( string $kit, ?bool $shop, bool $expected ): void {
		foreach ( self::SWITCHES as $key ) {
			if ( 'board_view' === $key ) {
				continue;
			}
			$document = array( 'schema_version' => 1 );
			if ( 'shop' === $kit ) {
				$document['shop_switches'] = array( $key );
				$document[ $key ]          = ! $expected;
			} else {
				$document[ $key ] = 'on' === $kit;
			}
			$settings = null === $shop ? array() : array( 'switch_defaults' => array( $key => $shop ) );
			self::assertSame( $expected, ShopSwitches::read( $settings )->applied( $document )[ $key ], $key );
		}
	}

	public function test_the_board_views_cascade_writes_the_3d_switch_beside_it(): void {
		foreach ( array( '2d' => false, '3d' => true, 'both' => true ) as $view => $three ) {
			$applied = ShopSwitches::read( array( 'switch_defaults' => array( 'board_view' => $view ) ) )->applied(
				array(
					'schema_version' => 1,
					'shop_switches'  => array( 'board_view' ),
					'board_view'     => 'both',
					'view_3d'        => true,
				)
			);
			self::assertSame( array( $view, $three ), array( $applied['board_view'], $applied['view_3d'] ), $view );
			self::assertSame( $view, KitSettings::fromDocument( $applied )->board->value, $view . ', as the kit reads it' );
		}
		$own = array(
			'schema_version' => 1,
			'board_view'     => '3d',
			'view_3d'        => true,
		);
		self::assertSame( $own, ShopSwitches::read( array( 'switch_defaults' => array( 'board_view' => '2d' ) ) )->applied( $own ), "the kit's own view is kept" );
	}

	public function test_only_the_switches_a_kit_names_follow_the_shop(): void {
		self::assertSame( array(), ShopSwitches::follows( array( 'schema_version' => 1 ) ), 'a kit saved before 1.10.0' );
		self::assertSame( array(), ShopSwitches::follows( array( 'shop_switches' => 'guide' ) ), 'a list that is none' );
		self::assertSame( array( 'guide', 'board_view', 'own_graphic' ), ShopSwitches::follows( array( 'shop_switches' => array( 'own_graphic', 'nope', 'guide', 'board_view', 'view_3d', 3, array( 'picks' ) ) ) ), "in the switches' order, the unknown and what is no key passed over" );
		$document = array(
			'schema_version' => 1,
			'shop_switches'  => array( 'guide', 'nope' ),
			'guide'          => true,
			'picks'          => true,
			'nope'           => true,
		);
		$applied  = ShopSwitches::read( array( 'switch_defaults' => array( 'guide' => false, 'picks' => false ) ) )->applied( $document );
		self::assertSame( array_replace( $document, array( 'guide' => false ) ), $applied, 'picks is the kit\'s own; the unknown key is left' );
	}

	public function test_a_new_kit_follows_the_shop_on_every_switch(): void {
		$fresh = ShopSwitches::read( array( 'switch_defaults' => array( 'guide' => false, 'board_view' => '2d' ) ) )->fresh();
		self::assertSame( 1, $fresh['schema_version'] );
		self::assertSame( self::SWITCHES, $fresh['shop_switches'] );
		self::assertFalse( $fresh['guide'] );
		self::assertSame( array( '2d', false ), array( $fresh['board_view'], $fresh['view_3d'] ) );
		$plugins = ShopSwitches::read( null )->fresh();
		self::assertTrue( $plugins['own_graphic'], 'Your own graphic is on for a new kit (D-2495)' );
		$read = KitSettings::fromDocument( $plugins );
		self::assertSame( array( 'both', true, true ), array( $read->board->value, $read->view3d, $read->guided ), 'as the kit reads it' );
	}

	/**
	 * What a kit saved before 1.10.0 reads, by each switch, from a document that leaves it out.
	 *
	 * @return iterable<string, array{string, bool|string}>
	 */
	public static function leftOut(): iterable {
		foreach ( self::SWITCHES as $key ) {
			yield $key => array( $key, match ( $key ) {
				'board_view'  => '2d',
				'own_graphic' => false,
				default       => true,
			} );
		}
	}

	#[DataProvider( 'leftOut' )]
	public function test_a_kit_saved_before_1_10_0_keeps_each_switch_as_it_reads_left_out( string $key, bool|string $expected ): void {
		foreach ( array( 'no settings' => null, 'settings without it' => array( 'schema_version' => 1 ) ) as $case => $document ) {
			$owned = ShopSwitches::owned( $document );
			self::assertSame( $expected, $owned[ $key ], $case );
			self::assertSame( array(), $owned['shop_switches'], $case . ': none follows the shop' );
			self::assertEquals( KitSettings::fromDocument( $document ), KitSettings::fromDocument( $owned ), $case . ': read as before' );
		}
	}

	#[DataProvider( 'leftOut' )]
	public function test_a_kit_saved_before_1_10_0_keeps_each_switch_it_set( string $key, bool|string $left ): void {
		$set      = is_bool( $left ) ? ! $left : '3d';
		$document = array( 'schema_version' => 1 );
		$document = ShopSwitches::set( $document, $key, $set );
		$owned    = ShopSwitches::owned( $document );
		self::assertSame( $set, $owned[ $key ] );
		self::assertEquals( KitSettings::fromDocument( $document ), KitSettings::fromDocument( $owned ), 'read as before' );
		self::assertSame( $owned, ShopSwitches::owned( $owned ), 'run again, it changes nothing' );
		self::assertSame( $owned, ShopSwitches::read( null )->with( $key, $left )->applied( $owned ), 'and no shop default reaches it' );
	}

	public function test_a_kit_saved_before_1_10_0_keeps_what_1_9_0_reads_of_the_board_and_the_close_up(): void {
		$owned = ShopSwitches::owned(
			array(
				'schema_version' => 1,
				'board_view'     => '3d',
				'view_3d'        => false,
				'view_top'       => false,
				'own_graphic'    => 'yes',
			)
		);
		self::assertSame( array( '2d', false ), array( $owned['board_view'], $owned['view_3d'] ), 'view_3d wins where the two disagree (D-690)' );
		self::assertTrue( $owned['view_graphic'] );
		self::assertFalse( $owned['view_top'], 'a control that is no switch is kept' );
		self::assertFalse( $owned['own_graphic'], 'only true is on' );
	}

	public function test_a_document_1_9_0_refuses_is_refused(): void {
		$this->expectException( InvalidDocument::class );
		ShopSwitches::owned( array( 'schema_version' => 2 ) );
	}
}
