<?php
/**
 * The kits' switches that follow the shop's defaults, on real WordPress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Admin\SettingsPage;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\KitSwitchesMigration;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * D-2492: a switch the kit says follows the shop reads the shop's default wherever the kit is read, and is written with
 * it, so 1.9.0 after a rollback reads what the shop set; the update writes every kit's switches as its own.
 */
final class ShopSwitchesTest extends IntegrationTestCase {

	public function tear_down(): void {
		unset( $_POST['cbuild_terms'], $_POST['cbuild_order'], $_REQUEST['_wpnonce'] );
		$settings = get_option( Options::SETTINGS, array() );
		if ( is_array( $settings ) ) {
			unset( $settings['switch_defaults'], $settings['graphic_white'], $settings['graphic_print_type'] );
			update_option( Options::SETTINGS, $settings );
		}
		parent::tear_down();
	}

	/**
	 * Set the shop's defaults.
	 *
	 * @param array<string, bool|string> $defaults The defaults, by switch.
	 */
	private static function shop( array $defaults ): void {
		$settings                    = get_option( Options::SETTINGS, array() );
		$settings                    = is_array( $settings ) ? $settings : array();
		$settings['switch_defaults'] = $defaults;
		update_option( Options::SETTINGS, $settings );
	}

	/**
	 * The kit's settings document as stored, undecoded by the plugin.
	 *
	 * @param KitProduct $kit The kit.
	 * @return array<string, mixed>
	 */
	private static function stored( KitProduct $kit ): array {
		$raw = get_post_meta( $kit->get_id(), Options::META_KIT_SETTINGS, true );
		self::assertIsString( $raw );
		$decoded = json_decode( $raw, true );
		self::assertIsArray( $decoded );
		return $decoded;
	}

	public function test_a_switch_that_follows_the_shop_reads_and_is_written_with_its_default(): void {
		self::shop( array( 'guide' => false, 'board_view' => '3d' ) );
		$kit = KitFactory::kit(
			'Following kit',
			array(
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'shop_switches'  => array( 'guide', 'board_view' ),
					'guide'          => true,
					'picks'          => false,
				),
			)
		);
		self::assertSame( array( false, '3d', true ), array( self::stored( $kit )['guide'], self::stored( $kit )['board_view'], self::stored( $kit )['view_3d'] ), 'written with the shop\'s values, so 1.9.0 reads them' );

