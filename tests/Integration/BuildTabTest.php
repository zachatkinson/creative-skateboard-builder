<?php
/**
 * The kit's Build tab, on real WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Service\UnsavedTypes;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Admin\BuildTabHooks;
use CreativeBranding\SkateboardBuilder\Admin\PartlySaved;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\FormDescription;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments as StoredDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

/**
 * Spec, Admin, The kit's Build tab: a product data tab on kit products, saved through the product's own CRUD by who
 * may manage the shop; each setting checked, one that fails not saved while the rest are, and a notice for each
 * problem with a link to its field. Roadmap, milestone 4: "The Build tab with schema validation and up to six
 * presets". Audit, Security and Accessibility.
 */
final class BuildTabTest extends IntegrationTestCase {

	public function set_up(): void {
		parent::set_up();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-meta-boxes.php';
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
	}

	public function tear_down(): void {
		unset( $_POST[ BuildTab::FIELD ], $GLOBALS['product_object'] );
		remove_all_filters( 'redirect_post_location' );
		remove_all_filters( 'post_updated_messages' );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		delete_option( 'woocommerce_price_decimal_sep' );
		parent::tear_down();
	}

	private function hooks(): BuildTabHooks {
		$tab = ( new BuildTab( $this->service( KitEditor::class ), $this->service( ShopSettings::class ) ) )->withPlace( $this->service( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class ) );
		return new BuildTabHooks( static fn(): BuildTab => $tab );
	}

	/**
	 * The choice a switch's list holds on the page with no script, from 1.10.0 (D-2543): `shop`, `1` or `0`, or the
	 * board's view; null where the page drew no list for it.
	 *
	 * @param string $panel The panel.
	 * @param string $key   The switch's key.
	 */
	private static function chosen( string $panel, string $key ): ?string {
		$drawn = FormDescription::without( $panel );
		if ( 1 !== preg_match( '#<select[^>]*id="cbuild-kit-settings-' . $key . '"[^>]*name="cbuild_kit\[settings\]\[' . $key . '\]".*?</select>#s', $drawn, $select ) ) {
			return null;
		}
		return 1 === preg_match( '#<option value="([^"]*)"\s+selected#', $select[0], $value ) ? $value[1] : null;
	}

	/**
	 * The tab's panel as drawn for this product.
	 *
	 * @param \WC_Product $product The product on the screen.
	 */
	private function panel( \WC_Product $product ): string {
		// As a later request: nothing of the product in memory. Not a flush of the whole cache, which on a site with a
		// persistent one would take what the person typed with it.
		clean_post_cache( $product->get_id() );
		$GLOBALS['product_object'] = wc_get_product( $product->get_id() );
		ob_start();
		$this->hooks()->panel();
		return (string) ob_get_clean();
	}

	/**
	 * The tab's fields as a browser sends the fixtures' kit, with these in place of its sections.
	 *
	 * @param array<string, mixed> $over Sections to send in place of the fixtures'.
	 * @return array<string, mixed>
	 */
	private static function form( array $over = array() ): array {
		$slots = array();
		foreach ( KitDocuments::slots()['slots'] as $slot ) {
			$slots[] = array(
				'key'   => $slot['key'],
				'label' => $slot['label'],
				'units' => (string) $slot['units'],
			) + ( $slot['required'] ? array( 'required' => '1' ) : array() );
		}
		$on = array( 'enabled' => '1' );
		return $over + array(
			'slots'    => $slots,
			'rules'    => array(
				'r1' => $on + array(
					'range_tolerance' => '0',
					'axle_fit'        => '0.25',
					'axle_warn'       => '0.5',
				),
				'r2' => $on,
				'r3' => $on + array(
					'limits' => array(
						'low'  => '53',
						'mid'  => '56',
						'high' => '56',
					),
					'risers' => array(
						array(
							'over'  => '2',
							'riser' => '1/4',
						),
						array(
							'over'  => '6',
							'riser' => '0.5',
						),
						array(
							'over'  => '',
							'riser' => '',
						),
					),
				),
				'r4' => $on,
				'r5' => $on,
				'r6' => $on + array( 'check_length' => '1' ),
			),
			'presets'  => array(
				array(
					'name'        => '',
					'description' => '',
				),
			),
			'assembly' => array(
				'default_on'     => '1',
				'fee'            => '0',
				'lead_time'      => '',
				'returns_notice' => '',
			),
			'picture'  => array(
				'layers'    => array(
					'deck'   => '1',
					'grip'   => '2',
					'trucks' => '3',
					'wheels' => '4',
				),
				'wheelbase' => '',
			),
			'layout'   => array(
				'stage_side'   => 'left',
				'board_size'   => 'large',
				'search'       => 'creative_search',
				// Ticked, as the tab shows it on a kit saved before 1.1.0 (#104).
				'show_presets' => '1',
			),
			// The settings from 1.2.0, in a document of their own (D-354).
			'settings' => array(
				// Ticked, as the tab shows it on a kit saved before 1.2.0 (#115).
				'start_button' => '1',
				// The kit's own page, as the tab shows it on a kit saved before 1.2.0 (#113).
				'builder_page' => '',
				// Empty, as the tab shows it on a kit saved before 1.2.0 (#142).
				'lead_days'    => '',
			),
		);
	}

	/**
	 * Send the tab as the browser does and let WooCommerce's hook save it, then write the product.
	 *
	 * @param \WC_Product          $product The product being saved.
	 * @param array<string, mixed> $sent    The tab's fields.
	 * @param bool                 $whole   Whether the panel's last field arrived.
	 */
	private function send( \WC_Product $product, array $sent, bool $whole = true ): void {
		$_POST[ BuildTab::FIELD ] = wp_slash( $whole ? $sent + array( BuildTab::END => '1' ) : $sent );
		$this->hooks()->save( $product );
		$product->save();
	}

	/**
	 * The kit's documents as a later request reads them, by meta key.
	 *
	 * @param int $id The kit's ID.
	 * @return array<string, array<string, mixed>|null>
	 */
	private static function stored( int $id ): array {
		clean_post_cache( $id );
		$kit = wc_get_product( $id );
		self::assertInstanceOf( KitProduct::class, $kit );
		return $kit->documents();
	}

	/**
	 * The notices WooCommerce will print after the save.
	 *
	 * @return list<string>
	 */
	private static function notices(): array {
		return array_values( \WC_Admin_Meta_Boxes::$meta_box_errors );
	}

	/**
	 * The kit's settings document as the database holds it, the shop's values not put in: what 1.9.0 reads after a
	 * rollback.
	 *
	 * @param int $id The kit's ID.
	 * @return array<string, mixed>
	 */
	private static function written( int $id ): array {
		clean_post_cache( $id );
		$document = json_decode( (string) get_post_meta( $id, Options::META_KIT_SETTINGS, true ), true );
		self::assertIsArray( $document );
		return $document;
	}

	// The release audit's ALL-A-1 and ALL-T-12 (D-2902): the tab's save put the settings on the product past the
	// shop's values, so a switch saved as Shop default kept the kit's own value in the database, where 1.9.0 reads it
	// after a rollback (D-2541), and the tab's own cards read that stale value while the list said Shop default. No
	// test posted `shop`, and none posted Your own graphic at all.
	public function test_a_switch_saved_as_shop_default_is_written_and_drawn_with_the_shops_value(): void {
		$this->signedInAs( 'shop_manager' );
		$defaults = $this->service( ShopDefaults::class );
		$kit      = KitFactory::kit(
			'Kit with its own',
			array(
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'board_view'     => 'both',
					'view_3d'        => true,
					'tricks'         => false,
				),
			)
		);
		$graphic  = fn (): bool => GraphicSwitch::on( ( new KitProduct( $kit->get_id() ) )->document( Options::META_KIT_SETTINGS ) ?? array() );
		$hidden   = '#<p class="form-field" hidden>(?:(?!</p>).)*id="cbuild-kit-settings-trick_ollie"#s';
		self::assertMatchesRegularExpression( $hidden, $this->panel( $kit ), 'the kit\'s own Trick buttons are off, so each trick is drawn hidden' );

		// Your own graphic, as the kit's own: on, then off.
		$sent                            = self::form();
		$sent['settings']['own_graphic'] = '1';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( array( true, true ), array( self::written( $kit->get_id() )['own_graphic'] ?? null, $graphic() ), 'on, stored and read' );
		self::assertSame( '1', self::chosen( $this->panel( $kit ), 'own_graphic' ) );
		$sent['settings']['own_graphic'] = '0';
		$this->send( $kit, $sent );
		self::assertSame( array( false, false ), array( self::written( $kit->get_id() )['own_graphic'] ?? null, $graphic() ), 'off, stored and read' );
		self::assertSame( '0', self::chosen( $this->panel( $kit ), 'own_graphic' ) );

		// Both as Shop default, the shop's defaults the plugin's: each on.
		$sent['settings']['own_graphic'] = 'shop';
		$sent['settings']['tricks']      = 'shop';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		$written = self::written( $kit->get_id() );
		self::assertSame( array( 'tricks', 'own_graphic' ), $written['shop_switches'] ?? null, 'both follow the shop' );
		self::assertSame( array( true, true ), array( $written['own_graphic'] ?? null, $written['tricks'] ?? null ), 'written with the shop\'s values, which 1.9.0 reads after a rollback (D-2541)' );
		self::assertTrue( KitSettings::fromDocument( $written )->tricks, 'as 1.9.0 reads it' );
		self::assertTrue( $graphic(), 'and this release reads the shop\'s' );
		$panel = $this->panel( $kit );
		self::assertSame( array( 'shop', 'shop' ), array( self::chosen( $panel, 'own_graphic' ), self::chosen( $panel, 'tricks' ) ) );
		self::assertDoesNotMatchRegularExpression( $hidden, $panel, 'the shop\'s Trick buttons are on, so each trick is drawn' );

		// The shop turns both off: each kit that follows is written with the new values, and reads them.
		$defaults->save( $defaults->switches()->with( 'own_graphic', false )->with( 'tricks', false ) );
		$written = self::written( $kit->get_id() );
		self::assertSame( array( false, false ), array( $written['own_graphic'] ?? null, $written['tricks'] ?? null ), 'written again by the shop\'s save' );
		self::assertFalse( $graphic(), 'the kit reads the shop\'s value after the shop\'s default changes' );
		self::assertMatchesRegularExpression( $hidden, $this->panel( $kit ), 'and the tab draws each trick hidden again' );

		// A default changed past the settings page, as an import of the option would: the tab still reads the shop's.
		$option = get_option( Options::SETTINGS, array() );
		self::assertIsArray( $option );
		update_option( Options::SETTINGS, array( 'switch_defaults' => array( 'tricks' => true ) ) + $option );
		self::assertFalse( self::written( $kit->get_id() )['tricks'] ?? null, 'the kit was not written' );
		self::assertDoesNotMatchRegularExpression( $hidden, $this->panel( $kit ), 'and the tab draws each trick, as the builder shows them' );

