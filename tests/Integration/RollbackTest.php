<?php
/**
 * A rollback to the release before keeps every kit readable.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTabHooks;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * Spec, Upgrades: "Rolling back one minor release leaves a working shop." The release before reads a kit only when
 * each of its documents passes that release's schema, and its schemas refuse a key they do not know, so a kit saved
 * here must store nothing in those documents that the release before does not know (D-354).
 *
 * The schemas of the release before are copies in `tests/Fixtures/previous-schemas/`, taken with
 * `git show v<previous>:schema/<file>`. Refresh them at each release, from the tag of the release just made, so the
 * next release is held to it.
 */
final class RollbackTest extends IntegrationTestCase {

	/**
	 * The kit documents of the release before, 1.10.0: each meta key and its schema's file in the fixtures, each taken
	 * with `git show v1.10.0:schema/<file>` and held to it by PreviousSchemasTest, which reads the release from
	 * `tests/Fixtures/previous-release/reaches.json` (UPD-1, D-2034; UPD-7, D-2281; ALL-Q-1, D-2901).
	 * 1.10.0's `_cbuild_settings` lets through a key it does not know at its top, and closes the objects it has.
	 */
	private const array PREVIOUS = array(
		'_cbuild_slots'    => 'kit-slots.json',
		'_cbuild_rules'    => 'kit-rules.json',
		'_cbuild_presets'  => 'kit-presets.json',
		'_cbuild_assembly' => 'kit-assembly.json',
		'_cbuild_picture'  => 'kit-picture.json',
		'_cbuild_layout'   => 'kit-layout.json',
		'_cbuild_settings' => 'kit-settings.json',
	);

	public function set_up(): void {
		parent::set_up();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-meta-boxes.php';
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
	}

	public function tear_down(): void {
		unset( $_POST[ BuildTab::FIELD ], $GLOBALS['product_object'] );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		parent::tear_down();
	}

	private function hooks(): BuildTabHooks {
		$tab = ( new BuildTab( $this->service( KitEditor::class ), $this->service( ShopSettings::class ) ) )->withPlace( $this->service( BuilderPlace::class ) );
		return new BuildTabHooks( static fn(): BuildTab => $tab );
	}

	/**
	 * The name a control is sent under, found by its label as the tab draws it, so the test sends what a browser
	 * would whatever the fields are called.
	 *
	 * @param string $panel The panel.
	 * @param string $label The control's label, as HTML.
	 */
	private static function named( string $panel, string $label ): string {
		self::assertSame( 1, preg_match( '#<label for="([^"]+)">' . preg_quote( $label, '#' ) . '</label>#', $panel, $found ), 'a control labelled ' . $label );
		self::assertSame( 1, preg_match( '#<(?:input|select|textarea)\b[^>]*\bid="' . preg_quote( $found[1], '#' ) . '"[^>]*>#', $panel, $control ), 'the control of ' . $label );
		self::assertSame( 1, preg_match( '#\bname="([^"]+)"#', $control[0], $name ), 'sent under a name: ' . $label );
		return html_entity_decode( $name[1], ENT_QUOTES );
	}

	/**
	 * The slots' fields as the panel draws them, with their values, as a browser would send them: a box only ticked,
	 * a select's chosen options.
	 *
	 * @param string $panel The panel's markup.
	 * @return array<string, string|list<string>>
	 */
	private static function slotFields( string $panel ): array {
		$fields = array();
		preg_match_all( '#<(input|textarea|select)\b([^>]*\bname="(cbuild_kit\[slots\][^"]*)"[^>]*)>(?:(.*?)</\1>)?#s', $panel, $found, PREG_SET_ORDER );
		foreach ( $found as $control ) {
			$name = html_entity_decode( $control[3], ENT_QUOTES );
			if ( 'select' === $control[1] ) {
				preg_match_all( '#<option\b[^>]*value="([^"]*)"[^>]*\bselected#', $control[4] ?? '', $chosen );
				foreach ( $chosen[1] as $value ) {
					if ( str_ends_with( $name, '[]' ) ) {
						$fields[ substr( $name, 0, -2 ) ][] = html_entity_decode( $value, ENT_QUOTES );
					} else {
						$fields[ $name ] = html_entity_decode( $value, ENT_QUOTES );
					}
				}
				continue;
			}
			if ( 'textarea' === $control[1] ) {
				$fields[ $name ] = html_entity_decode( $control[4] ?? '', ENT_QUOTES );
				continue;
			}
			if ( str_contains( $control[2], 'type="checkbox"' ) && ! preg_match( '#\bchecked\b#', $control[2] ) ) {
				continue;
			}
			preg_match( '#\bvalue="([^"]*)"#', $control[2], $value );
			$fields[ $name ] = html_entity_decode( $value[1] ?? '', ENT_QUOTES );
		}
		return $fields;
	}