		self::shop( array( 'guide' => true, 'board_view' => '2d', 'picks' => true ) );
		$read = ( new KitProduct( $kit->get_id() ) )->document( Options::META_KIT_SETTINGS ) ?? array();
		self::assertSame( array( true, '2d', false, false ), array( $read['guide'], $read['board_view'], $read['view_3d'], $read['picks'] ), 'read with the shop\'s values as they are now; picks is the kit\'s own' );
		$built = $this->service( Kits::class )->kit( $kit->get_id() );
		self::assertNotNull( $built );
		self::assertTrue( $built->settings->guided, 'the builder reads it' );
		self::assertFalse( $built->settings->view3d );
		self::assertFalse( $built->settings->cardPicks );
	}

	// The release audit's ALL-S-21 (D-2900): 1.10.0's schema is fixed at its tag, and a new kit lists every switch, so
	// the release that adds a thirteenth writes a list this one must read after a rollback. The name it does not know
	// is passed over, and the rest of the list still follows the shop.
	public function test_a_kit_whose_list_names_a_later_releases_switch_is_read_and_the_name_passed_over(): void {
		self::shop( array( 'guide' => false ) );
		$later = 'a_later_switch';
		$kit   = KitFactory::kit(
			'Kit of a later release',
			array(
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'shop_switches'  => array( ...ShopSwitches::SWITCHES, $later ),
					$later           => 'sideways',
					'guide'          => true,
				),
			)
		);
		self::assertContains( $later, self::stored( $kit )['shop_switches'], 'stored as the later release wrote it' );
		self::assertNull( $this->service( DocumentSchemas::class )->refusal( 'settings', self::stored( $kit ) ), 'the schema lets the later name through' );
		$built = $this->service( Kits::class )->kit( $kit->get_id() );
		self::assertNotNull( $built, 'the kit is read' );
		self::assertFalse( $built->settings->guided, 'and the switches it knows still follow the shop' );
		self::assertSame( ShopSwitches::SWITCHES, ShopSwitches::follows( self::stored( $kit ) ), 'the later name is passed over' );
		self::assertNotContains( $kit->get_id(), array_keys( $this->service( ShopDefaults::class )->overriding() ), 'and the kit sets nothing of its own' );
	}

	// ALL-S-21's other half (D-2900): a board view, a white or a print file's type a later release adds is in the
	// option after a rollback, and `SettingsOption::write()` checks the whole option, so the settings page's save must
	// not be refused for it. Each is kept as stored and read as this release's default.
	public function test_the_shops_settings_save_with_a_later_releases_choices_in_the_option(): void {
		self::shop( array( 'board_view' => 'exploded', 'guide' => false ) );
		$settings = get_option( Options::SETTINGS, array() );
		self::assertIsArray( $settings );
		update_option( Options::SETTINGS, array( 'graphic_white' => 'clear', 'graphic_print_type' => 'tiff' ) + $settings );

		$shop = $this->service( ShopSettings::class );
		$shop->save( $shop->attributeMapping(), $shop->sourceOrder() );

		$stored = get_option( Options::SETTINGS );
		self::assertIsArray( $stored );
		self::assertSame( array( 'exploded', 'clear', 'tiff' ), array( $stored['switch_defaults']['board_view'] ?? null, $stored['graphic_white'] ?? null, $stored['graphic_print_type'] ?? null ), 'kept as the later release stored them' );
		$switches = $this->service( ShopDefaults::class )->switches();
		self::assertSame( array( 'both', false ), array( $switches->value( 'board_view' ), $switches->value( 'guide' ) ), 'the board\'s view reads as the plugin\'s, the rest as stored' );
		$print = PrintSettings::read( $stored );
		self::assertSame( array( 'wood', 'png' ), array( $print->values['graphic_white'], $print->values['graphic_print_type'] ), 'and each choice as its default' );
	}

	public function test_the_update_writes_each_kits_switches_as_its_own_and_1_9_0_reads_them_as_before(): void {
		$plain  = KitFactory::kit( 'Kit with no settings' );
		$custom = KitFactory::kit(
			'Kit with its own',
			array(
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'view_3d'        => true,
					'ratings'        => false,
				),
			)
		);
		$before = array(
			$plain->get_id()  => KitSettings::fromDocument( null ),
			$custom->get_id() => KitSettings::fromDocument( self::stored( $custom ) ),
		);
		self::shop( array_fill_keys( array( 'guide', 'ratings', 'own_graphic', 'save_build' ), false ) + array( 'board_view' => '3d' ) );
		$migration = $this->service( KitSwitchesMigration::class );
		self::assertInstanceOf( KitSwitchesMigration::class, $migration );
		$migration->run( Cursor::start() );
		foreach ( array( $plain, $custom ) as $kit ) {
			$stored = self::stored( $kit );
			self::assertSame( array(), $stored['shop_switches'], $kit->get_name() );
			self::assertFalse( $stored['own_graphic'], $kit->get_name() . ': Your own graphic off (D-2495)' );
			self::assertEquals( $before[ $kit->get_id() ], KitSettings::fromDocument( $stored ), $kit->get_name() . ': as 1.9.0 reads it, no shop default reached it' );
			self::assertEquals( $before[ $kit->get_id() ], $this->service( Kits::class )->kit( $kit->get_id() )?->settings, $kit->get_name() . ': as this release reads it' );
		}
		self::assertSame( array( true, 'both' ), array( self::stored( $custom )['guide'], self::stored( $custom )['board_view'] ) );
	}

	/**
	 * An update from a release before 1.9.0 is made deactivated, and activation runs the migrations in a request where
	 * the plugin's hooks never ran: WooCommerce loads a kit as a simple product. A save of that product typed each kit
	 * "simple", and the shop lost every kit (1.10.0's release update from 1.0.0, D-3123). The migration writes the
	 * documents alone.
	 */
	public function test_the_update_run_where_woocommerce_loads_a_kit_as_a_simple_product_leaves_it_a_kit(): void {
		$kit = KitFactory::kit(
			'Kit 1.0.0 saved',
			array(
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'ratings'        => false,
				),
			)
		);
		$id  = $kit->get_id();
		global $wp_filter;
		$mapped = $wp_filter['woocommerce_product_class'] ?? null;
		unset( $wp_filter['woocommerce_product_class'] );
		wp_cache_flush();
		try {
			self::assertInstanceOf( \WC_Product_Simple::class, wc_get_product( $id ), 'as activation loads it' );
			$migration = $this->service( KitSwitchesMigration::class );
			self::assertInstanceOf( KitSwitchesMigration::class, $migration );
			$migration->run( Cursor::start() );
		} finally {
			if ( null !== $mapped ) {
				$wp_filter['woocommerce_product_class'] = $mapped; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The test puts back the hook it took away.
			}
			wp_cache_flush();
		}
		self::assertSame( array( Options::PRODUCT_TYPE_KIT ), wp_get_object_terms( $id, 'product_type', array( 'fields' => 'names' ) ), 'still a kit' );
		$product = wc_get_product( $id );
		self::assertInstanceOf( KitProduct::class, $product );
		self::assertSame( array(), self::stored( $product )['shop_switches'], 'its switches written as its own' );
		self::assertNotNull( $this->service( Kits::class )->kit( $id ), 'and read as a kit' );
	}

	public function test_the_settings_screen_saves_the_shops_defaults_and_writes_them_into_each_kit_that_follows_them(): void {
		$follows = KitFactory::kit(
			'Following kit',
			array(
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'shop_switches'  => array( 'guide', 'board_view' ),
				),
			)
		);
		$own     = KitFactory::kit(
			'Kit with its own',
			array(
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'shop_switches'  => array( 'picks' ),
					'guide'          => true,
				),
			)
		);
		$before  = get_post_meta( $own->get_id(), Options::META_KIT_SETTINGS, true );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$_POST['cbuild_order']  = array( 'table', 'field', 'attribute' );
		$_POST['cbuild_terms']  = wp_slash(
			array(
				'discount'          => '0',
				'coupons'           => 'parts',
				'rate'              => '60',
				'header'            => '',
				'default_on'        => '',
				'fee'               => '0',
				'lead_time'         => '',
				'returns_notice'    => '',
				'switch_guide'      => '0',
				'switch_board_view' => '2d',
				'switch_ratings'    => '0',
			)
		);
		$_REQUEST['_wpnonce']   = wp_create_nonce( 'woocommerce-settings' );
		$page                   = new SettingsPage( $this->service( ShopSettings::class ), $this->service( SettingsEditor::class ) );
		$page->save();

		$stored = get_option( Options::SETTINGS );
		self::assertIsArray( $stored );
		self::assertSame( ShopSwitches::read( null )->with( 'guide', false )->with( 'board_view', '2d' )->with( 'ratings', false )->toArray(), $stored['switch_defaults'] ?? null );
		self::assertSame( array( false, '2d', false ), array( self::stored( $follows )['guide'], self::stored( $follows )['board_view'], self::stored( $follows )['view_3d'] ), 'written into the kit that follows them, for 1.9.0 after a rollback' );
		self::assertSame( $before, get_post_meta( $own->get_id(), Options::META_KIT_SETTINGS, true ), 'a kit whose switches are its own is not written' );
	}

	public function test_the_settings_screen_lists_each_kit_that_sets_its_own_with_a_link_to_its_build_tab(): void {
		KitFactory::kit( 'Following kit', array( Options::META_KIT_SETTINGS => ShopSwitches::read( null )->fresh() ) );
		$own   = KitFactory::kit( 'Kit & its own', array( Options::META_KIT_SETTINGS => array( 'shop_switches' => array_values( array_diff( ShopSwitches::SWITCHES, array( 'guide', 'ar' ) ) ) ) ) );
		$fresh = KitFactory::kit( 'New kit', array( Options::META_KIT_SLOTS => null ) );
		$port  = $this->service( ShopDefaults::class );
		self::assertInstanceOf( ShopDefaults::class, $port );
		$kits = $port->overriding();
		self::assertSame( array( $own->get_id() ), array_keys( $kits ), 'not the kit that follows every one, nor the one never set up (' . $fresh->get_id() . ')' );
		self::assertSame( array( 'guide', 'ar' ), $kits[ $own->get_id() ]['own'] );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$page = ( new SettingsPage( $this->service( ShopSettings::class ), $this->service( SettingsEditor::class ) ) )->withSwitches( $port );
		ob_start();
		$page->output();
		$html = (string) ob_get_clean();
		self::assertStringContainsString( '<h2 id="cbuild-kits-own-title">Kits that set their own features</h2>', $html );
		$link = '<a href="' . esc_url( get_edit_post_link( $own->get_id(), 'raw' ) . '#cbuild-kit-settings-guide' ) . '">Kit &amp; its own</a>';
		self::assertStringContainsString( $link . ': Help me choose and See it at real size', $html );
		// The 1.10.0 audit's UX-8 (D-2923): the colon is the translator's, as French sets a space before it.
		$french = static fn( string $said, string $text, string $context ): string => '%1$s: %2$s' === $text && 'a kit and the features it sets itself' === $context ? '%1$s : %2$s' : $said;
		add_filter( 'gettext_with_context_creative-skateboard-builder', $french, 10, 3 );
		ob_start();
		$page->output();
		$html = (string) ob_get_clean();
		remove_filter( 'gettext_with_context_creative-skateboard-builder', $french, 10 );
		self::assertStringContainsString( $link . ' : Help me choose and See it at real size', $html );
		self::assertMatchesRegularExpression( '/<input[^>]*id="cbuild-terms-switch_guide"|<select[^>]*id="cbuild-terms-switch_guide"/', $html, 'the card draws each default' );
	}
}
