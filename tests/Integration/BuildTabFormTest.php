<?php
/**
 * A kit's Build tab on the admin kit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTabHooks;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Adapter\KitProduct;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PluginFrench;

/**
 * M15's Build tab (#156, D-609; docs/research/admin-ux-2026.md, "2. The kit's Build tab"): the tab's server form, drawn
 * as it was, inside the admin kit's mount, which DataForm stands in front of in a card per section. Slots are open and
 * the rest shut with a summary of what they hold; a card with a refusal opens. Slots and Presets are shown as the
 * server draws them. Each field writes into the control the tab drew for it, by name, and keeps its id. The rules are
 * named by what they check, a slot a preset names says so and can't be removed, the layers are a list only moved, and
 * the trick buttons show as the 3D view is ticked (F53, #192).
 */
final class BuildTabFormTest extends IntegrationTestCase {

	public function tear_down(): void {
		unset( $_POST[ BuildTab::FIELD ], $GLOBALS['product_object'], $GLOBALS['post'] );
		\WC_Admin_Meta_Boxes::$meta_box_errors = array();
		wp_dequeue_script( 'cbuild-admin-build-tab' );
		wp_deregister_script( 'cbuild-admin-build-tab' );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	private function hooks(): BuildTabHooks {
		$tab = ( new BuildTab( $this->service( KitEditor::class ), $this->service( ShopSettings::class ) ) )->withPlace( $this->service( BuilderPlace::class ) );
		return new BuildTabHooks( static fn(): BuildTab => $tab );
	}

	/**
	 * The tab's panel as a later request draws it.
	 *
	 * @param \WC_Product $product The product on the screen.
	 */
	private function panel( \WC_Product $product ): string {
		clean_post_cache( $product->get_id() );
		$GLOBALS['product_object'] = wc_get_product( $product->get_id() );
		ob_start();
		$this->hooks()->panel();
		return (string) ob_get_clean();
	}

	/**
	 * The form's description, as the script reads it from the panel.
	 *
	 * @param string $panel The panel.
	 * @return array<string, mixed>
	 */
	private static function described( string $panel ): array {
		self::assertSame( 1, preg_match( '#<script type="application/json" class="cbuild-form__description">(.*?)</script>#s', $panel, $found ), 'the panel carries its description' );
		$described = json_decode( $found[1], true );
		self::assertIsArray( $described );
		return $described;
	}

	/**
	 * A field of the description.
	 *
	 * @param array<string, mixed> $described The description.
	 * @param string               $id        The field's id.
	 * @return array<string, mixed>
	 */
	private static function field( array $described, string $id ): array {
		foreach ( $described['fields'] as $field ) {
			if ( $id === $field['id'] ) {
				return $field;
			}
		}
		self::fail( "No field {$id}." );
	}

	/**
	 * A card of the description.
	 *
	 * @param array<string, mixed> $described The description.
	 * @param string               $id        The card's id.
	 * @return array<string, mixed>
	 */
	private static function card( array $described, string $id ): array {
		foreach ( $described['cards'] as $card ) {
			if ( $id === $card['id'] ) {
				return $card;
			}
		}
		self::fail( "No card {$id}." );
	}

	/**
	 * Send the tab with these in place of the fixtures' sections, as a shop manager, and let the save run.
	 *
	 * @param \WC_Product          $kit  The kit.
	 * @param array<string, mixed> $over The sections sent.
	 */
	private function send( \WC_Product $kit, array $over ): void {
		$slots = array();
		foreach ( KitDocuments::slots()['slots'] as $slot ) {
			$slots[] = array(
				'key'   => $slot['key'],
				'label' => $slot['label'],
				'units' => (string) $slot['units'],
			) + ( $slot['required'] ? array( 'required' => '1' ) : array() );
		}
		$_POST[ BuildTab::FIELD ] = wp_slash( $over + array( 'slots' => $slots, BuildTab::END => '1' ) );
		$this->hooks()->save( $kit );
		$kit->save();
	}

	/**
	 * The kit's settings as a later request reads them.
	 *
	 * @param \WC_Product $kit The kit.
	 * @return array<string, mixed>
	 */
	private static function settingsOf( \WC_Product $kit ): array {
		clean_post_cache( $kit->get_id() );
		$read = wc_get_product( $kit->get_id() );
		self::assertInstanceOf( KitProduct::class, $read );
		return $read->documents()[ Options::META_KIT_SETTINGS ] ?? array();
	}

	/**
	 * The kit's picture as a later request reads it.
	 *
	 * @param int $id The kit's ID.
	 * @return array<string, mixed>
	 */
	private static function picture( int $id ): array {
		clean_post_cache( $id );
		$kit = wc_get_product( $id );
		self::assertInstanceOf( KitProduct::class, $kit );
		$picture = $kit->documents()[ Options::META_KIT_PICTURE ];
		self::assertIsArray( $picture );
		return $picture;
	}

	public function test_the_tab_is_a_card_a_section_slots_open_the_rest_shut_with_what_they_hold(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$panel     = $this->panel( KitFactory::kit() );
		$described = self::described( $panel );

		self::assertSame( 'cbuild-kit-build', $described['id'] );
		self::assertSame(
			array(
				array( 'slots_card', true, null ),
				array( 'rules_card', false, 'rules_said' ),
				array( 'presets_card', false, 'presets_said' ),
				array( 'assembly_card', false, 'assembly_said' ),
				array( 'picture_card', false, 'picture_said' ),
				array( 'layout_card', false, 'layout_said' ),
				array( 'three_card', false, 'three_said' ),
				array( 'guide_card', false, 'guide_said' ),
				array( 'wheels_card', false, 'wheels_said' ),
			),
			array_map( static fn( array $card ): array => array( $card['id'], $card['open'], $card['summary'] ?? null ), $described['cards'] )
		);
		self::assertSame( array( 'slots' ), self::card( $described, 'slots_card' )['fields'] );
		self::assertSame( 'cbuild-kit-slots', self::field( $described, 'slots' )['drawn'], 'the slots as the server drew them, with their searches' );
		self::assertSame( 'cbuild-kit-presets', self::field( $described, 'presets' )['drawn'] );
		self::assertSame( '6 of 6 rules checked', self::field( $described, 'rules_said' )['value'] );
		self::assertSame( 'The 2D picture', self::field( $described, 'layout_said' )['value'] );
		self::assertSame( 'No 3D view', self::field( $described, 'three_said' )['value'] );
		self::assertSame( "The builder's sizes", self::field( $described, 'wheels_said' )['value'] );
		self::assertStringStartsWith( 'Quantities are always checked.', self::card( $described, 'rules_card' )['description'], "the rules' card says what no switch checks" );

		foreach ( $described['fields'] as $field ) {
			self::assertLessThanOrEqual( 140, mb_strlen( (string) ( $field['description'] ?? '' ) ), "{$field['id']}'s help is 140 characters at most" );
			if ( 'drawn' === ( $field['control'] ?? '' ) || true === ( $field['readOnly'] ?? false ) ) {
				continue;
			}
			// Each field writes into a control the tab drew for it, by its name, so the page with no script posts the same.
			$named = 'rows' === $field['type'] ? 'name="' . $field['name'] . '[' : 'name="' . $field['name'] . '"';
			self::assertStringContainsString( $named, $panel, "{$field['id']}'s control is on the page" );
		}
	}

	// The fr-ca project's run on a9555f3: the board view's help was 156 characters in French, so Field::help() threw and
	// the product editor stopped at the Build tab with a critical error (D-720). Every help, in the plugin's French.
	public function test_the_tab_draws_in_french_with_every_help_140_characters_at_most(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit = KitFactory::kit();
		$described = PluginFrench::during( fn(): array => self::described( $this->panel( $kit ) ) );
		self::assertStringStartsWith( 'La vue 3D', (string) self::field( $described, 'board_view' )['description'], 'in the plugin\'s French' );
		// M15's audit: each unit after a field in the plugin's French, "po" for inches, never English's "in".
		self::assertSame( 'po', self::field( $described, 'wheelbase' )['suffix'] ?? null, 'the wheelbase, in inches' );
		self::assertSame( 'po', self::field( $described, 'r1_range' )['suffix'] ?? null, 'the deck range tolerance, in inches' );
		self::assertSame( 'mm', self::field( $described, 'r3_low' )['suffix'] ?? null, 'a wheel limit, in millimetres' );
		self::assertSame( 'La suggestion pour %1$s' . "\u{00A0}" . 'mm est maintenant en position %2$d sur %3$d.', self::field( $described, 'r3_risers' )['moved'] ?? null, 'a riser suggestion moved, named with its unit in French, a no-break space before it (A12)' );
		$columns = array_column( self::field( $described, 'guide_rows' )['columns'] ?? array(), 'suffix', 'id' );
		self::assertSame( array( 'from' => 'po', 'to' => 'po' ), $columns, "the width guide's columns" );
		foreach ( array_merge( $described['fields'], $described['cards'] ) as $part ) {
			self::assertLessThanOrEqual( 140, mb_strlen( (string) ( $part['description'] ?? '' ) ), "{$part['id']}'s help is 140 characters at most" );
		}
	}

	// A translation the plugin does not ship (translate.wordpress.org, a shop's own .po or a gettext filter) can make a
	// help longer than the kit's 140 characters. The tab is drawn with it whole: a translator's length never stops a
	// shop's product editor (D-740). The plugin's own helps are held to the limit in CI (HelpLengthTest).
	public function test_a_translation_over_the_help_limit_is_drawn_whole_and_the_tab_still_opens(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit    = KitFactory::kit();
		$long   = mb_substr( str_repeat( 'Une aide traduite bien plus longue que la limite de la trousse. ', 6 ), 0, 300 );
		$helps  = array(
			'The 3D view is drawn from the parts\' sizes, true to scale with shapes simplified. Where a browser can\'t show it, the 2D picture stays.',
			'Quantities are always checked. Wheelbase and deck length change how a board turns, not whether it fits, so no rule checks them.',
		);
		$filter = static fn( string $translation, string $text, string $domain ): string => 'creative-skateboard-builder' === $domain && in_array( $text, $helps, true ) ? $long : $translation;
		add_filter( 'gettext', $filter, 10, 3 );
		try {
			$panel = $this->panel( $kit );
		} finally {
			remove_filter( 'gettext', $filter, 10 );
		}

		self::assertSame( 300, mb_strlen( $long ) );
		$described = self::described( $panel );
		self::assertSame( $long, self::field( $described, 'board_view' )['description'], "a field's help, whole" );
		self::assertSame( $long, self::card( $described, 'rules_card' )['description'], "a card's help, whole" );
		self::assertStringContainsString( 'name="' . self::field( $described, 'board_view' )['name'] . '"', $panel, 'and the tab drew its form' );
	}

	public function test_the_rules_are_named_by_what_they_check_and_their_settings_show_while_they_are_on(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$panel     = $this->panel( KitFactory::kit() );
		$described = self::described( $panel );

		self::assertSame(
			array( "Truck fits the deck's width", 'Mounting holes match', 'Wheels clear the trucks', 'Bolts are long enough', 'Bearings fit the wheels', 'Grip tape covers the deck' ),
			array_map( static fn( string $key ): string => self::field( $described, $key . '_on' )['label'], array( 'r1', 'r2', 'r3', 'r4', 'r5', 'r6' ) )
		);
		self::assertSame( array( 'r3_on' => array( 'true' ) ), self::field( $described, 'r3_low' )['visibleWhen'] );
		self::assertSame( array( 'r3_on' => array( 'true' ) ), self::field( $described, 'r3_risers' )['visibleWhen'] );
		// M16's review, A12: a move names the suggestion by its figure with its unit, through the unit's own pattern.
		self::assertSame( "The suggestion for %1\$s\u{a0}mm is now %2\$d of %3\$d.", self::field( $described, 'r3_risers' )['moved'] ?? null, 'a riser suggestion moved is named with its unit' );
		self::assertDoesNotMatchRegularExpression( '/>R[1-8][.,] /', $panel, 'no rule is a number, on the page with no script either' );
		self::assertStringContainsString( "Truck fits the deck's width", $panel );
	}

	public function test_a_refusal_opens_its_card_and_says_what_to_put_right_on_its_field(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit = KitFactory::kit();
		$this->send( $kit, array( 'settings' => array( 'lead_days' => '4-2' ) ) );

		$described = self::described( $this->panel( $kit ) );
		self::assertTrue( self::card( $described, 'assembly_card' )['open'], 'the card that holds it opens' );
		self::assertFalse( self::card( $described, 'picture_card' )['open'], 'and no other' );
		self::assertSame(
			array( 'lead_days' => 'type a number of business days, such as 2, or a range with the fewer first, such as 2-4.' ),
			$described['errors'],
			"on its field, without the field's name, which the summary says"
		);
	}

	public function test_a_problem_inside_a_part_the_server_drew_opens_it_with_the_whole_sentence(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit   = KitFactory::kit();
		$slots = array();
		foreach ( KitDocuments::slots()['slots'] as $slot ) {
			$slots[] = array(
				'key'   => $slot['key'],
				'label' => $slot['label'],
				'units' => (string) $slot['units'],
			);
		}
		$slots[2]['units']        = 'four';
		$_POST[ BuildTab::FIELD ] = wp_slash(
			array(
				'slots'      => $slots,
				BuildTab::END => '1',
			)
		);
		$this->hooks()->save( $kit );
		$kit->save();

		$described = self::described( $this->panel( $kit ) );
		self::assertSame( array( 'slots' => 'The Wheels slot, Units per build: this is not a value the field takes.' ), $described['errors'] );
	}

	public function test_a_slot_a_preset_names_says_which_and_cannot_be_ticked_to_be_removed(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit   = KitFactory::kit(
			'Complete',
			array(
				Options::META_KIT_PRESETS => array(
					'schema_version' => 1,
					'presets'        => array(
						array(
							'name'  => 'Street',
							'picks' => array( 'deck' => 1 ),
						),
						array(
							'name'  => 'Park',
							'picks' => array(
								'deck'   => 1,
								'wheels' => 2,
							),
						),
					),
				),
			)
		);
		$panel = $this->panel( $kit );

		self::assertStringNotContainsString( 'id="cbuild-kit-slots-0-remove"', $panel, 'the deck is named by both' );
		self::assertStringContainsString( 'The presets &quot;Street&quot; and &quot;Park&quot; name this slot, so it cannot be removed.', $panel );
		self::assertStringNotContainsString( 'id="cbuild-kit-slots-2-remove"', $panel );
		self::assertStringContainsString( 'The preset &quot;Park&quot; names this slot, so it cannot be removed.', $panel );
		self::assertStringContainsString( 'id="cbuild-kit-slots-1-remove"', $panel, 'the trucks, which none names, can be' );
	}

	public function test_the_trick_buttons_are_drawn_hidden_till_the_3d_view_is_on_and_shown_as_it_is_ticked(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit   = KitFactory::kit();
		$panel = $this->panel( $kit );

		self::assertMatchesRegularExpression( '#<p class="form-field" hidden>(?:(?!</p>).)*id="cbuild-kit-settings-tricks"#s', $panel, 'drawn, hidden, on a kit whose 3D view is off' );
		$described = self::described( $panel );
		self::assertSame( array( 'follow_shop' => array( 'false' ), 'board_view' => array( '3d', 'both', 'shop' ) ), self::field( $described, 'tricks' )['visibleWhen'], 'F53: shown the moment the board\'s view includes 3D (D-690), the shop\'s default both among them (D-2543), while the kit sets its own (#347, D-3270)' );
		self::assertSame( 'The 2D picture', self::field( $described, 'layout_said' )['value'] );

		foreach ( array(
			'3d'   => 'Opens in 3D',
			'both' => 'The 2D picture and View in 3D',
		) as $view => $said ) {
			$this->send( $kit, array( 'settings' => array( 'board_view' => $view ) ) );
			$panel = $this->panel( $kit );
			self::assertMatchesRegularExpression( '#<p class="form-field">(?:(?!</p>).)*id="cbuild-kit-settings-tricks"#s', $panel, $view . ': shown with no script once it is saved' );
			self::assertSame( $said, self::field( self::described( $panel ), 'layout_said' )['value'], $view );
		}
	}

	// L2-5 of milestone 18 (D-1904, D-1951): the 3D view card, after Layout, each of the view's controls a switch on for
	// a kit that never set it, each kept as saved and kept where a form does not send it, and where the view opens
	// offering only the views left on.
	public function test_the_3d_view_card_saves_each_control_and_opens_only_on_a_view_left_on(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit       = KitFactory::kit();
		$panel     = $this->panel( $kit );
		$described = self::described( $panel );
		$keys      = array( 'trick_ollie', 'trick_kickflip', 'trick_heelflip', 'trick_shove_it', 'trick_360_flip', 'view_zoom', 'view_pan', 'view_top', 'view_under', 'view_side', 'view_graphic' );

		self::assertSame( array( 'tricks', ...array_slice( $keys, 0, 5 ), ...array_slice( $keys, 5 ), 'view_3d_opens', 'ar' ), self::card( $described, 'three_card' )['fields'] );
		self::assertSame( '3D view', self::card( $described, 'three_card' )['label'] );
		foreach ( $keys as $key ) {
			self::assertSame( '1', self::field( $described, $key )['value'] ?? null, $key . ': on for a kit that never set it' );
			// From 1.10.0 the close up is the shop's default or the kit's own, a list (D-2543).
			$on = 'view_graphic' === $key ? '<select[^>]*id="cbuild-kit-settings-view_graphic"(?:(?!</select>).)*<option value="1"\s+selected' : 'id="cbuild-kit-settings-' . $key . '"[^>]*checked';
			self::assertMatchesRegularExpression( '#<p class="form-field" hidden>(?:(?!</p>).)*' . $on . '#s', $panel, $key . ': drawn hidden and on with no script on a 2D kit' );
		}
		self::assertSame( array( 'board_view' => array( '3d', 'both', 'shop' ), 'tricks' => array( '1', 'shop' ) ), self::field( $described, 'trick_ollie' )['visibleWhen'], 'the Trick buttons on, the kit\'s own or the shop\'s (D-2543)' );

		$this->send( $kit, array( 'settings' => array( 'board_view' => '3d', 'trick_kickflip' => '0', 'view_pan' => '0', 'view_top' => '0', 'view_3d_opens' => 'top' ) ) );
		$stored = self::settingsOf( $kit );
		self::assertSame( array( false, false, false ), array( $stored['trick_kickflip'] ?? null, $stored['view_pan'] ?? null, $stored['view_top'] ?? null ), 'each stored as a boolean' );
		$read = KitSettings::fromDocument( $stored );
		self::assertSame( array( 'ollie', 'heelflip', 'pop-shove-it', '360-flip' ), $read->controls->tricks() );
		self::assertSame( array( true, false ), array( $read->controls->zoom, $read->controls->pan ) );
		self::assertSame( 'build', $read->view3dOpens, 'Top off: the view opens on the build (D-1951)' );
		self::assertSame( 'top', $stored['view_3d_opens'] ?? null, 'the stored choice kept, for Top turned on again' );

		$panel     = $this->panel( $kit );
		$described = self::described( $panel );
		// Every place, each offered while its button is on, so the kit lists the views left on and follows the
		// switches as they change (#260, D-2173).
		$places = self::field( $described, 'view_3d_opens' )['elements'];
		self::assertSame( array( 'build', 'graphic', 'top' ), array_column( $places, 'value' ) );
		self::assertSame( array( 'view_top' => array( 'true' ) ), $places[2]['when'] ?? null );
		self::assertSame( '', self::field( $described, 'view_top' )['value'] ?? null, 'only the views left on: Top is off, so the kit lists it not' );
		self::assertSame( 'build', self::field( $described, 'view_3d_opens' )['value'] );
		self::assertSame( '3 controls off', self::field( $described, 'three_said' )['value'] );
		self::assertMatchesRegularExpression( '#<p class="form-field">(?:(?!</p>).)*id="cbuild-kit-settings-view_pan"#s', $panel, 'shown with no script once 3D is saved' );
		self::assertDoesNotMatchRegularExpression( '#id="cbuild-kit-settings-view_pan"[^>]*checked#', $panel, 'unticked as saved' );
		self::assertDoesNotMatchRegularExpression( '#id="cbuild-kit-settings-view_3d_opens"(?:(?!</select>).)*value="top"#s', $panel, 'and no Top with no script' );

		$this->send( $kit, array( 'settings' => array( 'board_view' => '3d' ) ) );
		self::assertFalse( self::settingsOf( $kit )['view_pan'] ?? null, 'a form without it keeps the kit\'s' );
		$this->send( $kit, array( 'settings' => array( 'board_view' => '3d', 'tricks' => '0' ) ) );
		self::assertMatchesRegularExpression( '#<p class="form-field" hidden>(?:(?!</p>).)*id="cbuild-kit-settings-trick_ollie"#s', $this->panel( $kit ), 'a trick waits, with no script, for the Trick buttons' );
		$this->send( $kit, array( 'settings' => array( 'board_view' => '3d', 'view_pan' => '1', 'view_top' => '1' ) ) );
		self::assertSame( 'top', self::field( self::described( $this->panel( $kit ) ), 'view_3d_opens' )['value'], 'Top on again: the view opens there as stored' );
	}

	// See it at real size (1.6.0, D-909): a switch in the 3D view card right after where the 3D view opens, on for a kit
	// that says nothing, shown the moment the board's view includes 3D, drawn hidden with no script till it is saved so,
	// and posting what the kit has. Only a boolean is stored, and a form without it keeps the kit's.
	public function test_see_it_at_real_size_is_a_switch_after_where_the_3d_view_opens_shown_with_3d(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit       = KitFactory::kit();
		$panel     = $this->panel( $kit );
		$described = self::described( $panel );
		$field     = self::field( $described, 'ar' );

		self::assertSame( 'See it at real size', $field['label'] );
		self::assertSame( 'On phones that can, a button in the 3D view shows the board at real size. On a computer it shows a code to open it on a phone.', $field['description'] ?? null );
		self::assertSame( '1', $field['value'] ?? null, 'on, for a kit saved before 1.6.0' );
		self::assertSame( array( 'follow_shop' => array( 'false' ), 'board_view' => array( '3d', 'both', 'shop' ) ), $field['visibleWhen'], 'with 3D, while the kit sets its own (#347, D-3270)' );
		$three = self::card( $described, 'three_card' )['fields'];
		self::assertSame( array_search( 'view_3d_opens', $three, true ) + 1, array_search( 'ar', $three, true ), 'after where the 3D view opens' );
		self::assertMatchesRegularExpression( '#<p class="form-field" hidden>(?:(?!</p>).)*<select[^>]*id="cbuild-kit-settings-ar"(?:(?!</select>).)*<option value="1"\s+selected#s', $panel, 'drawn hidden and on with no script, on a kit whose 3D view is off; from 1.10.0 a list (D-2543)' );

		$this->send( $kit, array( 'settings' => array( 'board_view' => '3d', 'ar' => '0' ) ) );
		$panel = $this->panel( $kit );
		self::assertMatchesRegularExpression( '#<p class="form-field">(?:(?!</p>).)*id="cbuild-kit-settings-ar"#s', $panel, 'shown with no script once 3D is saved' );
		self::assertMatchesRegularExpression( '#<select[^>]*id="cbuild-kit-settings-ar"(?:(?!</select>).)*<option value="0"\s+selected#s', $panel, 'off as saved' );
		self::assertFalse( KitSettings::fromDocument( self::settingsOf( $kit ) )->ar );

		$this->send( $kit, array( 'settings' => array( 'board_view' => '3d' ) ) );
		self::assertFalse( self::settingsOf( $kit )['ar'] ?? null, 'a form without it keeps the kit\'s' );
		$this->send( $kit, array( 'settings' => array( 'board_view' => '3d', 'ar' => array( '1' ) ) ) );
		self::assertFalse( self::settingsOf( $kit )['ar'] ?? null, 'a list sent is unticked, stored as a boolean' );
		$this->send( $kit, array( 'settings' => array( 'board_view' => '3d', 'ar' => '1' ) ) );
		self::assertTrue( self::settingsOf( $kit )['ar'] ?? null );
	}

	// Board view (1.5.0, #156, D-690): a radio group in the Layout card in place of the 3D view's switch, its three views
	// in order, and the value the kit reads. The trick buttons and where the view opens are the 3D view card's (D-1904).
	public function test_the_board_view_is_a_radio_group_of_three_in_place_of_the_3d_views_switch(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit       = KitFactory::kit();
		$described = self::described( $this->panel( $kit ) );
		$field     = self::field( $described, 'board_view' );
		self::assertSame( 'Board view', $field['label'] );
		self::assertSame( 'radio', $field['control'] ?? null );
		self::assertSame( '2d', $field['value'] ?? null, 'the 2D picture, for a kit saved before 1.4.0' );
		self::assertSame(
			array(
				array( 'value' => 'shop', 'label' => 'Shop default (Both: the 2D picture with View in 3D)' ),
				array( 'value' => '2d', 'label' => '2D picture' ),
				array( 'value' => '3d', 'label' => '3D view: the board opens in 3D' ),
				array( 'value' => 'both', 'label' => 'Both: the 2D picture with View in 3D' ),
			),
			array_map( static fn( array $element ): array => array( 'value' => $element['value'], 'label' => $element['label'] ), $field['elements'] )
		);
		$layout = self::card( $described, 'layout_card' )['fields'];
		self::assertNotContains( 'view_3d', $layout, 'the switch it replaces' );
		self::assertSame( array(), array_intersect( array( 'tricks', 'view_3d_opens', 'ar' ), $layout ), 'the 3D view card\'s from 1.8.0 (D-1904)' );

		foreach ( array(
			'1.4.0, the 3D view on' => array( array( 'view_3d' => '1' ), 'both' ),
			'the 3D view'           => array( array( 'board_view' => '3d' ), '3d' ),
			'the 2D picture'        => array( array( 'board_view' => '2d' ), '2d' ),
		) as $case => [ $settings, $value ] ) {
			$this->send( $kit, array( 'settings' => $settings ) );
			self::assertSame( $value, self::field( self::described( $this->panel( $kit ) ), 'board_view' )['value'] ?? null, $case );
		}
	}

	// The options audit's T2 (D-660): where the 3D view opens, a choice of three after the view buttons, shown as the
	// 3D view is ticked, and written into the server's select.
	public function test_where_the_3d_view_opens_is_a_choice_shown_as_the_3d_view_is_ticked(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit       = KitFactory::kit();
		$described = self::described( $this->panel( $kit ) );
		$field     = self::field( $described, 'view_3d_opens' );

		self::assertSame( 'The 3D view opens on', $field['label'] );
		self::assertSame( 'select', $field['control'] ?? null );
		self::assertSame( 'build', $field['value'] ?? null, 'the build, for a kit saved before 1.5.0' );
		self::assertSame(
			array( 'build', 'graphic', 'top' ),
			array_column( $field['elements'], 'value' )
		);
		self::assertSame( array( 'board_view' => array( '3d', 'both', 'shop' ) ), $field['visibleWhen'] );
		$three = self::card( $described, 'three_card' )['fields'];
		self::assertSame( array_search( 'view_graphic', $three, true ) + 1, array_search( 'view_3d_opens', $three, true ), 'after the view buttons it lists (D-1904)' );

		$this->send( $kit, array( 'settings' => array( 'view_3d' => '1', 'view_3d_opens' => 'top' ) ) );
		self::assertSame( 'top', self::field( self::described( $this->panel( $kit ) ), 'view_3d_opens' )['value'] );
	}

	public function test_the_layers_are_a_list_only_moved_saved_in_the_order_it_posts(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit    = KitFactory::kit();
		$layers = self::field( self::described( $this->panel( $kit ) ), 'layers' );

		self::assertSame( 'rows', $layers['type'] );
		self::assertTrue( $layers['fixed'] ?? false, 'only moved: no slot is added or taken out' );
		self::assertSame( '%1$s is now layer %2$d of %3$d, from the bottom.', $layers['moved'] ?? null, 'a move is said, as the Slots say theirs (#203)' );
		self::assertSame( 'cbuild_kit[picture][layers]', $layers['name'] );
		self::assertSame( array( 'deck', 'grip', 'trucks', 'wheels' ), array_column( $layers['rows'], 'slot' ) );
		// The walkthrough of M15, finding 2: the closed card's summary names the layers in the order they are drawn.
		self::assertSame( 'From the bottom: Deck, Grip, Trucks and Wheels', self::field( self::described( $this->panel( $kit ) ), 'picture_said' )['value'] );

		$this->send(
			$kit,
			array(
				'picture' => array(
					'layers'    => array( array( 'slot' => 'grip' ), array( 'slot' => 'deck' ), array( 'slot' => 'wheels' ), array( 'slot' => 'trucks' ) ),
					'wheelbase' => '',
				),
			)
		);
		self::assertSame( array(), array_values( \WC_Admin_Meta_Boxes::$meta_box_errors ) );
		self::assertSame( array( 'grip', 'deck', 'wheels', 'trucks' ), self::picture( $kit->get_id() )['order'] );
		self::assertSame( 'From the bottom: Grip, Deck, Wheels and Trucks', self::field( self::described( $this->panel( $kit ) ), 'picture_said' )['value'] );
	}

	/**
	 * Layers no form posts: what is not a row is no layer, a slot sent twice keeps its first place.
	 *
	 * @return array<string, array{mixed, list<string>}>
	 */
	public static function hostile_layers(): array {
		return array(
			'a slot twice'         => array( array( array( 'slot' => 'wheels' ), array( 'slot' => 'deck' ), array( 'slot' => 'wheels' ) ), array( 'wheels', 'deck' ) ),
			'rows that are not'    => array( array( 'deck', array( 'slot' => 'trucks' ), null, 7 ), array( 'trucks' ) ),
			'a slot that is a list' => array( array( array( 'slot' => array( 'deck' ) ), array( 'slot' => 'grip' ) ), array( 'grip' ) ),
			'a row with no slot'   => array( array( array( 'name' => 'deck' ), array( 'slot' => '' ), array( 'slot' => 'deck' ) ), array( 'deck' ) ),
			'not a list'           => array( 'deck', array() ),
		);
	}

	/**
	 * A hostile post of the layers saves no more than the slots it names, once each.
	 *
	 * @dataProvider hostile_layers
	 *
	 * @param mixed        $sent  The layers sent.
	 * @param list<string> $order The order they save.
	 */
	public function test_layers_no_form_posts_are_read_as_no_more_than_they_say( mixed $sent, array $order ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$kit = KitFactory::kit();
		$this->send(
			$kit,
			array(
				'picture' => array(
					'layers'    => $sent,
					'wheelbase' => '',
				),
			)
		);
		self::assertSame( $order, self::picture( $kit->get_id() )['order'] );
	}

	public function test_the_kit_loads_on_a_kits_screen_alone(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$simple = new \WC_Product_Simple();
		$simple->set_name( 'A deck' );
		$simple->save();
		set_current_screen( 'product' );

		$GLOBALS['post'] = get_post( $simple->get_id() );
		$this->hooks()->styles();
		self::assertFalse( wp_script_is( 'cbuild-admin-build-tab', 'enqueued' ), 'no kit on a product that is not one' );

		$GLOBALS['post'] = get_post( KitFactory::kit()->get_id() );
		$this->hooks()->styles();
		self::assertTrue( wp_script_is( 'cbuild-admin-build-tab', 'enqueued' ), "the kit on a kit's screen" );
		$deps = wp_scripts()->registered['cbuild-admin-build-tab']->deps;
		foreach ( array( 'jquery-ui-sortable', 'wc-admin-product-meta-boxes', 'media-views' ) as $handle ) {
			self::assertContains( $handle, $deps, "after the product screen's {$handle}" );
		}
	}

	// Cowork's 1.10.0 review, #347 (D-3270): a kit set up before 1.10.0 keeps each feature as its own (D-2495, D-2542),
	// so the shop's defaults reach none of it until its Build tab says Shop default on each of twelve lists. The Layout
	// card has one box, Use the shop's defaults, that puts every feature onto them.
	public function test_one_box_in_the_layout_card_puts_every_feature_on_the_shops_defaults(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		// A kit as the update to 1.10.0 left it: every switch its own (D-2542), two of them off.
		$kit = KitFactory::kit(
			'Kit set up before 1.10.0',
			array(
				Options::META_KIT_SETTINGS => array(
					'schema_version'     => 1,
					ShopSwitches::FOLLOWS => array(),
					'guide'              => false,
					'tricks'             => false,
				),
			)
		);

		$panel  = $this->panel( $kit );
		$fields = array_column( self::described( $panel )['fields'], null, 'id' );
		self::assertArrayHasKey( 'follow_shop', $fields, 'the Layout card has the box' );
		self::assertSame( array( 'Use the shop\'s defaults', '', 'boolean' ), array( $fields['follow_shop']['label'], $fields['follow_shop']['value'], $fields['follow_shop']['type'] ), 'unticked: the kit sets its own' );
		$cards  = array_column( self::described( $panel )['cards'], 'fields', 'id' );
		$layout = $cards['layout_card'];
		self::assertSame( array_search( 'start_button', $layout, true ) - 1, array_search( 'follow_shop', $layout, true ), 'just before the first feature' );
		foreach ( ShopSwitches::SWITCHES as $key ) {
			self::assertSame( array( 'false' ), $fields[ $key ]['visibleWhen']['follow_shop'] ?? null, $key . ': its list gives way to the box while it is ticked' );
		}
		self::assertMatchesRegularExpression( '#<input\s+type="checkbox"\s+class="checkbox"\s+id="cbuild-kit-settings-follow_shop"\s+name="cbuild_kit\[settings\]\[follow_shop\]"\s+value="1"#', $panel, 'with no script, a box' );
		self::assertDoesNotMatchRegularExpression( '#id="cbuild-kit-settings-follow_shop"[^>]*checked#', $panel, 'unticked' );
		self::assertStringContainsString( 'Ticked, every feature in this card and the 3D view card follows the shop&#039;s defaults, whatever its own list says.', $panel );

		// Ticked, with each list as the kit had it: every feature follows the shop, at the shop's values.
		$this->send(
			$kit,
			array(
				'settings' => array(
					'follow_shop' => '1',
					'guide'       => '0',
					'tricks'      => '0',
					'board_view'  => '2d',
				),
			)
		);
		self::assertSame( array(), array_values( \WC_Admin_Meta_Boxes::$meta_box_errors ) );
		$written = self::settingsOf( $kit );
		self::assertSame( ShopSwitches::SWITCHES, $written[ ShopSwitches::FOLLOWS ] ?? null, 'all twelve follow the shop' );
		self::assertSame( array( true, true ), array( $written['guide'] ?? null, $written['tricks'] ?? null ), 'written with the shop\'s values, the plugin\'s on' );
		self::assertArrayNotHasKey( 'follow_shop', $written, 'the box is a step, not a setting' );
		$panel  = $this->panel( $kit );
		$fields = array_column( self::described( $panel )['fields'], null, 'id' );
		self::assertSame( '1', $fields['follow_shop']['value'], 'the box reads ticked while every feature follows' );
		self::assertSame( 'shop', $fields['guide']['value'] );
		self::assertMatchesRegularExpression( '#id="cbuild-kit-settings-follow_shop"[^>]*checked#', $panel );

		// Unticked, the lists decide again: one of its own, and the box unticked.
		$this->send( $kit, array( 'settings' => array( 'guide' => '0' ) ) );
		$written = self::settingsOf( $kit );
		self::assertSame( array_values( array_diff( ShopSwitches::SWITCHES, array( 'guide' ) ) ), $written[ ShopSwitches::FOLLOWS ] ?? null );
		self::assertFalse( $written['guide'] ?? null );
		self::assertSame( '', array_column( self::described( $this->panel( $kit ) )['fields'], null, 'id' )['follow_shop']['value'] );

		// Anything but a tick is not one.
		$this->send( $kit, array( 'settings' => array( 'follow_shop' => 'yes' ) ) );
		self::assertNotContains( 'guide', self::settingsOf( $kit )[ ShopSwitches::FOLLOWS ] ?? null );
	}
}