	// The release blocker of milestone 12's audit: 1.2.0 wrote its new settings into `_cbuild_layout`, whose schema in
	// 1.1.0 has additionalProperties false, so 1.1.0 read no kit saved on 1.2.0. Every setting of 1.2.0 and of 1.3.0 is
	// set here, as the Build tab sends them, and every kit document 1.2.0 reads must still pass 1.2.0's schema (the
	// auditor's 1.3.0 should-fix 6). From 1.4.0 the release before is 1.3.0, and 1.4.0's settings, the 3D view and its
	// trick buttons, are sent too; from 1.5.0 the release before is 1.4.0, and Save build, the build's link, who
	// chooses assembly and a slot's question are sent too; from 1.6.0 the release before is 1.5.0, and See it at real
	// size is sent too (D-909); from 1.8.0 the release before is 1.7.0, and the 3D view's eleven switches, each trick
	// and each view control, are sent too (UPD-1, D-2034); from 1.9.0 the release before is 1.8.0, and Your own graphic
	// is sent, ticked (UPD-7, D-2281); from 1.10.0 the release before is 1.9.0, and each switch here is the kit's own,
	// so no list of those that follow the shop is stored; from 1.11.0 the release before is 1.10.0. The test after this
	// one sends Shop default (ALL-Q-1, D-2901).
	public function test_a_kit_saved_with_every_setting_of_this_release_passes_the_schemas_of_the_release_before(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit  = KitFactory::kit();
		$page = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Build a board',
				'post_content' => '<!-- wp:creative-skateboard-builder/builder {"kit":' . $kit->get_id() . '} /-->',
			)
		);
		clean_post_cache( $kit->get_id() );
		$GLOBALS['product_object'] = wc_get_product( $kit->get_id() );
		ob_start();
		$this->hooks()->panel();
		$panel = (string) ob_get_clean();

		// 1.4.0's: the tab shows the trick buttons only once the 3D view is saved on (D-474), so the 3D view is chosen
		// and saved first, as a shop manager would, and the panel drawn again; from 1.5.0 by Board view (D-690).
		$first = array(
			self::named( $panel, 'Board view' )         => 'both',
			BuildTab::FIELD . '[' . BuildTab::END . ']' => '1',
		);
		parse_str( http_build_query( $first ), $sent );
		$_POST[ BuildTab::FIELD ] = wp_slash( $sent[ BuildTab::FIELD ] );
		$this->hooks()->save( $kit );
		$kit->save();
		self::assertSame( array(), array_values( \WC_Admin_Meta_Boxes::$meta_box_errors ), 'the 3D view saved with no notice' );
		clean_post_cache( $kit->get_id() );
		$GLOBALS['product_object'] = wc_get_product( $kit->get_id() );
		ob_start();
		$this->hooks()->panel();
		$panel = (string) ob_get_clean();

		// Own rows, the guide hidden and the start button off: a box left unticked is not sent.
		$guide  = substr( self::named( $panel, 'Use the builder&#039;s rows' ), 0, -strlen( '[plugins]' ) );
		$fields = array(
			self::named( $panel, 'Stage side on a desktop' ) => 'right',
			self::named( $panel, 'Show ready builds' )       => '1',
			self::named( $panel, 'Builder page' )            => (string) $page,
			// The assembly time, beside the lead time in Assembly (#142).
			self::named( $panel, 'Assembly time in business days' ) => '2 - 4',
			$guide . '[rows][0][shoe]'                        => 'EU 38 to 40',
			$guide . '[rows][0][from]'                        => '7.75',
			$guide . '[rows][0][to]'                          => '8',
			$guide . '[rows][1][shoe]'                        => 'EU 41 and up',
			$guide . '[rows][1][from]'                        => '8.25',
			$guide . '[rows][1][to]'                          => '',
			// 1.3.0's: a wheel guide row, and smart swaps, Help me choose, the cards' picks and their ratings unticked,
			// each sending its 0 (#134, #135, #137, D-397, D-409).
			self::named( $panel, 'Smallest wheel (mm)' )      => '51',
			self::named( $panel, 'Largest wheel (mm)' )       => '55',
			self::named( $panel, 'Offer smart swaps' )        => '0',
			self::named( $panel, 'Help me choose' )           => '0',
			self::named( $panel, 'Ready-build picks on cards' ) => '0',
			self::named( $panel, 'Ratings on cards' )         => '0',
			// 1.4.0's: the 3D view on, from 1.5.0 as Board view's 3D view (D-690), and its trick buttons unticked, sending
			// their 0 (#139, D-474).
			self::named( $panel, 'Board view' )               => '3d',
			self::named( $panel, 'Trick buttons' )            => '0',
			// 1.5.0's: Save build and the build's link unticked, and who chooses assembly (S1, S2, B6, D-650, D-651).
			self::named( $panel, 'Save build' )               => '0',
			self::named( $panel, 'Link to this build' )       => '0',
			self::named( $panel, 'Who chooses assembly' )     => 'always',
			// 1.6.0's: See it at real size unticked, sending its 0 (D-909).
			self::named( $panel, 'See it at real size' )      => '0',
			// 1.8.0's: the 3D view's tricks and controls, each unticked, sending its 0 (D-1951).
			self::named( $panel, 'Ollie' )                    => '0',
			self::named( $panel, 'Kickflip' )                 => '0',
			self::named( $panel, 'Heelflip' )                 => '0',
			self::named( $panel, 'Pop shove-it' )             => '0',
			self::named( $panel, '360 flip' )                 => '0',
			self::named( $panel, 'Zoom' )                     => '0',
			self::named( $panel, 'Pan' )                      => '0',
			self::named( $panel, 'Top' )                      => '0',
			self::named( $panel, 'Underside' )                => '0',
			self::named( $panel, 'Side' )                     => '0',
			self::named( $panel, 'Close up' )         => '0',
			// 1.9.0's: Your own graphic, ticked, as it is off by default (D-2141).
			self::named( $panel, 'Your own graphic' )         => '1',
			BuildTab::FIELD . '[' . BuildTab::END . ']'       => '1',
		);
		// 1.5.0's question for the deck's slot (C1, D-652), sent with every slot's row as the panel draws it.
		$fields = array_merge( self::slotFields( $panel ), array( self::named( $panel, 'Question' ) => 'Which deck do you ride?' ), $fields );
		$this->savedAndRead( $kit, $fields );

		// And this release keeps each setting.
		$read = $this->service( Kits::class )->kit( $kit->get_id() );
		self::assertSame( 'right', $read?->layout->stageSide );
		self::assertSame( $page, $read?->settings->builderPage );
		self::assertSame( '2-4', $read?->settings->leadDays?->stored() );
		self::assertFalse( $read?->settings->startButton );
		self::assertFalse( $read?->settings->guide->shown );
		self::assertSame( array( 'EU 38 to 40', 'EU 41 and up' ), array_map( static fn( $row ): string => $row->shoe, $read?->settings->guide->rows ?? array() ) );
		$street = $read?->settings->wheels->span( \CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle::Street );
		self::assertSame( array( '51.0000', '55.0000' ), array( $street?->from->decimal(), $street?->to?->decimal() ), 'the wheel guide\'s row' );
		self::assertSame( array( false, false, false, false ), array( $read?->settings->swaps, $read?->settings->guided, $read?->settings->cardPicks, $read?->settings->cardRatings ), 'smart swaps, Help me choose, the picks and the ratings, off' );
		self::assertSame( array( true, false ), array( $read?->settings->view3d, $read?->settings->tricks ), 'the 3D view on, its trick buttons off' );
		$document = json_decode( (string) get_post_meta( $kit->get_id(), '_cbuild_settings', true ), true );
		self::assertIsArray( $document );
		self::assertSame( array( true, false ), array( $document['view_3d'] ?? null, $document['tricks'] ?? null ), '1.4.0\'s keys, stored in _cbuild_settings, view_3d beside board_view' );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView::Solid, $read?->settings->board, 'the board opens in 3D' );
		self::assertSame( '3d', $document['board_view'] ?? null, '1.5.0\'s board_view' );
		self::assertSame( array( false, false, \CreativeBranding\SkateboardBuilder\Domain\Kit\AssemblyChoice::Always ), array( $read?->settings->saves, $read?->settings->shares, $read?->settings->assembly ), '1.5.0\'s settings' );
		self::assertSame( array( false, false, 'always' ), array( $document['save_build'] ?? null, $document['build_link'] ?? null, $document['assembly'] ?? null ), '1.5.0\'s keys, stored in _cbuild_settings' );
		self::assertSame( 'Which deck do you ride?', $read?->settings->question( 'deck' ), 'the deck\'s question' );
		self::assertFalse( $read?->settings->ar, '1.6.0\'s See it at real size, off' );
		self::assertFalse( $document['ar'] ?? null, 'stored in _cbuild_settings, a key 1.5.0 lets through' );
		self::assertSame( array( 'deck' => 'Which deck do you ride?' ), $document['slot_questions'] ?? null, 'stored in _cbuild_settings, not the slots' );
		$switches = array( 'trick_ollie', 'trick_kickflip', 'trick_heelflip', 'trick_shove_it', 'trick_360_flip', 'view_zoom', 'view_pan', 'view_top', 'view_under', 'view_side', 'view_graphic' );
		self::assertSame( array_fill_keys( $switches, false ), array_intersect_key( $document, array_flip( $switches ) ), '1.8.0\'s eleven switches, stored off in _cbuild_settings, keys 1.7.0 lets through' );
		self::assertSame( array( array(), false, false, array() ), array( $read?->settings->controls->tricks(), $read?->settings->controls->zoom, $read?->settings->controls->pan, $read?->settings->controls->views() ), 'and read off' );
		self::assertTrue( $document['own_graphic'] ?? null, '1.9.0\'s Your own graphic, stored on in _cbuild_settings, a key 1.8.0 lets through' );
		self::assertArrayNotHasKey( ShopSwitches::FOLLOWS, $document, '1.10.0\'s list: a kit that had none gains none while each switch is sent as its own' );
	}

	// The release audit's ALL-Q-1 (D-2901): 1.10.0's one new kit setting is the list of the switches that follow the
	// shop, and the kit test above never stored one that was not empty. Here the shop's defaults are each off, the
	// board's view the 2D picture, none of them the plugin's, and each of the twelve switches is sent as Shop default,
	// as the Build tab's choices send it. 1.9.0 passes the list over and closes each switch to a boolean, and the
	// board's view to a string, so what is stored beside the list must be a value, never the word the tab sent.
	public function test_a_kit_that_follows_the_shop_on_every_switch_passes_the_schemas_of_the_release_before(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$defaults = ShopSwitches::read( null );
		foreach ( ShopSwitches::SWITCHES as $key ) {
			$defaults = $defaults->with( $key, ShopSwitches::BOARD === $key ? BoardView::Flat->value : false );
		}
		self::assertSame( array(), array_intersect_assoc( $defaults->toArray(), ShopSwitches::read( null )->toArray() ), 'no default is left as the plugin\'s' );
		$this->service( ShopDefaults::class )->save( $defaults );

		$kit                       = KitFactory::kit();
		$GLOBALS['product_object'] = wc_get_product( $kit->get_id() );
		ob_start();
		$this->hooks()->panel();
		$panel = (string) ob_get_clean();

		// Each switch's control is named as Help me choose's is, by its key, and offers Shop default.
		$guide = self::named( $panel, 'Help me choose' );
		self::assertStringEndsWith( '[guide]', $guide );
		$fields = array( BuildTab::FIELD . '[' . BuildTab::END . ']' => '1' );
		foreach ( ShopSwitches::SWITCHES as $key ) {
			$name = substr( $guide, 0, -strlen( '[guide]' ) ) . '[' . $key . ']';
			self::assertMatchesRegularExpression( '#<(?:select|input)\b[^>]*\bname="' . preg_quote( esc_attr( $name ), '#' ) . '"#', $panel, 'the tab draws ' . $key );
			$fields[ $name ] = ShopSwitches::SHOP;
		}
		$fields = array_merge( self::slotFields( $panel ), $fields );
		$this->savedAndRead( $kit, $fields );
		$document = json_decode( (string) get_post_meta( $kit->get_id(), '_cbuild_settings', true ), true );
		self::assertIsArray( $document );
		self::assertSame( ShopSwitches::SWITCHES, $document[ ShopSwitches::FOLLOWS ] ?? null, 'every switch follows the shop, in a list 1.9.0 passes over' );
		self::assertSame( array(), array_filter( array_intersect_key( $document, array_flip( ShopSwitches::SWITCHES ) ), static fn( mixed $value ): bool => ShopSwitches::SHOP === $value ), 'and none is stored as the word the tab sent' );
		$read = $this->service( Kits::class )->kit( $kit->get_id() );
		self::assertSame( array( false, false, false, BoardView::Flat ), array( $read?->settings->guided, $read?->settings->swaps, $read?->settings->saves, $read?->settings->board ), 'this release reads the shop\'s values' );
		// 1.9.0 reads the values beside the list, so the tab's save writes the shop's there (ALL-A-1, D-2902).
		$before = KitSettings::fromDocument( $document );
		self::assertSame( array( false, false, false, BoardView::Flat ), array( $before->guided, $before->swaps, $before->saves, $before->board ), 'and so does 1.9.0, which passes the list over' );
		self::assertSame( array_fill_keys( array( 'view_graphic', 'own_graphic' ), false ), array_intersect_key( $document, array_flip( array( 'view_graphic', 'own_graphic' ) ) ), 'the two KitSettings does not read, stored off too' );
	}

	/**
	 * Sends the Build tab's fields for a kit, which saves with no notice and is read by the release before.
	 *
	 * @param \WC_Product          $kit    The kit.
	 * @param array<string, mixed> $fields The tab's fields, by name.
	 */
	private function savedAndRead( \WC_Product $kit, array $fields ): void {
		parse_str( http_build_query( $fields ), $sent );
		$_POST[ BuildTab::FIELD ] = wp_slash( $sent[ BuildTab::FIELD ] );
		$this->hooks()->save( $kit );
		$kit->save();
		self::assertSame( array(), array_values( \WC_Admin_Meta_Boxes::$meta_box_errors ), 'saved with no notice' );

		self::assertReadByTheReleaseBefore( $kit->get_id() );
	}

	/**
	 * Each of a kit's documents, as stored, passes the release before's schema for it.
	 *
	 * @param int $kit The kit's ID.
	 */
	private static function assertReadByTheReleaseBefore( int $kit ): void {
		clean_post_cache( $kit );
		foreach ( self::PREVIOUS as $key => $file ) {
			$stored = get_post_meta( $kit, $key, true );
			if ( in_array( $key, array( '_cbuild_picture', '_cbuild_layout' ), true ) && '' === $stored ) {
				// The release before reads a kit with no picture or layout, with the defaults.
				continue;
			}
			$schema = wp_json_file_decode( dirname( __DIR__ ) . '/Fixtures/previous-schemas/' . $file, array( 'associative' => true ) );
			self::assertIsArray( $schema, $file );
			self::assertIsString( $stored, $key );
			$valid = rest_validate_value_from_schema( json_decode( $stored, true ), $schema, $key );
			self::assertTrue( $valid, $key . ' fails the release before\'s schema: ' . ( is_wp_error( $valid ) ? $valid->get_error_message() : '' ) );
		}
	}

	// The release audit's UPD-7 (D-2281), carried to 1.10.0 (ALL-Q-1, D-2901) and 1.11.0: the shop's settings as this
	// release writes them, every one of its settings at its most or at a choice that is not the default, still pass the
	// release before's `cbuild_settings` schema, so 1.10.0's settings page reads and saves them. Each is saved through
	// its own port, as the settings page saves it: the uploads' ranges (1.9.0's seven and 1.10.0's free space to keep),
	// the print settings (1.11.0's seven, the floor among them) and the kit switches' defaults (1.10.0's twelve).
	public function test_the_shops_settings_with_every_setting_of_this_release_pass_the_schema_of_the_release_before(): void {
		$uploads = array();
		foreach ( GraphicSettings::RANGES as $key => [ , $most ] ) {
			$uploads[ $key ] = (string) $most;
		}
		$graphics = GraphicSettings::sent( $uploads, GraphicSettings::read( null ) );
		self::assertSame( array(), $graphics['wrong'] );
		self::assertNotNull( $graphics['settings'] );
		$this->service( GraphicTerms::class )->save( $graphics['settings'] );

		$printing = array(
			PrintSettings::BLEED_KEY   => '0.' . PrintSettings::BLEED_MOST,
			PrintSettings::REASONS_KEY => implode( "\n", array_fill( 0, PrintSettings::REASONS_MOST, str_repeat( 'r', PrintSettings::REASON_LONGEST ) ) ),
		);
		foreach ( PrintSettings::WHOLE as $key => [ , $most ] ) {
			$printing[ $key ] = (string) $most;
		}
		foreach ( PrintSettings::CHOICES as $key => $choices ) {
			$printing[ $key ] = (string) end( $choices );
		}
		self::assertEqualsCanonicalizing( PrintSettings::keys(), array_keys( $printing ), 'every print setting is sent' );
		$print = PrintSettings::sent( $printing, PrintSettings::read( null ) );
		self::assertSame( array(), $print['wrong'] );
		self::assertNotNull( $print['settings'] );
		self::assertSame( array(), array_intersect_assoc( $print['settings']->values, PrintSettings::read( null )->values ), 'and none at its default' );
		$this->service( PrintTerms::class )->save( $print['settings'] );

		$defaults = ShopSwitches::read( null );
		foreach ( ShopSwitches::SWITCHES as $key ) {
			$defaults = $defaults->with( $key, ShopSwitches::BOARD === $key ? BoardView::Flat->value : false );
		}
		$this->service( ShopDefaults::class )->save( $defaults );

		$stored = get_option( Options::SETTINGS );
		self::assertIsArray( $stored );
		self::assertSame( 3650, $stored['graphic_ordered_days'] ?? null, 'stored as sent' );
		self::assertSame( $print['settings']->values, array_intersect_key( $stored, $print['settings']->values ), 'the print settings, stored as sent' );
		self::assertSame( $defaults->toArray(), $stored[ ShopSwitches::SETTING ] ?? null, 'the switches\' defaults, whole' );
		$schema = wp_json_file_decode( dirname( __DIR__ ) . '/Fixtures/previous-schemas/settings.json', array( 'associative' => true ) );
		self::assertIsArray( $schema );
		$valid = rest_validate_value_from_schema( $stored, $schema, 'cbuild_settings' );
		self::assertTrue( $valid, 'cbuild_settings fails the release before\'s schema: ' . ( is_wp_error( $valid ) ? $valid->get_error_message() : '' ) );
	}
}