		// A save that sends neither switch keeps both on the list, and writes the shop's values as they are now.
		// The product is read again, as the request that saves it reads it: the shop's save wrote it through another.
		unset( $sent['settings']['own_graphic'], $sent['settings']['tricks'] );
		clean_post_cache( $kit->get_id() );
		$again = wc_get_product( $kit->get_id() );
		self::assertInstanceOf( KitProduct::class, $again );
		$this->send( $again, $sent );
		$written = self::written( $kit->get_id() );
		self::assertSame( array( 'tricks', 'own_graphic' ), $written['shop_switches'] ?? null );
		self::assertSame( array( true, true ), array( $written['own_graphic'] ?? null, $written['tricks'] ?? null ), 'own_graphic left out of the option is the plugin\'s, on' );
	}

	public function test_the_tab_is_on_the_product_data_box_and_shows_on_kits_alone(): void {
		$this->signedInAs( 'shop_manager' );
		$this->hooks()->register();
		$tabs = apply_filters( 'woocommerce_product_data_tabs', array() );
		self::assertSame( 'Build', $tabs[ BuildTab::PANEL ]['label'] );
		self::assertSame( 'cbuild_build', $tabs[ BuildTab::PANEL ]['target'] );
		self::assertSame( array( 'show_if_cbuild_kit' ), $tabs[ BuildTab::PANEL ]['class'] );
		self::assertSame( 'not tabs', apply_filters( 'woocommerce_product_data_tabs', 'not tabs' ), 'what is not a list of tabs is left alone' );
		self::assertNotFalse( has_action( 'woocommerce_product_data_panels' ) );
		self::assertNotFalse( has_action( 'woocommerce_admin_process_product_object' ) );
	}

	public function test_a_product_that_is_not_a_kit_gets_no_fields_so_its_form_grows_by_nothing(): void {
		$this->signedInAs( 'shop_manager' );
		$simple = new \WC_Product_Simple();
		$simple->set_name( 'Deck' );
		$simple->save();

		$panel = $this->panel( $simple );
		self::assertStringContainsString( 'id="cbuild_build"', $panel );
		self::assertStringContainsString( 'Save the product as a Builder kit', $panel );
		self::assertStringNotContainsString( 'name="', $panel, 'issue #23: no field of the tab is in another product\'s form' );

		// And fields sent for one are not read.
		$this->send( $simple, self::form() );
		self::assertSame( '', get_post_meta( $simple->get_id(), Options::META_KIT_SLOTS, true ) );
		self::assertSame( array(), self::notices() );
	}

	public function test_a_new_kit_starts_from_the_seven_parts_of_a_complete_and_the_seeded_rules(): void {
		$this->signedInAs( 'shop_manager' );
		$kit = new KitProduct();
		$kit->set_name( 'New kit' );
		$kit->save();

		$panel = $this->panel( $kit );
		foreach ( array( 'Deck', 'Trucks', 'Wheels', 'Risers', 'Bearings', 'Hardware', 'Grip tape' ) as $at => $label ) {
			self::assertStringContainsString( 'id="cbuild-kit-slots-' . $at . '-label"', $panel );
			self::assertMatchesRegularExpression( '/name="cbuild_kit\[slots\]\[' . $at . '\]\[label\]"\s+value="' . $label . '"/', $panel );
		}
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[slots\]\[2\]\[units\]"\s+value="4"/', $panel, 'four wheels' );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[rules\]\[r1\]\[axle_fit\]"\s+value="0\.25"/', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[rules\]\[r3\]\[risers\]\[1\]\[riser\]"\s+value="0\.5"/', $panel );
		self::assertSame( 6, preg_match_all( '/<legend id="[^"]+">Preset /', $panel ), 'up to six presets' );
		// The walkthrough of M15, finding 15: the empty row is the way to add a slot, not a slot waiting to be saved, so it
		// says so and has no Move buttons: it stays last, and the slots' count and moves leave it out (D-774).
		self::assertMatchesRegularExpression( '/<fieldset id="cbuild-kit-slots-7" class="cbuild-kit-group cbuild-kit-slot">\s*<legend id="[^"]+" class="screen-reader-text">Add a slot<\/legend>/', $panel );
		self::assertStringNotContainsString( 'id="cbuild-kit-slots-7-up"', $panel );
		// Named by what they hold, not R7 and R8 (D-609).
		self::assertStringContainsString( '>Quantities</legend>', $panel );
		self::assertStringContainsString( '>Wheelbase and deck length</legend>', $panel );
		self::assertStringNotContainsString( 'aria-invalid', $panel );

		// Sent back as drawn, the kit is one the domain and the schemas take.
		$sent = self::form();
		foreach ( $sent['slots'] as $at => $slot ) {
			// A slot the kit does not hold yet is made by its kind.
			$sent['slots'][ $at ]['kind'] = $slot['key'];
			$sent['slots'][ $at ]['key']  = '';
		}
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		$stored = self::stored( $kit->get_id() );
		self::assertSame( KitDocuments::slots(), $stored[ Options::META_KIT_SLOTS ] );
		self::assertSame( RuleSettings::DEFAULTS, $stored[ Options::META_KIT_RULES ] );
		foreach ( Options::kitDocumentNames() as $name => $key ) {
			self::assertNull( $this->service( DocumentSchemas::class )->refusal( $name, $stored[ $key ] ), $name );
		}
		Kit::fromDocuments( $stored[ Options::META_KIT_SLOTS ], $stored[ Options::META_KIT_RULES ], $stored[ Options::META_KIT_PRESETS ], $stored[ Options::META_KIT_ASSEMBLY ], $stored[ Options::META_KIT_PICTURE ], $stored[ Options::META_KIT_LAYOUT ], $stored[ Options::META_KIT_SETTINGS ] );
	}

	public function test_a_new_kits_assembly_starts_from_the_shops_settings_and_a_kit_that_has_its_own_keeps_it(): void {
		$this->signedInAs( 'shop_manager' );
		$kit = new KitProduct();
		$kit->set_name( 'New kit' );
		$kit->save();
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[assembly\]\[fee\]"\s+value="0"/', $panel, 'a shop that has set nothing: no fee' );
		self::assertDoesNotMatchRegularExpression( '/name="cbuild_kit\[assembly\]\[default_on\]"[^>]*checked/', $panel );

		update_option( 'woocommerce_price_decimal_sep', ',' );
		update_option(
			Options::SETTINGS,
			array(
				'kit_defaults' => array(
					'assembly' => array(
						'schema_version' => 1,
						'default_on'     => true,
						'fee'            => '15.5',
						'lead_time'      => 'Two working days',
						'returns_notice' => 'An assembled board cannot be returned.',
					),
				),
			)
		);
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[assembly\]\[fee\]"\s+value="15,5"/', $panel, 'with the shop\'s separator' );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[assembly\]\[default_on\]"[^>]*checked/', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[assembly\]\[lead_time\]"\s+value="Two working days"/', $panel );
		self::assertStringContainsString( '>An assembled board cannot be returned.</textarea>', $panel );

		// A kit with assembly of its own shows its own, whatever the shop's settings say.
		$own = KitFactory::kit();
		self::assertNotSame( '15.5', KitDocuments::assembly()['fee'] );
		$panel = $this->panel( $own );
		self::assertDoesNotMatchRegularExpression( '/name="cbuild_kit\[assembly\]\[fee\]"\s+value="15,5"/', $panel );
		self::assertStringNotContainsString( 'Two working days', $panel );
		delete_option( Options::SETTINGS );
	}

	public function test_a_shop_manager_saves_each_section_through_the_kits_own_crud(): void {
		$this->signedInAs( 'shop_manager' );
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$kit  = KitFactory::kit();
		$sent = self::form(
			array(
				'assembly' => array(
					'fee'            => '15,50',
					'lead_time'      => 'Ready in 2 days',
					'returns_notice' => "Built boards\ncannot be returned.",
				),
			)
		);
		$sent['slots'][1]['label']             = 'Trucks \\ "pair" <b>bold</b>';
		$sent['slots'][1]['help']              = "Two lines\nof help";
		$sent['rules']['r1']['axle_fit']       = '3/8';
		$sent['rules']['r1']['axle_warn']      = '0,75';
		$sent['rules']['r6']['check_length']   = '';
		$sent['rules']['r2']                   = array();
		$this->send( $kit, $sent );

		self::assertSame( array(), self::notices() );
		$stored = self::stored( $kit->get_id() );
		self::assertSame( 'Trucks \\ "pair" bold', $stored[ Options::META_KIT_SLOTS ]['slots'][1]['label'], 'plain text: a quote and a backslash are kept, markup is not' );
		self::assertSame( "Two lines\nof help", $stored[ Options::META_KIT_SLOTS ]['slots'][1]['help'] );
		self::assertSame( '0.375', $stored[ Options::META_KIT_RULES ]['r1']['axle_fit'], 'a fraction is a measure' );
		self::assertSame( '0.75', $stored[ Options::META_KIT_RULES ]['r1']['axle_warn'], 'and so is the shop\'s decimal comma' );
		self::assertFalse( $stored[ Options::META_KIT_RULES ]['r2']['enabled'], 'a box left empty is off' );
		self::assertFalse( $stored[ Options::META_KIT_RULES ]['r6']['check_length'] );
		self::assertSame(
			array(
				'schema_version' => 1,
				'default_on'     => false,
				'fee'            => '15.50',
				'lead_time'      => 'Ready in 2 days',
				'returns_notice' => "Built boards\ncannot be returned.",
			),
			$stored[ Options::META_KIT_ASSEMBLY ]
		);
		self::assertSame( '15.50', wc_get_product( $kit->get_id() )->get_price(), 'the fee is the kit\'s price' );

		// Drawn again, each field shows what is stored, escaped, with the shop's separator.
		$panel = $this->panel( $kit );
		self::assertStringContainsString( 'value="Trucks \\ &quot;pair&quot; bold"', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[rules\]\[r1\]\[axle_fit\]"\s+value="0,375"/', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[assembly\]\[fee\]"\s+value="15,5"/', $panel );
		self::assertStringContainsString( "Built boards\ncannot be returned.</textarea>", $panel );
		self::assertStringNotContainsString( 'name="cbuild_kit[slots][1][kind]"', $panel, 'a saved slot keeps its key' );
		self::assertStringContainsString( 'name="cbuild_kit[slots][7][kind]"', $panel, 'the new slot\'s row asks its kind' );
	}

	public function test_only_who_may_manage_the_shop_saves_a_kit(): void {
		$kit    = KitFactory::kit();
		$before = self::stored( $kit->get_id() );
		$sent   = self::form( array( 'assembly' => array( 'fee' => '99' ) ) );

		// May edit products, and may not manage the shop.
		$user = new \WP_User( $this->signedInAs( 'author' ) );
		$user->add_cap( 'edit_products' );
		$user->add_cap( 'edit_others_products' );
		$this->send( $kit, $sent );
		self::assertSame( $before, self::stored( $kit->get_id() ) );

		wp_set_current_user( 0 );
		$this->send( $kit, $sent );
		self::assertSame( $before, self::stored( $kit->get_id() ) );

		$this->signedInAs( 'shop_manager' );
		// What is not a product, and a tab that was not sent, change nothing.
		$this->hooks()->save( 'not a product' );
		unset( $_POST[ BuildTab::FIELD ] );
		$this->hooks()->save( $kit );
		$kit->save();
		self::assertSame( $before, self::stored( $kit->get_id() ) );

		$this->send( $kit, $sent );
		self::assertSame( '99', self::stored( $kit->get_id() )[ Options::META_KIT_ASSEMBLY ]['fee'] );
	}

	// The walkthrough of M15, finding 7: a fee of "abc". The section's sentence led to its hidden server section, so its
	// link did nothing; the refusal was listed twice, in WooCommerce's notice and in the kit's summary under another
	// label; and WordPress's "Product updated." said the save had all gone through (D-772).
	public function test_a_refused_fee_is_named_once_its_sections_link_leads_to_it_and_the_update_is_said_to_be_partial(): void {
		$this->signedInAs( 'shop_manager' );
		$this->hooks()->register();
		$kit = KitFactory::kit();
		$this->send( $kit, self::form( array( 'assembly' => array( 'fee' => 'abc' ) ) ) );

		self::assertSame(
			array(
				'<a href="#cbuild-kit-assembly-fee">The kit&#039;s assembly settings were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-assembly-fee">Fee ($): type a number, such as 0.25.</a>',
			),
			self::notices()
		);
		// The kit's summary is kept for its links, which lead the notice's to DataForm's control, and not shown.
		$summary = self::summary( $this->panel( $kit ) );
		self::assertSame( '-1', $summary->get_attribute( 'tabindex' ) );
		self::assertTrue( $summary->get_attribute( 'hidden' ) );
		// WordPress's message after the redirect says the product was updated in part.
		$location = (string) apply_filters( 'redirect_post_location', 'post.php?post=' . $kit->get_id() . '&action=edit&message=1', $kit->get_id() );
		self::assertStringContainsString( 'message=' . PartlySaved::MESSAGE, $location );
		$messages = apply_filters( 'post_updated_messages', array( 'product' => array( 1 => 'Product updated.' ) ) );
		self::assertSame( 'Product updated, apart from what the notice above says was not saved.', $messages['product'][ PartlySaved::MESSAGE ] );
		self::assertSame( 'Product updated.', $messages['product'][1], "WooCommerce's own are left" );
	}

	public function test_a_save_with_nothing_refused_leaves_wordpress_message_as_it_is(): void {
		$this->signedInAs( 'shop_manager' );
		$this->hooks()->register();
		$kit = KitFactory::kit();
		$this->send( $kit, self::form( array( 'assembly' => array( 'fee' => '12' ) ) ) );
		self::assertSame( array(), self::notices() );
		self::assertSame( 'post.php?post=7&action=edit&message=1', apply_filters( 'redirect_post_location', 'post.php?post=7&action=edit&message=1', 7 ) );
		self::assertStringNotContainsString( 'cbuild-form__summary', $this->panel( $kit ) );
	}

	public function test_a_section_that_fails_is_not_saved_the_rest_is_and_each_problem_links_to_its_field(): void {
		$this->signedInAs( 'shop_manager' );
		$kit    = KitFactory::kit();
		$before = self::stored( $kit->get_id() );
		$sent   = self::form( array( 'assembly' => array( 'fee' => '12' ) ) );
		$sent['slots'][2]['units']           = 'four';
		$sent['slots'][2]['label']           = 'Wheels <i>typed</i>';
		$sent['rules']['r3']['limits']['low'] = 'tall';
		$this->send( $kit, $sent );

		$stored = self::stored( $kit->get_id() );
		self::assertSame( $before[ Options::META_KIT_SLOTS ], $stored[ Options::META_KIT_SLOTS ], 'the slots are as they were' );
		self::assertSame( $before[ Options::META_KIT_RULES ], $stored[ Options::META_KIT_RULES ], 'and the rules' );
		self::assertSame( '12', $stored[ Options::META_KIT_ASSEMBLY ]['fee'], 'the rest of the kit saved' );

		self::assertSame(
			array(
				'<a href="#cbuild-kit-slots-2-units">The kit&#039;s slots were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-rules-r3-limits-low">The kit&#039;s rules were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-slots-2-units">The Wheels typed slot, Units per build: this is not a value the field takes.</a>',
				// The rule named by what it checks, not R3 (D-609).
				'<a href="#cbuild-kit-rules-r3-limits-low">Wheels clear the trucks, Largest wheel on a low truck: type a number, such as 0.25.</a>',
			),
			self::notices()
		);

		// The tab shows the refused sections as typed, each wrong field marked and tied to its sentence.
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[slots\]\[2\]\[units\]"\s+value="four"/', $panel );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-slots-2-units"[^>]*aria-describedby="cbuild-kit-slots-2-units-note cbuild-kit-error-0"\s+aria-invalid="true"/', $panel );
		self::assertStringContainsString( '<li id="cbuild-kit-error-0"><a href="#cbuild-kit-slots-2-units">The Wheels typed slot, Units per build: this is not a value the field takes.</a></li>', $panel );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-rules-r3-limits-low"[^>]*aria-describedby="cbuild-kit-rules-r3-limits-low-note cbuild-kit-error-1"\s+aria-invalid="true"/', $panel );
		self::assertSame( 2, substr_count( $panel, 'aria-invalid="true"' ), 'only the fields that were wrong' );
		self::assertSame( 2, substr_count( $panel, 'Not saved. This is what you typed' ) );

		// Once shown it is let go: the tab is the stored kit again.
		$panel = $this->panel( $kit );
		self::assertStringNotContainsString( 'aria-invalid', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[slots\]\[2\]\[units\]"\s+value="4"/', $panel );
	}

	public function test_what_one_person_typed_is_shown_to_that_person_alone(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                       = KitFactory::kit();
		$sent                      = self::form();
		$sent['slots'][0]['units'] = '0';
		$this->send( $kit, $sent );
		self::assertStringContainsString( 'The Deck slot, Units per build: type a whole number from 1 to 99.', self::notices()[1] );

		$typist = get_current_user_id();
		$this->signedInAs( 'shop_manager' );
		self::assertStringNotContainsString( 'aria-invalid', $this->panel( $kit ) );
		wp_set_current_user( $typist );
		self::assertStringContainsString( 'aria-invalid', $this->panel( $kit ) );

		// A save that passes lets go of what was kept.
		$sent['slots'][0]['units'] = 'x';
		$this->send( $kit, $sent );
		$this->send( $kit, self::form() );
		self::assertStringNotContainsString( 'aria-invalid', $this->panel( $kit ) );
	}

	public function test_a_preset_is_saved_only_when_its_slots_take_its_parts(): void {
		$this->signedInAs( 'shop_manager' );
		$deck = new \WC_Product_Simple();
		$deck->set_name( 'Plain deck' );
		$deck->set_regular_price( '60' );
		$deck->set_status( 'publish' );
		$deck->save();
		$kit = KitFactory::kit();

		// One slot, which names no product.
		$sent = self::form(
			array(
				'slots'   => array(
					array(
						'key'      => 'deck',
						'label'    => 'Deck',
						'required' => '1',
						'units'    => '1',
					),
				),
				'presets' => array(
					array(
						'name'  => 'Street',
						'picks' => array( 'deck' => (string) $deck->get_id() ),
					),
					array( 'name' => 'Empty' ),
				),
			)
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ]['presets'], 'no preset is saved' );
		self::assertCount( 1, self::stored( $kit->get_id() )[ Options::META_KIT_SLOTS ]['slots'], 'the slots are' );
		self::assertSame(
			array(
				'<a href="#cbuild-kit-presets-1-picks-deck">The kit&#039;s presets were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-presets-1-picks-deck">Preset 2, Deck: choose a part. A build must have one.</a>',
			),
			self::notices()
		);
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-presets-1-picks-deck"[^>]*aria-invalid="true"/', $panel );
		self::assertStringContainsString( '<option value="' . $deck->get_id() . '" selected="selected">Plain deck (#' . $deck->get_id() . ')</option>', $panel, 'the part typed is still chosen' );

		// The second preset dropped, the first names a part its slot does not take.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		unset( $sent['presets'][1] );
		$this->send( $kit, $sent );
		self::assertSame( '<a href="#cbuild-kit-presets-0-picks-deck">Preset 1, Deck: Plain deck (#' . $deck->get_id() . ') is not a part the Deck slot takes, or it cannot be bought now.</a>', self::notices()[1] );

		// Named in the slot it is one, but the rules cannot check a deck that gives no width.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$sent['slots'][0]['products']          = array( (string) $deck->get_id() );
		$this->send( $kit, $sent );
		self::assertSame( '<a href="#cbuild-kit-presets-0-picks-deck">Preset 1, Deck: Plain deck (#' . $deck->get_id() . ') lacks a spec that the rule &quot;Grip tape covers the deck&quot; reads, so the builder does not offer it. Fill it in on its Part specs.</a>', self::notices()[1] );
		self::assertSame( array(), self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ]['presets'] );

		// With its specs, the preset saves.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$deck->update_meta_data(
			Options::META_SPECS,
			array(
				'deck_width'  => '8.25',
				'deck_length' => '32',
			)
		);
		$deck->save();
		$this->service( SpecIndexer::class )->index( $deck->get_id() );
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		$stored = self::stored( $kit->get_id() );
		self::assertSame(
			array(
				array(
					'name'  => 'Street',
					'picks' => array( 'deck' => $deck->get_id() ),
				),
			),
			$stored[ Options::META_KIT_PRESETS ]['presets']
		);
		self::assertSame( array( 'products' => array( $deck->get_id() ) ), $stored[ Options::META_KIT_SLOTS ]['slots'][0]['sources'] );
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-slots-0-sources-products"[^>]*multiple="multiple"[^>]*>\s*<option value="' . $deck->get_id() . '" selected="selected">/', $panel );
	}

	// D-252: a preset's Photo, by its media library ID, with the modal's button where the page has it.
	public function test_a_presets_photo_is_a_field_with_a_choose_button_and_its_preview(): void {
		$this->signedInAs( 'shop_manager' );
		$photo = LayerFiles::photo();
		$kit   = KitFactory::kit(
			'Complete',
			array(
				Options::META_KIT_PRESETS => array(
					'schema_version' => 1,
					'presets'        => array(
						array(
							'name'  => 'Street',
							'picks' => array( 'deck' => 1 ),
							'image' => $photo,
						),
					),
				),
			)
		);
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/<input\s[^>]*id="cbuild-kit-presets-0-image"[^>]*name="cbuild_kit\[presets\]\[0\]\[image\]"[^>]*value="' . $photo . '"/s', $panel );
		self::assertMatchesRegularExpression( '/<button type="button" class="button cbuild-layer__choose" hidden data-cbuild-layer="cbuild-kit-presets-0-image"/', $panel, 'the button the script shows' );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-presets-0-image-preview"><img alt="" width="60" height="60" src="[^"]+canola[^"]*"/', $panel, 'and what it is' );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-presets-1-image-preview"><img alt="" width="60" height="60" src="" hidden/', $panel, 'an empty row has no preview' );
		// Each named for its preset, so six buttons are not six of one name (the auditor's M10 review, 14).
		self::assertStringContainsString( 'aria-label="Choose a photo for Preset 2"', $panel );
	}

	/**
	 * Issue #62 (Cowork, on the demo): the test kit's presets name trucks the shop hides, so every save said the
	 * presets were not saved, though nothing in them had changed and nothing was lost. Presets sent as they are
	 * stored are kept without a failure, and the tab says which preset holds which part the slot doesn't offer now.
	 * A preset that was edited is still held to the slots.
	 */
	public function test_unchanged_presets_naming_a_part_the_shop_hides_are_kept_and_named_not_refused(): void {
		$this->signedInAs( 'shop_manager' );
		$deck = new \WC_Product_Simple();
		$deck->set_name( 'Plain deck' );
		$deck->set_regular_price( '60' );
		$deck->set_status( 'publish' );
		$deck->update_meta_data(
			Options::META_SPECS,
			array(
				'deck_width'  => '8.25',
				'deck_length' => '32',
			)
		);
		$deck->save();
		$this->service( SpecIndexer::class )->index( $deck->get_id() );
		$kit  = KitFactory::kit();
		$sent = self::form(
			array(
				'slots'   => array(
					array(
						'key'      => 'deck',
						'label'    => 'Deck',
						'required' => '1',
						'units'    => '1',
						'products' => array( (string) $deck->get_id() ),
					),
				),
				'presets' => array(
					array(
						'name'  => 'Street',
						'picks' => array( 'deck' => (string) $deck->get_id() ),
					),
				),
			)
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices(), 'saved as a preset that fits' );
		$saved = self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ];

		// The shop hides the deck, and saves the kit again with nothing changed.
		$deck->set_catalog_visibility( 'hidden' );
		$deck->save();
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$this->send( $kit, $sent );
		self::assertSame(
			array( '<a href="#cbuild-kit-presets-0-picks-deck">Street holds Plain deck (#' . $deck->get_id() . '), which the Deck slot doesn&#039;t offer now. The preset is kept, hidden from shoppers until the part is offered again, and the Catalogue check lists it.</a>' ),
			self::notices(),
			'that alone: no "not saved"'
		);
		// The 1.6.0 audit's S11-1: the notice says what the builder does, which is not to show the preset (#104).
		self::assertSame( array(), $this->service( BuildState::class )->of( $kit->get_id(), array() )?->shownPresets(), 'hidden, as the notice says' );
		self::assertSame( $saved, self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ], 'the presets are as they were' );

		// Edited, it is held to the slots as before.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$sent['presets'][0]['name']            = 'Street, edited';
		$this->send( $kit, $sent );
		self::assertStringContainsString( 'The kit&#039;s presets were not saved.', implode( ' ', self::notices() ) );
		self::assertSame( $saved, self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ] );
	}

	// The auditor's should-fix 9, milestone 4: every row's buttons were "Move up" and "Move down", and every fold
	// "Settings", so a list of the tab's controls named none of them apart.
	// Claude in Cowork's review of milestone 4, should-fix 1: PHP drops the fields past max_input_vars with no error,
	// and a field that is not sent read as a choice.
	public function test_a_post_cut_short_saves_nothing_says_why_and_keeps_what_arrived(): void {
		$this->signedInAs( 'shop_manager' );
		$kit    = KitFactory::kit();
		$before = self::stored( $kit->get_id() );
		// Then the admin kit's mount closes, then the panel (D-609).
		self::assertSame( 1, preg_match_all( '/<input type="hidden" name="cbuild_kit\[end\]" value="1" \/>\s*(<\/div>\s*)+$/', $this->panel( $kit ) ), 'the last field of the panel' );

		// Cut after the second slot: five slots, every rule, the presets and assembly never arrived.
		$sent          = self::form();
		$sent['slots'] = array_slice( $sent['slots'], 0, 2 );
		unset( $sent['rules'], $sent['presets'], $sent['assembly'] );
		$this->send( $kit, $sent, false );

		self::assertSame( $before, self::stored( $kit->get_id() ), 'nothing is saved' );
		$notices = implode( ' ', \WC_Admin_Meta_Boxes::$meta_box_errors );
		self::assertStringContainsString( 'max_input_vars', $notices );
		self::assertStringContainsString( 'href="#cbuild_build"', $notices );
		$panel = $this->panel( $kit );
		self::assertStringContainsString( 'Not saved. This is what you typed', $panel );
		self::assertStringContainsString( 'max_input_vars', $panel );

		// Whole, the same form saves.
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$whole                    = self::form();
		$whole['assembly']['fee'] = '31';
		$this->send( $kit, $whole );
		self::assertSame( '31', self::stored( $kit->get_id() )[ Options::META_KIT_ASSEMBLY ]['fee'] );
	}

	// Minor 2 of the same review: the tab was drawn for anyone who may edit the product and saved for a manager alone.
	public function test_the_tab_is_drawn_only_for_who_can_save_it(): void {
		$kit  = KitFactory::kit();
		$user = new \WP_User( $this->signedInAs( 'author' ) );
		$user->add_cap( 'edit_products' );
		$user->add_cap( 'edit_others_products' );
		self::assertArrayNotHasKey( BuildTab::PANEL, $this->hooks()->tab( array() ) );
		self::assertSame( '', $this->panel( $kit ) );
		$this->signedInAs( 'shop_manager' );
		self::assertArrayHasKey( BuildTab::PANEL, $this->hooks()->tab( array() ) );
		self::assertStringContainsString( 'id="cbuild_build"', $this->panel( $kit ) );
	}

	// #294's lane audit, 5 (D-2733): the Layout card is built twice a panel, once with no script and once for the admin
	// kit, and each asked the editors of every type. They are asked once a panel, once a type the shop takes, and both
	// forms say it.
	public function test_the_editors_are_asked_once_a_panel_and_both_forms_say_what_they_cant_save(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                  = KitFactory::kit();
		$graphics             = new InMemoryGraphics();
		$graphics->uneditable = array( GraphicType::Png );
		$tab                  = ( new BuildTab( $this->service( KitEditor::class ), $this->service( ShopSettings::class ) ) )->withEditors( new UnsavedTypes( $graphics, $graphics ) );
		ob_start();
		$GLOBALS['product_object'] = wc_get_product( $kit->get_id() );
		( new BuildTabHooks( static fn(): BuildTab => $tab ) )->panel();
		$panel = (string) ob_get_clean();
		self::assertSame( 2, $graphics->editableAsks, 'JPEG and PNG, once each' );
		self::assertStringContainsString( 'graphic_editor_said', $panel, 'the admin kit\'s line' );
		self::assertSame( 2, substr_count( $panel, 'No image editor on this site can save a PNG image' ), 'the switch\'s note with no script, and the kit\'s line' );
	}

	// The M17 second pass's ADMIN-5 (D-1635): each arrow's hidden name was 'Move up' and the row's legend joined with a
	// space, so a translation could not put the row's name first.
	public function test_each_arrows_name_is_one_pattern_a_translation_can_reorder(): void {
		$this->signedInAs( 'shop_manager' );
		$reorder = static fn( string $translated, string $text ): string => match ( $text ) {
			'Move up %s'   => '%s, up',
			'Move down %s' => '%s, down',
			default        => $translated,
		};
		add_filter( 'gettext_creative-skateboard-builder', $reorder, 10, 2 );
		try {
			$panel = $this->panel( KitFactory::kit() );
		} finally {
			remove_filter( 'gettext_creative-skateboard-builder', $reorder, 10 );
		}
		foreach ( array( 'up', 'down' ) as $control ) {
			self::assertSame( 1, preg_match_all( '/id="cbuild-kit-slots-1-' . $control . '"><svg[^>]*>.*?<\/svg><span class="screen-reader-text">Slot: Trucks, ' . $control . '<\/span>/', $panel ), $control );
		}
	}

	public function test_each_slot_is_a_card_headed_by_its_label_and_units_and_moved_by_icon_buttons_named_with_it(): void {
		$this->signedInAs( 'shop_manager' );
		// A slot has its attribute fold once the shop has an attribute. The row is rolled back after the test; the
		// taxonomy registered in this process is not, and WooCommerce refuses a slug whose taxonomy is registered.
		if ( 0 === wc_attribute_taxonomy_id_by_name( 'pa_cbuildfold' ) ) {
			unregister_taxonomy( 'pa_cbuildfold' );
			self::assertIsInt( wc_create_attribute( array( 'name' => 'Fold', 'slug' => 'cbuildfold' ) ) );
		}
		$panel = $this->panel( KitFactory::kit() );
		// The buttons carry the row's name as hidden text, not by aria-labelledby: Firefox's page crashed under axe when a
		// button named from the legend had been moved (D-120). From 1.6.0 each is a 24 pixel icon button, WordPress's
		// arrow drawn and its words hidden (the admin styling research's Should 5, D-1065).
		foreach ( array( 'up' => 'Move up', 'down' => 'Move down' ) as $control => $name ) {
			self::assertSame( 1, preg_match_all( '/<button type="button" class="cbuild-kit-move" data-cbuild-move="' . $control . '" id="cbuild-kit-slots-1-' . $control . '"><svg[^>]*aria-hidden="true"[^>]*><path d="[^"]+"\s*\/><\/svg><span class="screen-reader-text">' . $name . ' Slot: Trucks<\/span><\/button>/', $panel ), $control );
		}
		// Each slot is a closed card: its legend names the group for a screen reader, and its heading, the fold's summary,
		// shows the slot's label and how many a build takes, on the line its moves are on.
		self::assertSame( 1, preg_match_all( '/<legend id="cbuild-kit-slots-1-legend" class="screen-reader-text">Slot: Trucks<\/legend>/', $panel ) );
		self::assertSame( 1, preg_match_all( '/<details class="cbuild-kit-fold">\s*<summary id="cbuild-kit-slots-1-fold"><span class="cbuild-kit-slot__name">Trucks<\/span> <span class="cbuild-kit-slot__count">2 per build<\/span><\/summary>/', $panel ), 'fold' );
		self::assertSame( 7, preg_match_all( '/<fieldset id="cbuild-kit-slots-\d+" class="cbuild-kit-group cbuild-kit-row cbuild-kit-slot">/', $panel ), 'every saved slot is a card' );
		// The row that adds a slot is a card too, named for what it does, with no moves and nothing to count.
		self::assertSame( 1, preg_match_all( '/<fieldset id="cbuild-kit-slots-7" class="cbuild-kit-group cbuild-kit-slot">/', $panel ), 'the new slot' );
		self::assertSame( 1, preg_match_all( '/<summary id="cbuild-kit-slots-7-fold"><span class="cbuild-kit-slot__name">Add a slot<\/span><\/summary>/', $panel ), 'the new slot\'s heading' );
		// The words the tab's script writes the count in as the units are typed.
		self::assertSame( 1, preg_match_all( '/data-cbuild-per="%s per build"/', $panel ), 'the count\'s words' );
		// Minor 3 of Claude in Cowork's review: the fold of a slot's attribute values had the same name in every row.
		self::assertSame( 1, preg_match_all( '/id="cbuild-kit-slots-1-more"\s+aria-labelledby="cbuild-kit-slots-1-more cbuild-kit-slots-1-legend"/', $panel ), 'more' );
		self::assertSame( 0, preg_match_all( '/<button[^>]*data-cbuild-move[^>]*>[^<]*<\/button>/', $panel ), 'no button is left with the bare name' );
		self::assertSame( 0, preg_match_all( '/<button[^>]*data-cbuild-move[^>]*aria-labelledby/', $panel ), 'and none is named from the legend' );
		self::assertSame( 0, preg_match_all( '/<summary(?![^>]*aria-labelledby)[^>]*id="cbuild-kit-presets-\d+-fold"/', $panel ), 'no preset\'s fold is left with the bare name' );
	}

	// The 1.6.0 audit's S3-30 (D-1176): a label with a unit takes the unit's sign from one place, so a translation that
	// writes a sign its own way writes it so in every label, the Rules, Guides and Picture cards' among them.
	public function test_every_label_with_a_unit_takes_the_units_sign_as_it_is_translated(): void {
		$this->signedInAs( 'shop_manager' );
		$signs = static function ( string $translation, string $text, string $context ): string {
			$ours = array(
				'inches, in the label of a field'      => 'IN-SIGN',
				'millimetres, in the label of a field' => 'MM-SIGN',
			);
			return $ours[ $context ] ?? $translation;
		};
		add_filter( 'gettext_with_context_creative-skateboard-builder', $signs, 10, 3 );
		try {
			$panel = $this->panel( KitFactory::kit() );
		} finally {
			remove_filter( 'gettext_with_context_creative-skateboard-builder', $signs, 10 );
		}
		self::assertGreaterThan( 0, preg_match_all( '#<label\b[^>]*>([^<]*)</label>#', $panel, $labels ) );
		self::assertSame( array(), preg_grep( '#\((?:in|mm)\)\s*$#', $labels[1] ), 'no label keeps a sign of its own' );
		foreach ( array( 'Smallest wheel (MM-SIGN)', 'Largest wheel (MM-SIGN)', 'Deck width from (IN-SIGN)', 'Deck width to (IN-SIGN)', 'Wheelbase where a deck gives none (IN-SIGN)', 'Largest wheel on a low truck (MM-SIGN)', 'Allowed outside the maker&#039;s deck range (IN-SIGN)', 'Suggestion 1: the riser to suggest (IN-SIGN)' ) as $label ) {
			self::assertContains( $label, $labels[1], $label );
		}
	}

	// Cowork's review of 1.5.0, F1 (#200): each search's label has an ID, which the tab's script names WooCommerce's
	// box by, and no other field's label has one.
	public function test_each_searchs_label_has_an_id_that_names_the_box_woocommerce_draws(): void {
		$this->signedInAs( 'shop_manager' );
		$panel = $this->panel( KitFactory::kit() );
		foreach ( array( 'sources-categories' => 'Categories', 'sources-products' => 'Products', 'default' => 'Default part' ) as $field => $label ) {
			self::assertSame( 1, preg_match_all( '#<label for="cbuild-kit-slots-1-' . $field . '" id="cbuild-kit-slots-1-' . $field . '-label">' . $label . '</label>#', $panel ), $field );
		}
		self::assertSame( 1, preg_match_all( '#<label for="cbuild-kit-presets-0-picks-deck" id="cbuild-kit-presets-0-picks-deck-label">Deck</label>#', $panel ), 'a preset\'s part' );
		preg_match_all( '#<label for="[^"]+" id="([^"]+)-label">#', $panel, $labelled );
		preg_match_all( '#<select[^>]*class="short (?:wc-category-search|wc-taxonomy-term-search|wc-product-search)"[^>]*\sid="([^"]+)"#', $panel, $searches );
		self::assertNotSame( array(), $searches[1] );
		self::assertSame( $searches[1], $labelled[1], 'every search, and nothing else' );
		self::assertSame( 1, preg_match_all( '#<label for="cbuild-kit-slots-1-units">Units per build</label>#', $panel ), 'a field that is no search has no ID on its label' );
	}

	public function test_a_slot_is_removed_when_ticked_and_the_rows_keep_the_order_they_are_sent_in(): void {
		$this->signedInAs( 'shop_manager' );
		$kit  = KitFactory::kit();
		$sent = self::form();
		// Grip moved up to second, as the browser sends a moved row: its own index, in its new place.
		$sent['slots']              = array(
			0 => $sent['slots'][0],
			6 => $sent['slots'][6],
			1 => $sent['slots'][1],
			2 => $sent['slots'][2],
			3 => $sent['slots'][3] + array( 'remove' => '1' ),
			4 => $sent['slots'][4],
			5 => $sent['slots'][5],
			7 => array(
				'key'   => '',
				'kind'  => '',
				'label' => 'Shop sticker',
				'units' => '1',
			),
			8 => array(
				'key'   => '',
				'kind'  => '',
				'label' => '',
				'units' => '1',
			),
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame(
			array( 'deck', 'grip', 'trucks', 'wheels', 'bearings', 'hardware', 'shop_sticker' ),
			array_column( self::stored( $kit->get_id() )[ Options::META_KIT_SLOTS ]['slots'], 'key' ),
			'risers removed, a new slot keyed from its label, and the empty row no slot'
		);
	}

	public function test_saving_says_which_parts_of_a_slot_have_no_set_size(): void {
		$this->signedInAs( 'shop_manager' );
		$wheels = new \WC_Product_Simple();
		$wheels->set_name( 'Wheels' );
		$wheels->set_regular_price( '40' );
		$wheels->set_status( 'publish' );
		$wheels->save();
		$kit                          = KitFactory::kit();
		$sent                         = self::form();
		$sent['slots'][2]['products'] = array( (string) $wheels->get_id() );
		$this->send( $kit, $sent );

		self::assertSame(
			array( '<a href="#cbuild-kit-slots-2-units">1 part the Wheels slot takes has no set size, so the builder cannot tell how many a build needs and does not offer it. Fill in Number in a set on its Part specs.</a>' ),
			self::notices()
		);
		self::assertSame( array( $wheels->get_id() ), self::stored( $kit->get_id() )[ Options::META_KIT_SLOTS ]['slots'][2]['sources']['products'], 'a note, not a refusal' );
	}

	/**
	 * The layer a slot's select has chosen in the tab, or null where the tab has no such select.
	 *
	 * @param string $panel The tab.
	 * @param string $slot  The slot's key.
	 */
	private static function layer( string $panel, string $slot ): ?string {
		if ( 1 !== preg_match( '#<select[^>]*name="cbuild_kit\[picture\]\[layers\]\[' . $slot . '\]".*?</select>#s', $panel, $select ) ) {
			return null;
		}
		return 1 === preg_match( '#<option value="(\d+)"\s+selected=\'selected\'>#', $select[0], $chosen ) ? $chosen[1] : '';
	}

	/**
	 * Spec, Admin, Milestone 7: "On the kit's Build tab, a Picture section sets the slots' layer order and any anchor
	 * the kit needs to move." D-192.
	 */
	public function test_the_picture_section_sets_the_layer_order_and_where_the_trucks_sit_on_a_deck_with_no_wheelbase(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertStringContainsString( 'id="cbuild-kit-picture"', $panel );
		// Cowork's M7 review, M5: no group is announced without a name. One with no legend is a plain box.
		self::assertMatchesRegularExpression( '#<div id="cbuild-kit-picture-fields" class="cbuild-kit-group">#', $panel );
		preg_match_all( '#<fieldset[^>]*>\s*(<\w+)#', $panel, $opened );
		self::assertNotSame( array(), $opened[1] );
		self::assertSame( array( '<legend' ), array_values( array_unique( $opened[1] ) ), 'each fieldset opens with its legend' );
		self::assertSame(
			array( '1', '2', '3', '4', null, null, null ),
			array_map( static fn( string $slot ): ?string => self::layer( $panel, $slot ), array( 'deck', 'grip', 'trucks', 'wheels', 'risers', 'bearings', 'hardware' ) ),
			'a kit saved before 0.7.0: the usual order, and a layer only for the slots the picture draws'
		);
		self::assertStringContainsString( '<option value="1"  selected=\'selected\'>1, the bottom</option>', $panel );
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-picture-wheelbase">Wheelbase where a deck gives none \(in\)</label>\s*<input[^>]*name="cbuild_kit\[picture\]\[wheelbase\]"\s+value=""#s', $panel );

		$sent                    = self::form();
		$sent['picture']['layers'] = array(
			'deck'   => '2',
			'grip'   => '1',
			'trucks' => '3',
			'wheels' => '3',
		);
		$sent['picture']['wheelbase'] = '14 1/4';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame(
			array(
				'schema_version' => 1,
				'order'          => array( 'grip', 'deck', 'trucks', 'wheels' ),
				'wheelbase'      => '14.25',
			),
			self::stored( $kit->get_id() )[ Options::META_KIT_PICTURE ],
			'equal layers keep the order sent; a fraction is written as a decimal'
		);
		$panel = $this->panel( $kit );
		self::assertSame( array( '2', '1' ), array( self::layer( $panel, 'deck' ), self::layer( $panel, 'grip' ) ) );
		self::assertLessThan( strpos( $panel, '[layers][deck]' ), strpos( $panel, '[layers][grip]' ), 'drawn in the order in force' );
		self::assertMatchesRegularExpression( '#name="cbuild_kit\[picture\]\[wheelbase\]"\s+value="14.25"#', $panel );
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( array( 'grip', 'deck', 'trucks', 'wheels' ), $read?->picture->order, 'the kit the builder reads' );
		self::assertSame( 142500, $read?->picture->wheelbase?->tenThousandths );
	}

	// Spec (configurator): Settings (D-255): the Build tab's Layout section, kept in `_cbuild_layout`.
	public function test_the_layout_section_sets_the_stage_side_the_board_size_and_the_search(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertStringContainsString( 'id="cbuild-kit-layout"', $panel );
		foreach ( array( 'stage_side' => 'left', 'board_size' => 'large', 'search' => 'creative_search', 'motion' => 'playful' ) as $key => $default ) {
			self::assertMatchesRegularExpression( '#name="cbuild_kit\[layout\]\[' . $key . '\]".*?<option value="' . $default . '"\s+selected#s', $panel, $key . ': a kit saved before 1.0.0 shows the default' );
		}

		$sent           = self::form();
		$sent['layout'] = array(
			'stage_side'   => 'right',
			'board_size'   => 'balanced',
			'search'       => 'own',
			'motion'       => 'subtle',
			'show_presets' => '1',
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( array( 'schema_version' => 1, 'stage_side' => 'right', 'board_size' => 'balanced', 'search' => 'own', 'motion' => 'subtle', 'show_presets' => true ), self::stored( $kit->get_id() )[ Options::META_KIT_LAYOUT ] );
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( array( 'right', 'balanced', 'own', 'subtle' ), array( $read?->layout->stageSide, $read?->layout->boardSize, $read?->layout->search, $read?->layout->motion ), 'the kit the builder reads' );

		$sent['layout']['stage_side'] = 'top';
		$this->send( $kit, $sent );
		self::assertStringContainsString( 'The kit&#039;s layout was not saved.', implode( '', self::notices() ) );
		self::assertSame( 'right', self::stored( $kit->get_id() )[ Options::META_KIT_LAYOUT ]['stage_side'], 'the layout in force stays' );
	}

	// #104 (R1): Show ready builds, in the Presets section and kept in `_cbuild_layout`. Ticked on a kit saved before
	// 1.1.0; unticked, the kit's ready builds are hidden and kept as they are. All from wp-admin, with no WP-CLI.
	public function test_show_ready_builds_is_ticked_for_a_kit_saved_before_and_unticking_keeps_the_presets(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[layout\]\[show_presets\]"[^>]*checked/', $panel, 'a kit saved before 1.1.0 shows its ready builds' );
		self::assertStringContainsString( 'Show ready builds', $panel );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-presets".*?name="cbuild_kit\[layout\]\[show_presets\]"#s', $panel, 'in the Presets section' );

		$presets = self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ];
		$sent    = self::form();
		unset( $sent['layout']['show_presets'], $sent['presets'] );
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_LAYOUT ]['show_presets'] );
		self::assertSame( $presets, self::stored( $kit->get_id() )[ Options::META_KIT_PRESETS ], 'the presets are kept as they are' );
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertFalse( $read?->layout->showPresets, 'the kit the builder reads' );
		self::assertDoesNotMatchRegularExpression( '/name="cbuild_kit\[layout\]\[show_presets\]"[^>]*checked/', $this->panel( $kit ) );

		$sent['layout']['show_presets'] = '1';
		$this->send( $kit, $sent );
		self::assertTrue( self::stored( $kit->get_id() )[ Options::META_KIT_LAYOUT ]['show_presets'] );
	}

	// #135: Offer smart swaps, beside Show on its parts' pages and kept in `_cbuild_settings` (D-397). Ticked on a kit
	// saved before 1.3.0; the box sends 0 under its 1, so a form that sends neither, as another plugin's save may,
	// keeps what the kit has.
	public function test_offer_smart_swaps_is_ticked_for_a_kit_saved_before_and_unticked_turns_them_off(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertSame( '1', self::chosen( $panel, 'swaps' ), 'on, the kit\'s own; from 1.10.0 a list (D-2543)' );
		self::assertStringContainsString( '<option value="shop" >Shop default (On)</option>', $panel );
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-settings-swaps">Offer smart swaps</label>#', $panel );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-swaps"[^>]*aria-describedby="cbuild-kit-settings-swaps-note"#', $panel );

		$sent                      = self::form();
		$sent['settings']['swaps'] = '0';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['swaps'] );
		self::assertFalse( $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->swaps );
		self::assertSame( '0', self::chosen( $this->panel( $kit ), 'swaps' ) );

		unset( $sent['settings']['swaps'] );
		$this->send( $kit, $sent );
		self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['swaps'], 'a form without the field keeps it' );

		$sent['settings']['swaps'] = '1';
		$this->send( $kit, $sent );
		self::assertTrue( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['swaps'], 'ticked, stored as true' );
	}

	// D-409: Help me choose, the cards' ready-build picks and their ratings, three boxes in the Layout section's "Shown in
	// the builder", kept in `_cbuild_settings`. Each is ticked on a kit saved before 1.3.0, and sends 0 under its 1, so a
	// form that sends neither, as another plugin's save may, keeps what the kit has.
	public function test_the_three_switches_are_ticked_for_a_kit_saved_before_and_each_unticked_turns_its_feature_off(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-layout".*?<legend id="cbuild-kit-layout-shown-legend">Shown in the builder</legend>#s', $panel, 'a group of the Layout section' );
		$read = fn(): ?\CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings => $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings;
		$on   = static fn( ?\CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings $settings ): array => array( $settings?->guided, $settings?->cardPicks, $settings?->cardRatings );
		foreach ( array(
			'guide'   => array( 'Help me choose', array( false, true, true ) ),
			'picks'   => array( 'Ready-build picks on cards', array( false, false, true ) ),
			'ratings' => array( 'Ratings on cards', array( false, false, false ) ),
		) as $key => [ $label, $after ] ) {
			$id = 'cbuild-kit-settings-' . $key;
			self::assertSame( '1', self::chosen( $panel, $key ), $key . ': on, the kit\'s own; from 1.10.0 a list (D-2543)' );
			self::assertMatchesRegularExpression( '#<label for="' . $id . '">' . preg_quote( $label, '#' ) . '</label>#', $panel, $key . ': labelled' );
			self::assertMatchesRegularExpression( '#id="' . $id . '"[^>]*aria-describedby="' . $id . '-note"#', $panel, $key . ': described' );
			self::assertSame( 1, preg_match_all( '/name="cbuild_kit\[settings\]\[' . $key . '\]"/', FormDescription::without( $panel ) ), $key . ': one list' );
		}
		self::assertSame( array( true, true, true ), $on( $read() ), 'a kit saved before 1.3.0 shows all three' );

		// Each unticked in turn, the others as the form last had them.
		$sent = self::form();
		foreach ( array( 'guide', 'picks', 'ratings' ) as $at => $key ) {
			$sent['settings'][ $key ] = '0';
			$this->send( $kit, $sent );
			self::assertSame( array(), self::notices() );
			self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ][ $key ], $key . ': stored off' );
			self::assertSame( array( $at < 0, $at < 1, $at < 2 ), $on( $read() ), $key . ': off, and the rest as they were' );
			self::assertSame( '0', self::chosen( $this->panel( $kit ), $key ), $key . ': off' );
		}

		unset( $sent['settings']['guide'], $sent['settings']['picks'], $sent['settings']['ratings'] );
		$this->send( $kit, $sent );
		self::assertSame( array( false, false, false ), $on( $read() ), 'a form without the fields keeps them' );

		$sent['settings']['picks'] = '1';
		$this->send( $kit, $sent );
		self::assertTrue( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['picks'], 'ticked, stored as true' );
		self::assertSame( array( false, true, false ), $on( $read() ) );
	}

	// D-476: a new kit, one with none of its tab saved, has the 3D view on, from 1.5.0 as Board view's Both (D-690), and its
	// first save stores it so. One saved before 1.4.0, with its slots stored and no settings at all, has the 2D picture,
	// so an update changes no live page.
	public function test_a_new_kit_has_both_views_and_one_saved_before_has_the_2d_picture(): void {
		$this->signedInAs( 'shop_manager' );
		$new   = KitFactory::kit(
			'New kit',
			array(
				Options::META_KIT_SLOTS    => null,
				Options::META_KIT_RULES    => null,
				Options::META_KIT_PRESETS  => null,
				Options::META_KIT_ASSEMBLY => null,
			)
		);
		$panel = $this->panel( $new );
		self::assertSame( 'shop', self::chosen( $panel, 'board_view' ), 'a new kit: the shop\'s default, both (D-2543)' );
		self::assertStringContainsString( '<option value="shop"  selected=\'selected\'>Shop default (Both: the 2D picture with View in 3D)</option>', $panel );
		self::assertSame( 'shop', self::chosen( $panel, 'tricks' ), 'and its trick buttons shown, the shop\'s default' );
		$sent                           = self::form();
		$sent['settings']['board_view'] = 'both';
		$sent['settings']['tricks']     = '1';
		$this->send( $new, $sent );
		self::assertSame( array(), self::notices() );
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $new->get_id() )?->settings;
		self::assertSame( array( BoardView::Both, true ), array( $read?->board, $read?->tricks ), 'its first save stores both' );

		$old   = KitFactory::kit( 'Saved before 1.4.0', array( Options::META_KIT_SETTINGS => null ) );
		$panel = $this->panel( $old );
		self::assertSame( '2d', self::chosen( $panel, 'board_view' ), 'a kit saved before, with no settings: the 2D picture' );
		self::assertSame( BoardView::Flat, $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $old->get_id() )?->settings->board );
	}

	// #139, D-474, from 1.5.0 Board view (#156, D-690): a select of three in Shown in the builder, in place of the 3D view's
	// box. A kit saved before 1.4.0 has the 2D picture, and one of 1.4.0 with the 3D view on has both, so an update changes
	// no builder. Each save writes view_3d beside it, false only for the 2D picture, so a rollback to 1.4.0 reads the kit.
	// The trick buttons show with no script once the view includes 3D; a form without the fields keeps the kit's.
	public function test_the_board_view_is_read_from_the_3d_view_and_saved_with_it_and_its_tricks_show_once_it_has_3d(): void {
		$this->signedInAs( 'shop_manager' );
		$kit      = KitFactory::kit();
		$panel    = $this->panel( $kit );
		$read     = fn(): ?\CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings => $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings;
		$on       = static fn( ?\CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings $settings ): array => array( $settings?->board, $settings?->tricks );
		$settings = static function () use ( $kit ): array {
			$kept = array_intersect_key( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ] ?? array(), array_flip( array( 'board_view', 'view_3d' ) ) );
			ksort( $kept );
			return $kept;
		};
		self::assertMatchesRegularExpression( '#<legend id="cbuild-kit-layout-shown-legend">Shown in the builder</legend>.*?<select[^>]*id="cbuild-kit-settings-board_view"[^>]*name="cbuild_kit\[settings\]\[board_view\]"#s', $panel, 'in Shown in the builder' );
		self::assertStringNotContainsString( 'cbuild-kit-settings-view_3d"', $panel, 'the box it replaces' );
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-settings-board_view">Board view</label>#', $panel );
		self::assertMatchesRegularExpression( '#<option value="2d"\s+selected[^>]*>2D picture</option>\s*<option value="3d"\s*>3D view: the board opens in 3D</option>\s*<option value="both"\s*>Both: the 2D picture with View in 3D</option>#', $panel, 'the 2D picture on a kit saved before 1.4.0' );
		self::assertMatchesRegularExpression( '#<p class="form-field" hidden>(?:(?!</p>).)*id="cbuild-kit-settings-tricks"#s', $panel, 'no trick buttons shown without 3D' );
		self::assertSame( array( BoardView::Flat, true ), $on( $read() ) );

		$sent = self::form();
		foreach ( array(
			'3d'   => array( BoardView::Solid, true ),
			'both' => array( BoardView::Both, true ),
			'2d'   => array( BoardView::Flat, false ),
		) as $view => [ $board, $view3d ] ) {
			$sent['settings']['board_view'] = $view;
			$this->send( $kit, $sent );
			self::assertSame( array(), self::notices(), $view );
			self::assertSame( array( 'board_view' => $view, 'view_3d' => $view3d ), $settings(), $view . ': view_3d stored beside it' );
			self::assertSame( $board, $read()?->board, $view );
			$panel = $this->panel( $kit );
			self::assertMatchesRegularExpression( '#<option value="' . $view . '"\s+selected#', $panel, $view );
			self::assertSame( $view3d, 1 === preg_match( '#<p class="form-field">(?:(?!</p>).)*id="cbuild-kit-settings-tricks"#s', $panel ), $view . ': the trick buttons shown with no script' );
		}

		$sent['settings']['board_view'] = '3d';
		$sent['settings']['tricks']     = '0';
		$this->send( $kit, $sent );
		self::assertSame( array( BoardView::Solid, false ), $on( $read() ), 'the tricks off, and the view kept' );
		unset( $sent['settings']['board_view'], $sent['settings']['tricks'] );
		$this->send( $kit, $sent );
		self::assertSame( array( BoardView::Solid, false ), $on( $read() ), 'a form without the fields keeps them' );
		// A form of 1.4.0's, as another plugin may still send, turns the 3D view off: the 2D picture, read from view_3d.
		$sent['settings']['view_3d'] = '0';
		$this->send( $kit, $sent );
		self::assertSame( array( 'view_3d' => false ), $settings() );
		self::assertSame( BoardView::Flat, $read()?->board );
	}

	// Rollback (D-690): a kit saved in 1.5.0 is read by 1.4.0 from view_3d, which 1.5.0 writes beside board_view; one
	// that 1.4.0 then saved, which writes view_3d alone and keeps no key it does not know, reads in 1.5.0 as 1.4.0 left it.
	public function test_a_kit_saved_in_this_release_reads_after_a_rollback_and_back(): void {
		$this->signedInAs( 'shop_manager' );
		$kit  = KitFactory::kit();
		$sent = self::form();
		$sent['settings']['board_view'] = '3d';
		$this->send( $kit, $sent );
		$stored = self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ];
		self::assertTrue( $stored['view_3d'], 'what 1.4.0 reads: the 3D view on' );
		foreach ( array(
			'1.4.0 turned it off, board_view gone' => array( array( 'view_3d' => false ) + array_diff_key( $stored, array( 'board_view' => true ) ), BoardView::Flat ),
			'1.4.0 turned it off, board_view kept' => array( array( 'view_3d' => false ) + $stored, BoardView::Flat ),
			'1.4.0 kept it on, board_view gone'    => array( array_diff_key( $stored, array( 'board_view' => true ) ), BoardView::Both ),
			'1.4.0 kept it on, board_view kept'    => array( $stored, BoardView::Solid ),
		) as $case => [ $document, $board ] ) {
			$product = wc_get_product( $kit->get_id() );
			self::assertInstanceOf( KitProduct::class, $product );
			StoredDocuments::write( $product, Options::META_KIT_SETTINGS, $document );
			$product->save();
			self::assertSame( $board, $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->board, $case );
		}
	}

	// The options audit's T2 (D-660): where the 3D view opens, the build for a kit saved before 1.5.0, a select shown
	// with no script once the 3D view is saved on. Only a place it offers is stored; a form without it keeps the kit's,
	// and anything else sent is left out, so the kit opens on the build.
	public function test_where_the_3d_view_opens_is_the_build_for_a_kit_saved_before_and_stores_only_a_place_it_offers(): void {
		$this->signedInAs( 'shop_manager' );
		$kit    = KitFactory::kit();
		$panel  = $this->panel( $kit );
		$opens  = fn(): ?string => $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->view3dOpens;
		$stored = static fn(): mixed => self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['view_3d_opens'] ?? null;
		self::assertMatchesRegularExpression( '#<p class="form-field" hidden>(?:(?!</p>).)*<select[^>]*id="cbuild-kit-settings-view_3d_opens"[^>]*name="cbuild_kit\[settings\]\[view_3d_opens\]"#s', $panel, 'drawn hidden without the 3D view' );
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-settings-view_3d_opens">The 3D view opens on</label>#', $panel );
		self::assertMatchesRegularExpression( '#<option value="build"\s+selected#', $panel, 'the build, for a kit saved before 1.5.0' );
		self::assertSame( 'build', $opens() );

		$sent                              = self::form();
		$sent['settings']['board_view']    = 'both';
		$sent['settings']['view_3d_opens'] = 'graphic';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( 'graphic', $stored() );
		self::assertSame( 'graphic', $opens() );
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#<p class="form-field">(?:(?!</p>).)*id="cbuild-kit-settings-view_3d_opens"#s', $panel, 'shown with no script once the view includes 3D' );
		self::assertMatchesRegularExpression( '#<option value="graphic"\s+selected#', $panel );

		unset( $sent['settings']['view_3d_opens'] );
		$this->send( $kit, $sent );
		self::assertSame( 'graphic', $stored(), 'a form without it keeps the kit\'s' );
		foreach ( array( 'side', 'reset', 'TOP', 'top,graphic', array( 'top' ) ) as $hostile ) {
			$sent['settings']['view_3d_opens'] = $hostile;
			$this->send( $kit, $sent );
			self::assertSame( array(), self::notices(), var_export( $hostile, true ) );
			self::assertNull( $stored(), var_export( $hostile, true ) . ' is not stored' );
			self::assertSame( 'build', $opens() );
		}
		$sent['settings']['view_3d_opens'] = 'top';
		$this->send( $kit, $sent );
		self::assertSame( 'top', $stored() );
	}


	// The options audit's S1 and S2 (D-650): Save build and Link to this build, in Shown in the builder, each ticked on a
	// kit saved before 1.5.0 and sending 0 unticked, so a form without it keeps the kit's.
	public function test_save_build_and_the_build_link_are_ticked_on_a_kit_saved_before_and_stored_as_sent(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit( 'Saved before 1.5.0', array( Options::META_KIT_SETTINGS => null ) );
		$panel = $this->panel( $kit );
		$read  = fn(): array => array(
			$this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->saves,
			$this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->shares,
		);
		foreach ( array(
			'save_build' => 'Save build',
			'build_link' => 'Link to this build',
		) as $key => $label ) {
			self::assertMatchesRegularExpression( '#<legend id="cbuild-kit-layout-shown-legend">Shown in the builder</legend>.*?<select[^>]*id="cbuild-kit-settings-' . $key . '"#s', $panel, $key . ': in Shown in the builder' );
			self::assertSame( '1', self::chosen( $panel, $key ), $key . ': on, the kit\'s own; from 1.10.0 a list (D-2543)' );
			self::assertMatchesRegularExpression( '#<label for="cbuild-kit-settings-' . $key . '">' . $label . '</label>#', $panel );
		}
		self::assertSame( array( true, true ), $read() );

		$sent                           = self::form();
		$sent['settings']['save_build'] = '0';
		$sent['settings']['build_link'] = '0';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( array( false, false ), array( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['save_build'], self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['build_link'] ), 'unticked, stored as false' );
		self::assertSame( array( false, false ), $read() );
		$panel = $this->panel( $kit );
		self::assertSame( array( '0', '0' ), array( self::chosen( $panel, 'save_build' ), self::chosen( $panel, 'build_link' ) ) );

		unset( $sent['settings']['save_build'], $sent['settings']['build_link'] );
		$this->send( $kit, $sent );
		self::assertSame( array( false, false ), $read(), 'a form without the fields keeps them' );
		$sent['settings']['build_link'] = '1';
		$this->send( $kit, $sent );
		self::assertSame( array( false, true ), $read() );
	}

	// The options audit's B6 (D-651): Who chooses assembly, first in the Assembly section, the shopper's for a kit saved
	// before 1.5.0, kept in `_cbuild_settings`; a choice it does not know keeps the kit's.
	public function test_who_chooses_assembly_is_the_shoppers_on_a_kit_saved_before_and_stored_as_chosen(): void {
		$this->signedInAs( 'shop_manager' );
		$kit    = KitFactory::kit( 'Saved before 1.5.0', array( Options::META_KIT_SETTINGS => null ) );
		$panel  = $this->panel( $kit );
		$choice = fn(): ?\CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice => $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->assembly;
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-settings-assembly">Who chooses assembly</label>.*?<select[^>]*id="cbuild-kit-settings-assembly"[^>]*name="cbuild_kit\[settings\]\[assembly\]"|<select[^>]*name="cbuild_kit\[settings\]\[assembly\]"[^>]*id="cbuild-kit-settings-assembly"#s', $panel );
		self::assertMatchesRegularExpression( '#<option value="shopper"\s+selected[^>]*>The shopper chooses</option>\s*<option value="always"\s*>Always assembled</option>\s*<option value="never"\s*>Never assembled</option>#', $panel, 'the shopper\'s, chosen' );
		self::assertLessThan( strpos( $panel, 'id="cbuild-kit-assembly-default_on"' ), strpos( $panel, 'id="cbuild-kit-settings-assembly"' ), 'before the start\'s choice' );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice::Shopper, $choice() );

		$sent                         = self::form();
		$sent['settings']['assembly'] = 'never';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( 'never', self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['assembly'] );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice::Never, $choice() );
		self::assertMatchesRegularExpression( '#<option value="never"\s+selected#', $this->panel( $kit ) );

		$sent['settings']['assembly'] = 'sometimes';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices(), 'nothing to put right: the kit\'s is kept' );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice::Never, $choice() );
		$sent['settings']['assembly'] = 'always';
		$this->send( $kit, $sent );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice::Always, $choice() );
	}

	// The options audit's C1 (D-652): a Question in each slot's row, after its Label, kept in `_cbuild_settings` by the
	// slot's key, so `_cbuild_slots` stays as 1.4.0 reads it; the builder's heading asks it. Saved through the product form.
	public function test_a_slots_question_is_typed_in_its_row_and_kept_in_the_settings(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit( 'Saved before 1.5.0', array( Options::META_KIT_SETTINGS => null ) );
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-slots-0-question">Question</label>#', $panel );
		self::assertMatchesRegularExpression( '#<input[^>]*id="cbuild-kit-slots-0-question"[^>]*>#', $panel );
		preg_match( '#<input[^>]*id="cbuild-kit-slots-0-question"[^>]*>#', $panel, $field );
		self::assertStringContainsString( 'name="cbuild_kit[slots][0][question]"', $field[0] );
		self::assertStringContainsString( 'maxlength="80"', $field[0] );
		self::assertStringContainsString( 'value=""', $field[0], 'a kit saved before 1.5.0 has none' );
		self::assertLessThan( strpos( $panel, 'id="cbuild-kit-slots-0-help"' ), strpos( $panel, 'id="cbuild-kit-slots-0-question"' ), 'before the help text' );
		self::assertGreaterThan( strpos( $panel, 'id="cbuild-kit-slots-0-label"' ), strpos( $panel, 'id="cbuild-kit-slots-0-question"' ), 'after the label' );
		// The walkthrough of M15, finding 18: the field stops at 80 characters, and now says so (D-774).
		self::assertStringContainsString( 'The heading of the slot&#039;s step, 80 characters at most. Left empty, the builder asks in its own words, such as &quot;Choose your deck&quot;.', $panel );

		$sent                             = self::form();
		$sent['slots'][0]['question']     = 'Which deck do you ride?';
		$sent['slots'][1]['question']     = '';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		$stored = self::stored( $kit->get_id() );
		self::assertSame( array( 'deck' => 'Which deck do you ride?' ), $stored[ Options::META_KIT_SETTINGS ]['slot_questions'] ?? null );
		foreach ( $stored[ Options::META_KIT_SLOTS ]['slots'] as $slot ) {
			self::assertArrayNotHasKey( 'question', $slot, 'the slots document as 1.4.0 reads it' );
		}
		self::assertSame( 'Which deck do you ride?', $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->question( 'deck' ) );
		self::assertMatchesRegularExpression( '#<input[^>]*id="cbuild-kit-slots-0-question"[^>]*value="Which deck do you ride\?"#', $this->panel( $kit ) );

		$sent['slots'][0]['question'] = '';
		$this->send( $kit, $sent );
		self::assertArrayNotHasKey( 'slot_questions', self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'emptied, the builder\'s words again' );
	}

	// #115: Show on its parts' pages, in the Layout section and kept in `_cbuild_settings` (D-354). Ticked on a kit
	// saved before 1.2.0; unticked, the kit places no "Build a complete with this deck". Saved by who may manage the
	// shop alone, through WooCommerce's product save, from wp-admin with no WP-CLI.
	public function test_show_on_its_parts_pages_is_ticked_for_a_kit_saved_before_and_saved_by_who_may_manage_the_shop(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertSame( '1', self::chosen( $panel, 'start_button' ), 'a kit saved before 1.2.0 places the button; from 1.10.0 a list (D-2543)' );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-layout".*?<select[^>]*id="cbuild-kit-settings-start_button"[^>]*name="cbuild_kit\[settings\]\[start_button\]"#s', $panel, 'in the Layout section' );
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-settings-start_button">Show &quot;Build a complete with this deck&quot; on its parts&\#039; pages</label>#', $panel, 'labelled with what it shows (M12 audit)' );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-start_button"[^>]*aria-describedby="cbuild-kit-settings-start_button-note"#', $panel, 'and described' );
		self::assertStringContainsString( 'lowest menu order', $panel, 'the note says which kit wins where several offer a part' );
		// One switch, in the Layout section: a second, in Picture, sent `cbuild_kit[picture][start_button]` and did nothing (M12's walkthrough).
		// Counted in the page with no script, not in the admin kit's description of it (D-609).
		$drawn = FormDescription::without( $panel );
		self::assertSame( 1, preg_match_all( '/\[start_button\]"/', $drawn ), 'one Show on its parts\' pages' );
		self::assertSame( 1, substr_count( $panel, 'Where shoppers find it' ), 'one Where shoppers find it' );

		$sent = self::form();
		unset( $sent['settings']['start_button'] );
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['start_button'] );
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertFalse( $read?->settings->startButton, 'the kit the button reads' );
		self::assertTrue( $read?->layout->showPresets, 'and nothing else' );
		self::assertSame( '0', self::chosen( $this->panel( $kit ), 'start_button' ) );

		// A customer's post is not saved, whatever it says.
		$this->signedInAs( 'customer' );
		$sent['settings']['start_button'] = '1';
		$this->send( $kit, $sent );
		self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['start_button'], 'not saved by a customer' );

		$this->signedInAs( 'shop_manager' );
		$sent['settings']['start_button'] = '<b>yes</b>';
		$this->send( $kit, $sent );
		self::assertTrue( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['start_button'], 'any value ticked is on, stored as true and never as what was sent' );
	}

	/**
	 * A page holding a kit's Builder block.
	 *
	 * @param int                  $kit  The kit.
	 * @param array<string, mixed> $more The page's other fields.
	 */
	private function builderPage( int $kit, array $more = array() ): int {
		return self::factory()->post->create(
			$more + array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Build a board ' . $kit,
				'post_content' => '<!-- wp:creative-skateboard-builder/builder {"kit":' . $kit . '} /-->',
			)
		);
	}

	// #113: the Builder page, a select in the Layout section that lists the published pages holding this kit's Builder
	// block, the kit's own page first and chosen on a kit saved before 1.2.0. Only a page it lists is saved; one that
	// has since been taken down is shown as not in use, and kept while the owner leaves it.
	public function test_the_builder_page_lists_the_pages_that_hold_the_kits_block_and_saves_only_one_of_them(): void {
		$this->signedInAs( 'shop_manager' );
		$kit     = KitFactory::kit();
		$other   = KitFactory::kit( 'Cruiser complete' );
		$listed  = $this->builderPage( $kit->get_id() );
		$draft   = $this->builderPage( $kit->get_id(), array( 'post_status' => 'draft', 'post_title' => 'Draft board' ) );
		$theirs  = $this->builderPage( $other->get_id(), array( 'post_title' => 'Cruiser board' ) );
		$without = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'About us',
			)
		);
		$select  = static function ( string $panel ): string {
			self::assertSame( 1, preg_match( '#<select[^>]*id="cbuild-kit-settings-builder_page"[^>]*>.*?</select>#s', $panel, $found ), 'the select' );
			return $found[0];
		};
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-layout".*?<label for="cbuild-kit-settings-builder_page">Builder page</label>#s', $panel, 'labelled, in the Layout section' );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-builder_page"[^>]*aria-describedby="cbuild-kit-settings-builder_page-note"#s', $panel, 'and described' );
		$shown = $select( $panel );
		self::assertMatchesRegularExpression( '#<option value=""\s+selected=\'selected\'>The kit&\#039;s own page</option>#', $shown, 'a kit saved before 1.2.0: its own page' );
		self::assertStringContainsString( '<option value="' . $listed . '" >Build a board ' . $kit->get_id() . '</option>', $shown );
		foreach ( array( $draft, $theirs, $without ) as $page ) {
			self::assertStringNotContainsString( 'value="' . $page . '"', $shown, 'only published pages holding this kit\'s block' );
		}

		$sent                           = self::form();
		$sent['settings']['builder_page'] = (string) $listed;
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( $listed, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['builder_page'] );
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( $listed, $read?->settings->builderPage, 'the kit the builder reads' );
		self::assertMatchesRegularExpression( '#<option value="' . $listed . '"\s+selected=\'selected\'>#', $select( $this->panel( $kit ) ) );

		foreach ( array( $draft, $theirs, $without, $other->get_id() ) as $page ) {
			$sent['settings']['builder_page'] = (string) $page;
			$this->send( $kit, $sent );
			self::assertStringContainsString( 'Builder page: choose one of the pages listed, or the kit&#039;s own page.', implode( '', self::notices() ), 'refused: ' . $page );
			self::assertSame( $listed, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['builder_page'], 'the page in force stays' );
			\WC_Admin_Meta_Boxes::$meta_box_errors = array();
			$this->panel( $kit );
		}
		$sent['settings']['builder_page'] = '<b>about-us</b>';
		$this->send( $kit, $sent );
		self::assertStringContainsString( '<a href="#cbuild-kit-settings-builder_page">The kit&#039;s Builder page was not saved. The Build tab shows it as you chose it, with what to put right.</a>', implode( '', self::notices() ), 'what is no page is refused, and named alone (D-385)' );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$this->panel( $kit );

		// Taken down after it was chosen: the tab says so, and saving the tab as it is keeps it.
		wp_update_post(
			array(
				'ID'          => $listed,
				'post_status' => 'draft',
			)
		);
		self::assertMatchesRegularExpression( '#<option value="' . $listed . '"\s+selected=\'selected\'>Build a board ' . $kit->get_id() . ' \(not in use now\)</option>#', $select( $this->panel( $kit ) ) );
		$sent['settings']['builder_page'] = (string) $listed;
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame( $listed, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['builder_page'], 'kept, and used again once it is published' );

		$sent['settings']['builder_page'] = '';
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertArrayNotHasKey( 'builder_page', self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'the kit\'s own page' );
		self::assertNull( $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() )?->settings->builderPage );
	}

	// #115 and #113: the kit's settings go through WooCommerce's own product save, which checks its nonce and who may
	// edit the product before the tab's hook fires (includes/admin/class-wc-admin-meta-boxes.php:228 and :238).
	public function test_the_layout_is_saved_through_woocommerces_product_save_and_only_with_its_nonce(): void {
		$this->signedInAs( 'shop_manager' );
		$kit = KitFactory::kit();
		$this->hooks()->register();
		$page = $this->builderPage( $kit->get_id() );
		$sent = self::form();
		unset( $sent['settings']['start_button'] );
		$sent['settings']['builder_page'] = (string) $page;
		$posted = $_POST;
		$save   = static function ( string $nonce ) use ( $kit, $sent ): void {
			( new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' ) )->setValue( null, false );
			$_POST = array(
				'woocommerce_meta_nonce' => $nonce,
				'post_ID'                => (string) $kit->get_id(),
				BuildTab::FIELD          => wp_slash( $sent + array( BuildTab::END => '1' ) ),
			);
			( new \WC_Admin_Meta_Boxes() )->save_meta_boxes( $kit->get_id(), get_post( $kit->get_id() ) );
		};
		try {
			$save( 'not-the-nonce' );
			self::assertNull( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'nothing saved without the nonce' );
			$save( wp_create_nonce( 'woocommerce_save_data' ) );
			self::assertSame( array(), self::notices() );
			self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['start_button'] ?? null, 'saved with it' );
			self::assertSame( $page, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['builder_page'] ?? null, 'the Builder page too' );
			self::assertSame( Options::PRODUCT_TYPE_KIT, \WC_Product_Factory::get_product_type( $kit->get_id() ), 'and still a kit' );
		} finally {
			$_POST = $posted;
			( new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' ) )->setValue( null, false );
		}
	}

	/**
	 * A width guide's row, as the tab draws its field.
	 *
	 * @param string $panel The panel.
	 * @param int    $row   The row's place, from 0.
	 * @param string $field shoe, from or to.
	 */
	private static function guideField( string $panel, int $row, string $field ): ?string {
		$found = array();
		return 1 === preg_match( '#name="cbuild_kit\[settings\]\[width_guide\]\[rows\]\[' . $row . '\]\[' . $field . '\]"\s+value="([^"]*)"#', $panel, $found ) ? $found[1] : null;
	}

	// #114: the Build tab's Width guide section. A kit saved before 1.2.0 shows the guide with the plugin's rows, which
	// the editor starts from; the shop's own rows are kept as plain text in `_cbuild_settings`, "Use the builder's rows"
	// stores none again, and unticking Show takes the guide away. All from wp-admin, with no WP-CLI.
	public function test_the_width_guide_section_keeps_the_shops_rows_restores_the_plugins_and_hides_the_guide(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#<div class="options_group" id="cbuild-kit-settings-width_guide"[^>]*>\s*<h3>Width guide</h3>#', $panel );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[settings\]\[width_guide\]\[shown\]"[^>]*checked/', $panel, 'shown, on a kit saved before 1.2.0' );
		self::assertMatchesRegularExpression( '/name="cbuild_kit\[settings\]\[width_guide\]\[plugins\]"[^>]*checked/', $panel, 'with the plugin\'s rows' );
		self::assertSame( array( '6.5 or smaller', '7', '7.75' ), array( self::guideField( $panel, 0, 'shoe' ), self::guideField( $panel, 0, 'from' ), self::guideField( $panel, 0, 'to' ) ), 'the editor starts from them' );
		self::assertSame( array( '9.5 and larger', '8.25', '' ), array( self::guideField( $panel, 3, 'shoe' ), self::guideField( $panel, 3, 'from' ), self::guideField( $panel, 3, 'to' ) ) );
		self::assertSame( '', self::guideField( $panel, 4, 'shoe' ), 'a row to add one, shown' );
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-width_guide-rows-4" class="cbuild-kit-group cbuild-kit-adds">#', $panel );
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-width_guide-rows-5" class="cbuild-kit-group cbuild-kit-adds" hidden>#', $panel, 'the rest wait for Add a row' );
		self::assertSame( 12, preg_match_all( '#id="cbuild-kit-settings-width_guide-rows-\d+-shoe"#', $panel ), 'twelve rows at most' );
		self::assertSame( 1, preg_match_all( '#<button type="button" class="button" data-cbuild-add data-cbuild-removed="%s removed. The rows after it moved up." data-cbuild-unticked="&quot;Use the builder&\#039;s rows&quot; is now unticked, so the rows you type are saved." hidden>Add a row</button>#', $panel ), 'shown by the script, with what it says' );
		self::assertSame( 1, preg_match_all( '#<button type="button" class="button" data-cbuild-remove id="cbuild-kit-settings-width_guide-rows-1-remove" hidden><span aria-hidden="true">Remove</span><span class="screen-reader-text">Remove Row 2</span></button>#', $panel ), 'each Remove named with its row, by one pattern (UX-4)' );
		self::assertMatchesRegularExpression( '#<input\s+type="text"\s+class="short"\s+id="cbuild-kit-settings-width_guide-rows-0-shoe"\s+name="[^"]+"\s+value="[^"]*"\s+autocomplete="off"\s+maxlength="40"#', $panel );

		// The shop's own rows, typed with its separator and with markup, which is kept as plain text.
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$sent                          = self::form();
		$sent['settings']['width_guide'] = array(
			'shown' => '1',
			'rows'  => array(
				array( 'shoe' => '<b>EU 38</b> to 40', 'from' => '7,75', 'to' => '8' ),
				array( 'shoe' => '', 'from' => '', 'to' => '' ),
				array( 'shoe' => 'EU 41 and up', 'from' => '8 1/4', 'to' => '' ),
			),
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame(
			array(
				'shown' => true,
				'rows'  => array(
					array( 'shoe' => 'EU 38 to 40', 'from' => '7.75', 'to' => '8' ),
					array( 'shoe' => 'EU 41 and up', 'from' => '8.25' ),
				),
			),
			self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide']
		);
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( 'EU 41 and up', $read?->settings->guide->rows[1]->shoe ?? null, 'the kit the builder reads' );
		$panel = $this->panel( $kit );
		self::assertDoesNotMatchRegularExpression( '/name="cbuild_kit\[settings\]\[width_guide\]\[plugins\]"[^>]*checked/', $panel );
		self::assertSame( array( 'EU 41 and up', '8,25', '' ), array( self::guideField( $panel, 1, 'shoe' ), self::guideField( $panel, 1, 'from' ), self::guideField( $panel, 1, 'to' ) ), 'shown with the shop\'s separator' );
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-width_guide-rows-2" class="cbuild-kit-group cbuild-kit-adds">#', $panel );
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-width_guide-rows-3" class="cbuild-kit-group cbuild-kit-adds" hidden>#', $panel );

		// Hidden: its rows are kept for when it is shown again.
		unset( $sent['settings']['width_guide']['shown'] );
		$this->send( $kit, $sent );
		self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide']['shown'] );
		self::assertCount( 2, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide']['rows'] );
		self::assertDoesNotMatchRegularExpression( '/name="cbuild_kit\[settings\]\[width_guide\]\[shown\]"[^>]*checked/', $this->panel( $kit ) );

		// Restored: the plugin's rows, stored as none, whatever the rows hold.
		$sent['settings']['width_guide'] += array(
			'shown'   => '1',
			'plugins' => '1',
		);
		$this->send( $kit, $sent );
		self::assertSame( array( 'shown' => true ), self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide'] );
	}

	// M12's audit: without the script, rows typed while "Use the builder's rows" is ticked are not saved, and the tab
	// says so with a link to the box. Rows sent as the tab drew them, the builder's own, say nothing.
	public function test_rows_typed_while_the_builders_rows_are_ticked_are_not_saved_and_the_tab_says_so(): void {
		$this->signedInAs( 'shop_manager' );
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		$rows  = array();
		for ( $at = 0; $at < 12; $at++ ) {
			$rows[] = array(
				'shoe' => (string) self::guideField( $panel, $at, 'shoe' ),
				'from' => (string) self::guideField( $panel, $at, 'from' ),
				'to'   => (string) self::guideField( $panel, $at, 'to' ),
			);
		}
		$sent                            = self::form();
		$sent['settings']['width_guide'] = array(
			'shown'   => '1',
			'plugins' => '1',
			'rows'    => $rows,
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices(), 'the builder\'s rows sent back as drawn say nothing' );

		$sent['settings']['width_guide']['rows'][4] = array( 'shoe' => 'EU 46', 'from' => '9', 'to' => '' );
		$this->send( $kit, $sent );
		self::assertSame(
			array( '<a href="#cbuild-kit-settings-width_guide-plugins">Width guide: the rows you typed were not saved, since &quot;Use the builder&#039;s rows&quot; is ticked. Untick it and save again to keep them.</a>' ),
			self::notices()
		);
		self::assertSame( array( 'shown' => true ), self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide'], 'the builder\'s rows kept, as the box says' );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();

		$sent['settings']['width_guide']['rows'][0]['shoe'] = 'EU 38';
		unset( $sent['settings']['width_guide']['rows'][4] );
		$this->send( $kit, $sent );
		self::assertCount( 1, self::notices(), 'a row of the builder\'s changed is said too' );
	}

	// #114: a row that is wrong is named at its field, in the Width guide section, and the settings in force stay.
	public function test_a_width_guide_row_that_is_wrong_is_not_saved_and_the_notice_names_its_field(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                           = KitFactory::kit();
		$sent                          = self::form();
		$sent['settings']['width_guide'] = array(
			'shown' => '1',
			'rows'  => array(
				array( 'shoe' => 'EU 38', 'from' => '7.75', 'to' => '' ),
				array( 'shoe' => 'EU 50', 'from' => '8', 'to' => '21' ),
			),
		);
		$sent['settings']['start_button'] = '';
		$sent['assembly']['fee']       = '9';
		$this->send( $kit, $sent );
		self::assertSame(
			array(
				'<a href="#cbuild-kit-settings-width_guide-rows-1-to">The kit&#039;s width guide was not saved. The Build tab shows it as you typed it, with what to put right.</a>',
				'<a href="#cbuild-kit-settings-width_guide-rows-1-to">Width guide, row 2, Deck width to: type a width from 5 to 12 in.</a>',
			),
			self::notices()
		);
		$stored = self::stored( $kit->get_id() );
		self::assertSame( array( 'schema_version' => 1, 'start_button' => false ), $stored[ Options::META_KIT_SETTINGS ], 'the rest of the settings saved, with no guide, as the kit had (D-385)' );
		self::assertSame( 'left', $stored[ Options::META_KIT_LAYOUT ]['stage_side'] ?? null, 'the layout saved: it is a document of its own (D-354)' );
		self::assertSame( '9', $stored[ Options::META_KIT_ASSEMBLY ]['fee'], 'the rest of the kit saved' );

		$panel = $this->panel( $kit );
		self::assertSame( '21', self::guideField( $panel, 1, 'to' ), 'shown as typed' );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-settings-width_guide-rows-1-to"[^>]*aria-describedby="cbuild-kit-settings-width_guide-rows-1-to-note cbuild-kit-error-0"\s+aria-invalid="true"/', $panel );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-width_guide".*?Not saved\. This is what you typed.*?<li id="cbuild-kit-error-0"><a href="\#cbuild-kit-settings-width_guide-rows-1-to">#s', $panel, 'listed in the Width guide section' );
		self::assertDoesNotMatchRegularExpression( '#id="cbuild-kit-layout"(?:(?!id="cbuild-kit-settings-width_guide").)*cbuild-kit-error-0#s', $panel, 'and not in the Layout section' );
	}

	/**
	 * A wheel guide's field, as the tab draws it.
	 *
	 * @param string $panel The panel.
	 * @param string $style The riding style.
	 * @param string $field from or to.
	 */
	private static function wheelField( string $panel, string $style, string $field ): ?string {
		$found = array();
		return 1 === preg_match( '#name="cbuild_kit\[settings\]\[wheel_guide\]\[' . $style . '\]\[' . $field . '\]"\s+value="([^"]*)"#', $panel, $found ) ? $found[1] : null;
	}

	// #134: the Build tab's Wheel guide section, a row a riding style. A kit saved before 1.3.0 has none, so each row is
	// empty and its note says the builder's sizes; the shop's sizes are kept in `_cbuild_settings` with its separator,
	// and a row emptied again is the builder's. All from wp-admin, with no WP-CLI.
	public function test_the_wheel_guide_section_keeps_the_shops_sizes_a_style_and_the_builders_for_the_rest(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#<div class="options_group" id="cbuild-kit-settings-wheel_guide"[^>]*>\s*<h3>Wheel guide</h3>#', $panel );
		foreach ( array( 'street', 'park', 'bowl', 'cruising' ) as $style ) {
			self::assertSame( array( '', '' ), array( self::wheelField( $panel, $style, 'from' ), self::wheelField( $panel, $style, 'to' ) ), $style . ': empty on a kit saved before 1.3.0' );
		}
		self::assertMatchesRegularExpression( '#<fieldset id="cbuild-kit-settings-wheel_guide-street" class="cbuild-kit-group">\s*<legend id="cbuild-kit-settings-wheel_guide-street-legend">Street</legend>#', $panel );
		self::assertMatchesRegularExpression( '#>Cruising</legend>.*?Leave both empty for the builder&\#039;s 59\hmm to 65\hmm\.#su', $panel, 'each row says the builder\'s sizes' );

		update_option( 'woocommerce_price_decimal_sep', ',' );
		$sent                            = self::form();
		$sent['settings']['wheel_guide'] = array(
			'street'   => array( 'from' => '51', 'to' => '53,5' ),
			'park'     => array( 'from' => '', 'to' => '' ),
			'bowl'     => array( 'from' => '56', 'to' => '' ),
			'cruising' => array( 'from' => '', 'to' => '' ),
		);
		$this->send( $kit, $sent );
		self::assertSame( array(), self::notices() );
		self::assertSame(
			array(
				'rows' => array(
					array( 'style' => 'street', 'from' => '51', 'to' => '53.5' ),
					array( 'style' => 'bowl', 'from' => '56' ),
				),
			),
			self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['wheel_guide']
		);
		$read = $this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->kit( $kit->get_id() );
		self::assertSame( '53.5000', $read?->settings->wheels->span( \CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle::Street )->to?->decimal(), 'the kit the builder reads' );
		$panel = $this->panel( $kit );
		self::assertSame( array( '51', '53,5' ), array( self::wheelField( $panel, 'street', 'from' ), self::wheelField( $panel, 'street', 'to' ) ), 'shown with the shop\'s separator' );
		self::assertSame( array( '', '' ), array( self::wheelField( $panel, 'park', 'from' ), self::wheelField( $panel, 'park', 'to' ) ) );

		// Emptied, the builder's sizes again, stored as no row.
		$sent['settings']['wheel_guide'] = array( 'street' => array( 'from' => '', 'to' => '' ) );
		$this->send( $kit, $sent );
		self::assertSame( array(), self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['wheel_guide'] );
	}

	// #134: a size that is wrong is named at its style's field in the Wheel guide section, and the guide alone is not
	// saved (D-385).
	public function test_a_wheel_guide_size_that_is_wrong_is_not_saved_and_the_notice_names_its_field(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                              = KitFactory::kit();
		$sent                             = self::form();
		$sent['settings']['wheel_guide']  = array(
			'street'   => array( 'from' => '52' ),
			'cruising' => array( 'from' => '60', 'to' => '95' ),
		);
		$sent['settings']['start_button'] = '';
		$this->send( $kit, $sent );
		self::assertSame(
			array(
				'<a href="#cbuild-kit-settings-wheel_guide-cruising-to">The kit&#039;s wheel guide was not saved. The Build tab shows it as you typed it, with what to put right.</a>',
				'<a href="#cbuild-kit-settings-wheel_guide-cruising-to">Wheel guide, Cruising, Largest wheel: type a size from 40 to 90 mm.</a>',
			),
			self::notices()
		);
		self::assertSame( array( 'schema_version' => 1, 'start_button' => false ), self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'the rest of the settings saved, with no guide, as the kit had' );
		$panel = $this->panel( $kit );
		self::assertSame( '95', self::wheelField( $panel, 'cruising', 'to' ), 'shown as typed' );
		self::assertSame( '52', self::wheelField( $panel, 'street', 'from' ) );
		self::assertMatchesRegularExpression( '/id="cbuild-kit-settings-wheel_guide-cruising-to"[^>]*aria-invalid="true"/', $panel );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-wheel_guide".*?Not saved\. This is what you typed.*?<a href="\#cbuild-kit-settings-wheel_guide-cruising-to">#s', $panel, 'listed in the Wheel guide section' );
	}

	/**
	 * The assembly time's field as drawn: its value, or null where it is not drawn.
	 *
	 * @param string $panel The tab's panel.
	 */
	private static function daysField( string $panel ): ?string {
		$found = array();
		return 1 === preg_match( '#name="cbuild_kit\[settings\]\[lead_days\]"\s+value="([^"]*)"#', $panel, $found ) ? $found[1] : null;
	}

	// #142: the assembly time in business days, a field beside the lead time in the Assembly section, kept in
	// `_cbuild_settings` (D-354). Each form an owner types is kept as "2-4"; left empty there is none; a kit saved
	// before 1.2.0 shows it empty.
	public function test_the_assembly_time_is_beside_the_lead_time_and_kept_as_business_days_in_the_settings(): void {
		$this->signedInAs( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertSame( '', self::daysField( $panel ), 'a kit saved before 1.2.0' );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-assembly".*?id="cbuild-kit-assembly-lead_time".*?<label for="cbuild-kit-settings-lead_days">Assembly time in business days</label>.*?id="cbuild-kit-assembly-returns_notice"#s', $panel, 'in Assembly, after the lead time' );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-lead_days"[^>]*aria-describedby="cbuild-kit-settings-lead_days-note"#', $panel, 'with its note' );

		foreach ( array( '2' => '2', '2-4' => '2-4', ' 2 - 4 ' => '2-4', '2–4' => '2-4', '0' => '0', '60' => '60' ) as $typed => $kept ) {
			\WC_Admin_Meta_Boxes::$meta_box_errors = array();
			$sent                                  = self::form();
			$sent['settings']['lead_days']         = (string) $typed;
			$this->send( $kit, $sent );
			self::assertSame( array(), self::notices(), (string) $typed );
			self::assertSame( $kept, self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['lead_days'] ?? null, (string) $typed );
			self::assertSame( $kept, self::daysField( $this->panel( $kit ) ) );
		}
		self::assertSame( '60', KitSettings::fromDocument( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ] )->leadDays?->stored(), 'read back by the domain' );

		$sent = self::form();
		$this->send( $kit, $sent );
		self::assertArrayNotHasKey( 'lead_days', self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ] ?? array(), 'left empty, none' );
		self::assertArrayNotHasKey( 'lead_days', self::stored( $kit->get_id() )[ Options::META_KIT_ASSEMBLY ] ?? array(), 'and nothing of it in the assembly document' );
	}

	// #142: an assembly time that is not business days from 0 to 60 is not saved; the notice leads to the field in
	// the Assembly section, which shows it as typed, and the rest of the kit is saved.
	public function test_an_assembly_time_that_is_not_business_days_is_not_saved_and_the_notice_names_its_field(): void {
		$this->signedInAs( 'shop_manager' );
		$kit = KitFactory::kit();
		foreach ( array(
			'61'       => 'Assembly time in business days: type business days from 0 to 60, such as 2 or 2-4.',
			'2 - 90'   => 'Assembly time in business days: type business days from 0 to 60, such as 2 or 2-4.',
			// No word joins a range, in any language (D-389).
			'2 to 4'   => 'Assembly time in business days: type a number of business days, such as 2, or a range with the fewer first, such as 2-4.',
			'two days' => 'Assembly time in business days: type a number of business days, such as 2, or a range with the fewer first, such as 2-4.',
			'4-2'      => 'Assembly time in business days: type a number of business days, such as 2, or a range with the fewer first, such as 2-4.',
		) as $typed => $sentence ) {
			\WC_Admin_Meta_Boxes::$meta_box_errors = array();
			$sent                                  = self::form();
			$sent['settings']['lead_days']         = (string) $typed;
			$sent['settings']['start_button']      = '';
			$sent['assembly']['fee']               = '9';
			$this->send( $kit, $sent );
			// The walkthrough of M12, finding 6 (D-385): the notice names the assembly time alone and leads to it.
			self::assertSame(
				array(
					'<a href="#cbuild-kit-settings-lead_days">The kit&#039;s assembly time in business days was not saved. The Build tab shows it as you typed it, with what to put right.</a>',
					'<a href="#cbuild-kit-settings-lead_days">' . esc_html( $sentence ) . '</a>',
				),
				self::notices(),
				(string) $typed
			);
			$stored = self::stored( $kit->get_id() );
			self::assertSame( array( 'schema_version' => 1, 'start_button' => false ), $stored[ Options::META_KIT_SETTINGS ], 'the button saved off, and no time, as the kit had (D-385)' );
			self::assertSame( '9', $stored[ Options::META_KIT_ASSEMBLY ]['fee'], 'the rest of the kit saved' );

			$panel = $this->panel( $kit );
			self::assertSame( esc_attr( (string) $typed ), self::daysField( $panel ), 'shown as typed' );
			self::assertMatchesRegularExpression( '/id="cbuild-kit-settings-lead_days"[^>]*aria-describedby="cbuild-kit-settings-lead_days-note cbuild-kit-error-0"\s+aria-invalid="true"/', $panel );
			self::assertMatchesRegularExpression( '#id="cbuild-kit-assembly".*?Not saved\. This is what you typed.*?<li id="cbuild-kit-error-0"><a href="\#cbuild-kit-settings-lead_days">#s', $panel, 'listed in the Assembly section' );
			self::assertDoesNotMatchRegularExpression( '#id="cbuild-kit-layout"(?:(?!id="cbuild-kit-settings-width_guide").)*cbuild-kit-error-0#s', $panel, 'and not in the Layout section' );
		}
	}

	// #114, Security: the guide is saved only through WooCommerce's product save, which checks its nonce first, and
	// only for who may manage the shop.
	public function test_the_width_guide_is_saved_through_woocommerces_product_save_with_its_nonce_by_who_may_manage_the_shop(): void {
		$kit  = KitFactory::kit();
		$sent = self::form();
		$sent['settings']['width_guide'] = array(
			'shown' => '1',
			'rows'  => array( array( 'shoe' => 'EU 40', 'from' => '8', 'to' => '' ) ),
		);
		$hooks = $this->hooks();
		$hooks->register();
		$save = function ( ?string $nonce ) use ( $kit, $sent ): void {
			$property = new \ReflectionProperty( \WC_Admin_Meta_Boxes::class, 'saved_meta_boxes' );
			$property->setValue( null, false );
			$_POST = array(
				'post_ID'      => (string) $kit->get_id(),
				'product-type' => Options::PRODUCT_TYPE_KIT,
				BuildTab::FIELD => wp_slash( $sent + array( BuildTab::END => '1' ) ),
			) + ( null === $nonce ? array() : array( 'woocommerce_meta_nonce' => $nonce ) );
			( new \WC_Admin_Meta_Boxes() )->save_meta_boxes( $kit->get_id(), get_post( $kit->get_id() ) );
		};
		try {
			$this->signedInAs( 'shop_manager' );
			$save( null );
			self::assertNull( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'no nonce, nothing saved' );
			$save( 'not-a-nonce' );
			self::assertNull( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'a wrong nonce, nothing saved' );

			$user = new \WP_User( $this->signedInAs( 'author' ) );
			$user->add_cap( 'edit_products' );
			$user->add_cap( 'edit_others_products' );
			$user->add_cap( 'edit_published_products' );
			$save( wp_create_nonce( 'woocommerce_save_data' ) );
			self::assertNull( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ], 'who may edit products and not manage the shop saves nothing' );

			$this->signedInAs( 'shop_manager' );
			$save( wp_create_nonce( 'woocommerce_save_data' ) );
			self::assertSame( 'EU 40', self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['width_guide']['rows'][0]['shoe'] ?? null );
		} finally {
			$_POST = array();
		}
	}

	public function test_a_wheelbase_outside_what_a_deck_has_is_not_saved_and_the_notice_says_the_range(): void {
		$this->signedInAs( 'shop_manager' );
		$kit                          = KitFactory::kit();
		$sent                         = self::form();
		$sent['picture']['wheelbase'] = '25';
		$sent['assembly']['fee']      = '9';
		$this->send( $kit, $sent );
		self::assertSame(
			array(
				'<a href="#cbuild-kit-picture-wheelbase">The kit&#039;s picture settings were not saved. The Build tab shows them as you typed them, with what to put right.</a>',
				'<a href="#cbuild-kit-picture-wheelbase">Wheelbase where a deck gives none: type a wheelbase from 10 to 20 in, or leave it empty.</a>',
			),
			self::notices()
		);
		$stored = self::stored( $kit->get_id() );
		self::assertNull( $stored[ Options::META_KIT_PICTURE ], 'nothing saved in its place' );
		self::assertSame( '9', $stored[ Options::META_KIT_ASSEMBLY ]['fee'], 'the rest of the kit saved' );
		self::assertMatchesRegularExpression( '#name="cbuild_kit\[picture\]\[wheelbase\]"\s+value="25"#', $this->panel( $kit ), 'shown as typed' );

		$sent['picture']['wheelbase'] = 'long';
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		$this->send( $kit, $sent );
		self::assertContains( '<a href="#cbuild-kit-picture-wheelbase">Wheelbase where a deck gives none: type a number, such as 0.25.</a>', self::notices() );
	}


	// The M9 audit's minor 11: a slot's list of products, or of terms, is read together, so it asks as many queries
	// for twelve as for two.
	public function test_a_list_of_products_or_terms_is_named_in_queries_that_do_not_grow_with_it(): void {
		$products = array();
		$terms    = array();
		for ( $n = 0; $n < 12; $n++ ) {
			$product = new \WC_Product_Simple();
			$product->set_name( 'Deck ' . $n );
			$products[] = $product->save();
			$terms[]    = (int) wp_insert_term( 'Category ' . $n, 'product_cat' )['term_id'];
		}
		foreach ( array( 'products' => $products, 'terms' => $terms ) as $method => $ids ) {
			$named   = new \ReflectionMethod( \CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards::class, $method );
			$queries = static function ( array $some ) use ( $named ): int {
				global $wpdb;
				wp_cache_flush();
				$before = $wpdb->num_queries;
				self::assertCount( count( $some ), $named->invoke( null, $some ) );
				return $wpdb->num_queries - $before;
			};
			self::assertSame( $queries( array_slice( $ids, 0, 2 ) ), $queries( $ids ), $method );
		}
	}

	// ALL-A-2: a preset's picks and a slot's default are each one product, so Cards::products() never read them together.
	// The tab reads every one it will name in one go, before it draws: six presets ask what one asks, and five slots'
	// defaults what one slot's asks. The fixture's slots had no default, so a query for each went unseen (the 1.11.0
	// audit's ALL-L2-1).
	public function test_the_presets_picks_and_the_slots_defaults_are_read_together_however_many_there_are(): void {
		$this->signedInAs( 'shop_manager' );
		$parts = array();
		for ( $n = 0; $n < 24; $n++ ) {
			$product = new \WC_Product_Simple();
			$product->set_name( 'Part ' . $n );
			$parts[] = $product->save();
		}
		$defaults = array();
		for ( $n = 0; $n < 5; $n++ ) {
			$product = new \WC_Product_Simple();
			$product->set_name( 'Default ' . $n );
			$defaults[] = $product->save();
		}
		$slots   = array_column( KitDocuments::slots()['slots'], 'key' );
		$kit     = static function ( int $presets, int $defaulted ) use ( $parts, $defaults, $slots ): \WC_Product {
			$rows = array();
			for ( $n = 0; $n < $presets; $n++ ) {
				$picks = array();
				foreach ( array_slice( $slots, 0, 4 ) as $at => $slot ) {
					$picks[ $slot ] = $parts[ $n * 4 + $at ];
				}
				$rows[] = array(
					'name'  => 'Preset ' . $n,
					'picks' => $picks,
				);
			}
			$document = KitDocuments::slots();
			for ( $n = 0; $n < $defaulted; $n++ ) {
				$document['slots'][ $n ]['default'] = $defaults[ $n ];
			}
			return KitFactory::kit(
				'Complete ' . $presets . ' ' . $defaulted,
				array(
					Options::META_KIT_SLOTS   => $document,
					Options::META_KIT_PRESETS => array(
						'schema_version' => 1,
						'presets'        => $rows,
					),
				)
			);
		};
		$queries = function ( \WC_Product $product ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			$panel  = $this->panel( $product );
			self::assertStringContainsString( 'Part 0', $panel );
			self::assertStringContainsString( 'Default 0', $panel );
			return $wpdb->num_queries - $before;
		};
		$one  = $kit( 1, 1 );
		$six  = $kit( 6, 1 );
		$five = $kit( 1, 5 );
		self::assertStringContainsString( 'Part 23', $this->panel( $six ), 'the sixth preset names its parts' );
		self::assertStringContainsString( 'Default 4', $this->panel( $five ), 'the fifth slot names its default' );
		self::assertSame( $queries( $one ), $queries( $six ), 'six presets of four parts ask what one asks' );
		self::assertSame( $queries( $one ), $queries( $five ), 'five slots\' defaults ask what one asks' );
	}

	// The 1.11.0 release audit's ALL-A-6 (D-3313): a slot's category, brand or attribute value is often one term, which
	// Cards::terms() read alone, so the tab's queries grew with its slots. Every term the Slots card names is read in
	// one go before it draws: seven slots naming three terms each ask what one slot naming one asks.
	public function test_the_terms_every_slot_names_are_read_together_however_many_slots_name_one(): void {
		$this->signedInAs( 'shop_manager' );
		if ( 0 === wc_attribute_taxonomy_id_by_name( 'pa_cbuildply' ) ) {
			unregister_taxonomy( 'pa_cbuildply' );
			self::assertIsInt( wc_create_attribute( array( 'name' => 'Ply', 'slug' => 'cbuildply' ) ) );
		}
		if ( ! taxonomy_exists( 'pa_cbuildply' ) ) {
			register_taxonomy( 'pa_cbuildply', 'product' );
		}
		$term  = static function ( string $name, string $taxonomy ): int {
			$made = wp_insert_term( $name, $taxonomy );
			self::assertIsArray( $made, $taxonomy . ': ' . ( $made instanceof \WP_Error ? $made->get_error_message() : '' ) );
			return (int) $made['term_id'];
		};
		$slots = KitDocuments::slots();
		$kit   = static function ( int $naming ) use ( $slots, $term ): \WC_Product {
			foreach ( $slots['slots'] as $at => $slot ) {
				if ( $at >= $naming ) {
					break;
				}
				$sources = array( 'categories' => array( $term( 'Category ' . $naming . '-' . $at, 'product_cat' ) ) );
				if ( $naming > 1 ) {
					$sources['brands']     = array( $term( 'Brand ' . $at, 'product_brand' ) );
					$sources['attributes'] = array(
						array(
							'taxonomy' => 'pa_cbuildply',
							'terms'    => array( $term( 'Ply ' . $at, 'pa_cbuildply' ) ),
						),
					);
				}
				$slots['slots'][ $at ]['sources'] = $sources;
			}
			return KitFactory::kit( 'Naming ' . $naming, array( Options::META_KIT_SLOTS => $slots ) );
		};
		$queries = function ( \WC_Product $product, string $named ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			self::assertStringContainsString( $named, $this->panel( $product ) );
			return $wpdb->num_queries - $before;
		};
		$one   = $kit( 1 );
		$seven = $kit( count( $slots['slots'] ) );
		// The first draw in the process reads what later draws keep in memory, whichever kit it is.
		$this->panel( KitFactory::kit( 'Warm' ) );
		self::assertSame( $queries( $one, 'Category 1-0' ), $queries( $seven, 'Ply 6' ), 'twenty-one terms ask what one asks' );
	}
}

