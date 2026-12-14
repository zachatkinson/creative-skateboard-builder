<?php
/**
 * The kit's switches and settings on the Build tab, new and as saved before.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments as StoredDocuments;
use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuildTabCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * Spec, Admin: a new kit's parts, rules and assembly, each switch as the shop's default or the kit's own, what a kit
 * saved before an earlier release reads, the views, and the assembly time in business days.
 *
 * Through the tab, {@see BuildTab}; from BuildTabTest, split by job (D-3466).
 */
final class BuildTabSettingsTest extends BuildTabCase {

	/**
	 * The choice a switch's list holds on the page with no script, from 1.10.0 (D-2543): `shop`, `1` or `0`, or the
	 * board's view; null where the page drew no list for it.
	 *
	 * @param string $panel The panel.
	 * @param string $key   The switch's key.
	 */
	private static function chosen( string $panel, string $key ): ?string {
		$drawn = (string) preg_replace( '#<script type="application/json" class="cbuild-form__description">.*?</script>#s', '', $panel );
		if ( 1 !== preg_match( '#<select[^>]*id="cbuild-kit-settings-' . $key . '"[^>]*name="cbuild_kit\[settings\]\[' . $key . '\]".*?</select>#s', $drawn, $select ) ) {
			return null;
		}
		return 1 === preg_match( '#<option value="([^"]*)"\s+selected#', $select[0], $value ) ? $value[1] : null;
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
		$this->as( 'shop_manager' );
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

	public function test_a_new_kit_starts_from_the_seven_parts_of_a_complete_and_the_seeded_rules(): void {
		$this->as( 'shop_manager' );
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
		$this->as( 'shop_manager' );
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

	// #104 (R1): Show ready builds, in the Presets section and kept in `_cbuild_layout`. Ticked on a kit saved before
	// 1.1.0; unticked, the kit's ready builds are hidden and kept as they are. All from wp-admin, with no WP-CLI.
	public function test_show_ready_builds_is_ticked_for_a_kit_saved_before_and_unticking_keeps_the_presets(): void {
		$this->as( 'shop_manager' );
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
		$this->as( 'shop_manager' );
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
		$this->as( 'shop_manager' );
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
			self::assertSame( 1, preg_match_all( '/name="cbuild_kit\[settings\]\[' . $key . '\]"/', (string) preg_replace( '#<script type="application/json" class="cbuild-form__description">.*?</script>#s', '', $panel ) ), $key . ': one list' );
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
		$this->as( 'shop_manager' );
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
		$this->as( 'shop_manager' );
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
		$this->as( 'shop_manager' );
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
		$this->as( 'shop_manager' );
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
		$this->as( 'shop_manager' );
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
		$this->as( 'shop_manager' );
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

	// #115: Show on its parts' pages, in the Layout section and kept in `_cbuild_settings` (D-354). Ticked on a kit
	// saved before 1.2.0; unticked, the kit places no "Build a complete with this deck". Saved by who may manage the
	// shop alone, through WooCommerce's product save, from wp-admin with no WP-CLI.
	public function test_show_on_its_parts_pages_is_ticked_for_a_kit_saved_before_and_saved_by_who_may_manage_the_shop(): void {
		$this->as( 'shop_manager' );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );
		self::assertSame( '1', self::chosen( $panel, 'start_button' ), 'a kit saved before 1.2.0 places the button; from 1.10.0 a list (D-2543)' );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-layout".*?<select[^>]*id="cbuild-kit-settings-start_button"[^>]*name="cbuild_kit\[settings\]\[start_button\]"#s', $panel, 'in the Layout section' );
		self::assertMatchesRegularExpression( '#<label for="cbuild-kit-settings-start_button">Show &quot;Build a complete with this deck&quot; on its parts&\#039; pages</label>#', $panel, 'labelled with what it shows (M12 audit)' );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-start_button"[^>]*aria-describedby="cbuild-kit-settings-start_button-note"#', $panel, 'and described' );
		self::assertStringContainsString( 'lowest menu order', $panel, 'the note says which kit wins where several offer a part' );
		// One switch, in the Layout section: a second, in Picture, sent `cbuild_kit[picture][start_button]` and did nothing (M12's walkthrough).
		// Counted in the page with no script, not in the admin kit's description of it (D-609).
		$drawn = (string) preg_replace( '#<script type="application/json" class="cbuild-form__description">.*?</script>#s', '', $panel );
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
		$this->as( 'customer' );
		$sent['settings']['start_button'] = '1';
		$this->send( $kit, $sent );
		self::assertFalse( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['start_button'], 'not saved by a customer' );

		$this->as( 'shop_manager' );
		$sent['settings']['start_button'] = '<b>yes</b>';
		$this->send( $kit, $sent );
		self::assertTrue( self::stored( $kit->get_id() )[ Options::META_KIT_SETTINGS ]['start_button'], 'any value ticked is on, stored as true and never as what was sent' );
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
		$this->as( 'shop_manager' );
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
		$this->as( 'shop_manager' );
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
}
