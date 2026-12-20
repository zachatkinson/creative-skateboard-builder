<?php
/**
 * WooCommerce > Settings > Builder on the admin kit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Settings\PrintTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\GraphicTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\SwitchTermFields;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\SettingsPage;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * M15's Settings screen (#156, D-608; docs/research/admin-ux-2026.md, "1. Settings"): the tab's server form, drawn as
 * it was, inside the admin kit's mount, which DataForm stands in front of in four cards. Where specs come from and
 * Builds are open; New kits and Advanced: visitor requests start shut with a summary. The mapping is a list of rows
 * whose Unit shows only for a length and whose modal refuses a line another already holds; which source wins is a
 * fixed set of the three sources, only moved. One Save, WooCommerce's, all or nothing: the server decides.
 */
final class SettingsFormTest extends IntegrationTestCase {

	public function set_up(): void {
		parent::set_up();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
		require_once WC_ABSPATH . 'includes/admin/settings/class-wc-settings-page.php';
	}

	public function tear_down(): void {
		unset( $_POST['cbuild_mapping'], $_POST['cbuild_order'], $_POST['cbuild_terms'], $_REQUEST['_wpnonce'] );
		delete_option( Options::SETTINGS );
		delete_option( Options::REINDEX );
		parent::tear_down();
	}

	private function page(): SettingsPage {
		return new SettingsPage( $this->service( ShopSettings::class ), $this->service( SettingsEditor::class ) );
	}

	/**
	 * Send the form as a shop manager, slashed as WordPress's superglobals are.
	 *
	 * @param array<mixed> $lines The mapping's lines.
	 * @param array<mixed> $order The order, as either form posts it.
	 */
	private function send( array $lines, array $order ): SettingsPage {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$_POST['cbuild_mapping'] = wp_slash( $lines );
		$_POST['cbuild_order']   = wp_slash( $order );
		$_REQUEST['_wpnonce']    = wp_create_nonce( 'woocommerce-settings' );
		$page                    = $this->page();
		$page->save();
		return $page;
	}

	/**
	 * A field of the form, as the script reads it.
	 *
	 * @param SettingsPage $page The tab.
	 * @param string       $id   The field's id.
	 * @return array<string, mixed>
	 */
	private static function field( SettingsPage $page, string $id ): array {
		foreach ( $page->form()->toArray()['fields'] as $field ) {
			if ( $id === $field['id'] ) {
				return $field;
			}
		}
		self::fail( "No field {$id}." );
	}

	public function test_the_tab_is_described_in_seven_cards_most_used_first_the_rare_ones_shut(): void {
		$form = $this->page()->form()->toArray();

		self::assertSame( 'cbuild-settings', $form['id'] );
		self::assertFalse( $form['leave'], "WooCommerce's settings warn before they are left: the kit adds no second warning" );
		$cards = array_map( static fn( array $card ): array => array( $card['id'], $card['fields'], $card['summary'] ?? null ), $form['cards'] );
		self::assertSame(
			array(
				array( 'specs', array( 'mapping', 'order' ), null ),
				array( 'pricing', array( 'discount', 'coupons', 'recommended' ), null ),
				array( 'kits', array( 'default_on', 'fee', 'lead_time', 'returns_notice' ), 'kits_said' ),
				array( 'switches', array( 'switch_start_button', 'switch_swaps', 'switch_guide', 'switch_picks', 'switch_ratings', 'switch_board_view', 'switch_tricks', 'switch_view_graphic', 'switch_ar', 'switch_save_build', 'switch_build_link', 'switch_own_graphic' ), 'switches_said' ),
				array( 'graphics', array( 'graphic_megabytes', 'graphic_megapixels', 'graphic_count', 'graphic_hourly', 'graphic_site_count', 'graphic_unordered_days', 'graphic_ordered_days', 'graphic_space_margin' ), 'graphics_said' ),
				array( 'printing', array( 'graphic_print_dpi', 'graphic_least_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_bleed', 'graphic_refusals', 'graphic_refusals_own' ), 'printing_said' ),
				array( 'requests', array( 'rate', 'header' ), 'requests_said' ),
			),
			$cards
		);
		// The admin styling research's Should 3 (M16's review, S12): an open card has no toggle; a shut one has.
		self::assertSame( array( false, false, null, null, null, null, null ), array_map( static fn( array $card ): ?bool => $card['collapsible'] ?? null, $form['cards'] ) );
		foreach ( $form['fields'] as $field ) {
			self::assertLessThanOrEqual( 140, mb_strlen( (string) ( $field['description'] ?? '' ) ), "{$field['id']}'s help is 140 characters at most" );
		}
	}

	// The walkthrough of M15, finding 10: the shut cards said "0" and "120", the bare values of their first fields.
	public function test_the_shut_cards_say_what_they_hold_in_words_with_their_units(): void {
		self::assertSame( '$0.00 fee', self::field( $this->page(), 'kits_said' )['value'] );
		self::assertSame( '120 requests a minute from one address', self::field( $this->page(), 'requests_said' )['value'] );
		self::assertSame( '25 MB a file, kept 7 days', self::field( $this->page(), 'graphics_said' )['value'], 'the graphics\' card, from 1.9.0 (D-2112), at the defaults of D-3080' );
		self::assertSame( '11 of 11 features are on', self::field( $this->page(), 'switches_said' )['value'], 'the kits\' features\' card, from 1.10.0 (D-2544)' );

		$_POST['cbuild_terms'] = wp_slash( array( 'default_on' => '1', 'fee' => '15', 'rate' => '60' ) + array_fill_keys( array( 'discount', 'coupons', 'recommended', 'lead_time', 'returns_notice', 'header' ), '' ) );
		$page                  = $this->send( array(), array( 'chart', 'field', 'attribute' ) );
		self::assertSame( 'Chosen at the start, $15.00 fee', self::field( $page, 'kits_said' )['value'] );
	}

	// The walkthrough of M15, finding 13: the page with no script named and ordered its sections apart from the cards.
	public function test_the_page_with_no_script_names_and_orders_its_sections_as_the_cards(): void {
		$titles = array_column( array_filter( $this->page()->get_settings_for_section( '' ), static fn( array $one ): bool => 'title' === $one['type'] ), 'title' );
		$cards  = array_column( $this->page()->form()->toArray()['cards'], 'label' );
		self::assertSame( $cards, array_values( $titles ) );
	}

	public function test_the_mapping_is_a_list_whose_unit_shows_for_a_length_and_whose_lines_are_kept_apart(): void {
		$this->send(
			array(
				array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => 'mm' ),
				array( 'attribute' => 'pa_holes', 'spec' => 'hole_pattern', 'unit' => '' ),
			),
			array( 'table', 'field', 'attribute' )
		);
		$mapping = self::field( $this->page(), 'mapping' );

		self::assertSame( 'rows', $mapping['type'] );
		self::assertSame( 'cbuild_mapping', $mapping['name'] );
		self::assertSame( 50, $mapping['max'], 'Add is turned off at 50' );
		self::assertSame(
			array(
				array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => 'mm' ),
				array( 'attribute' => 'pa_holes', 'spec' => 'hole_pattern', 'unit' => '' ),
			),
			$mapping['rows'],
			'the lines as saved, with no blank lines: the table adds them'
		);
		self::assertSame( array( '[attribute]', '[spec]', '[unit]' ), array_column( $mapping['columns'], 'name' ) );
		$lengths = $mapping['columns'][2]['visibleWhen']['spec'];
		self::assertContains( 'deck_width', $lengths );
		self::assertContains( 'wheel_diameter', $lengths );
		self::assertNotContains( 'hole_pattern', $lengths, 'no unit for a spec that is not a length' );
		self::assertSame( array( 'attribute', 'spec' ), $mapping['distinct']['columns'] );
		self::assertSame( 'This attribute already feeds this spec.', $mapping['distinct']['message'] );
		self::assertSame( 190, $mapping['columns'][0]['rules']['maxLength'] ?? null );
	}

	public function test_which_source_wins_is_a_fixed_set_of_the_three_sources_in_the_order_saved(): void {
		$this->send( array(), array( 'field', 'attribute', 'table' ) );
		$order = self::field( $this->page(), 'order' );

		self::assertSame( 'cbuild_order', $order['name'] );
		self::assertTrue( $order['fixed'], 'only moved, so no source can be named twice' );
		self::assertSame( '%1$s is now source %2$s of %3$s.', $order['moved'] ?? null, 'a move is said, as the Build tab\'s Slots say theirs (#203)' );
		self::assertSame( array( array( 'source' => 'field' ), array( 'source' => 'attribute' ), array( 'source' => 'table' ) ), $order['rows'] );
		self::assertSame( 3, $order['max'] );
	}

	public function test_the_kits_rows_for_the_order_save_as_the_no_script_selects_do(): void {
		$this->send( array(), array( array( 'source' => 'attribute' ), array( 'source' => 'table' ), array( 'source' => 'field' ) ) );
		self::assertSame( array( 'attribute', 'table', 'field' ), $this->service( ShopSettings::class )->sourceOrder()->names() );
	}

	/**
	 * Orders a hostile form could send.
	 *
	 * @return iterable<string, array{array<mixed>}>
	 */
	public static function hostile_orders(): iterable {
		yield 'a source twice' => array( array( array( 'source' => 'field' ), array( 'source' => 'field' ), array( 'source' => 'table' ) ) );
		yield 'a source that is none' => array( array( array( 'source' => 'field' ), array( 'source' => 'table' ), array( 'source' => 'other' ) ) );
		yield 'a row inside a row' => array( array( array( 'source' => array( 'field' ) ), array( 'source' => 'table' ), array( 'source' => 'attribute' ) ) );
		yield 'a row with no source' => array( array( array( 'colour' => 'field' ), array( 'source' => 'table' ), array( 'source' => 'attribute' ) ) );
		yield 'two sources' => array( array( array( 'source' => 'field' ), array( 'source' => 'table' ) ) );
	}

	/**
	 * @dataProvider hostile_orders
	 *
	 * @param array<mixed> $order The order sent.
	 */
	public function test_an_order_a_hostile_form_sends_saves_nothing_and_is_named_on_its_list( array $order ): void {
		$page = $this->send( array( array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => '' ) ), $order );

		self::assertFalse( get_option( Options::SETTINGS ), 'all or nothing: the mapping is not saved either' );
		self::assertSame( 'Put each source in one place: first, second and third.', $page->form()->toArray()['errors']['order'] ?? null );
	}

	/**
	 * The 1.6.0 cohesion review's §1.3 (D-1181): each card's title and terms are said once, and each refusal is routed
	 * once. The page's sections and the kit's cards hold the same terms in the same order, and the page's fields and
	 * the kit's say each refusal in the same words.
	 */
	public function test_the_page_and_the_kit_hold_the_same_terms_per_card_and_say_each_refusal_alike(): void {
		$page  = $this->page();
		$form = $page->form()->toArray();
		// A line the kit only says (`Field::says()`), such as the plugin's own reasons under theirs (#363), has no control on the page.
		$read  = array_column( array_filter( $form['fields'], static fn( array $field ): bool => true === ( $field['readOnly'] ?? false ) && ! isset( $field['source'] ) ), 'id' );
		$cards = array();
		foreach ( $form['cards'] as $card ) {
			$cards[ $card['id'] ] = array_values( array_diff( $card['fields'], $read ) );
		}
		// ALL-T-3 (D-2965): every card that holds terms, 1.9.0's and 1.10.0's three among them, where the first three
		// alone were read.
		$with = array_keys( array_filter( Cards::all(), static fn( array $card ): bool => array() !== $card['terms'] ) );
		self::assertSame( array( 'pricing', 'kits', SwitchTermFields::CARD, GraphicTermFields::CARD, PrintTermFields::CARD, 'requests' ), $with );
		foreach ( $with as $card ) {
			ob_start();
			$page->termsField( array( 'group' => $card ) );
			preg_match_all( '/(?<![-\w])id="cbuild-terms-([a-z0-9_]+)"/', (string) ob_get_clean(), $drawn );
			self::assertSame( $cards[ $card ], $drawn[1], $card . ': the page draws the card\'s terms in its order' );
		}

		$_POST['cbuild_terms'] = wp_slash( array( 'discount' => '0', 'coupons' => 'kit', 'rate' => '5', 'fee' => 'lots' ) + array_fill_keys( array( 'recommended', 'header', 'default_on', 'lead_time', 'returns_notice' ), '' ) );
		$page                  = $this->send(
			array(
				array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => '' ),
				array( 'attribute' => 'pa_holes', 'spec' => 'hole_pattern', 'unit' => 'mm' ),
			),
			array( 'table', 'table', 'attribute' )
		);
		$errors = $page->form()->toArray()['errors'];
		ob_start();
		$page->mappingField();
		$page->orderField();
		foreach ( array( 'pricing', 'kits', 'requests' ) as $card ) {
			$page->termsField( array( 'group' => $card ) );
		}
		$drawn = html_entity_decode( (string) ob_get_clean(), ENT_QUOTES );
		self::assertSame( array( 'order', 'mapping', 'rate', 'fee' ), array_keys( $errors ) );
		self::assertSame( "Line 2: This spec is not a length, so it has no unit. Set the unit to the spec's own.", $errors['mapping'] );
		foreach ( array( $errors['order'], $errors['rate'], $errors['fee'], "This spec is not a length, so it has no unit. Set the unit to the spec's own." ) as $said ) {
			self::assertSame( 1, substr_count( $drawn, $said ), $said . ': once on the page' );
		}
	}

	public function test_a_refusal_is_named_on_its_field_by_line_and_its_card_opens(): void {
		$_POST['cbuild_terms'] = wp_slash(
			array(
				'discount'       => '0',
				'coupons'        => 'kit',
				'rate'           => '5',
				'header'         => '',
				'default_on'     => '',
				'fee'            => '0',
				'lead_time'      => '',
				'returns_notice' => '',
			)
		);
		$page = $this->send(
			array(
				array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => '' ),
				array( 'attribute' => 'pa_holes', 'spec' => 'hole_pattern', 'unit' => 'mm' ),
			),
			array( 'table', 'field', 'attribute' )
		);
		$form = $page->form()->toArray();

		self::assertSame(
			array(
				'mapping' => "Line 2: This spec is not a length, so it has no unit. Set the unit to the spec's own.",
				'rate'    => 'Type a whole number from 10 to 6,000.',
			),
			$form['errors']
		);
		$requests = array_values( array_filter( $form['cards'], static fn( array $card ): bool => 'requests' === $card['id'] ) )[0];
		self::assertTrue( $requests['open'] ?? false, 'the shut card that holds a refusal opens' );
		self::assertSame( '5', self::field( $page, 'rate' )['value'], 'as typed, not as saved' );
		self::assertSame( 'mm', self::field( $page, 'mapping' )['rows'][1]['unit'] );
	}

	// A translation the plugin does not ship can make a help longer than the kit's 140 characters: the tab is drawn with
	// it whole, not stopped (D-740).
	public function test_a_translation_over_the_help_limit_is_drawn_whole_and_the_tab_still_opens(): void {
		$long   = mb_substr( str_repeat( 'Une aide traduite bien plus longue que la limite de la trousse. ', 6 ), 0, 300 );
		$help   = 'Read a spec from a product attribute the shop already fills in. A variation with no value of its own takes its parent\'s.';
		$filter = static fn( string $translation, string $text, string $domain ): string => 'creative-skateboard-builder' === $domain && $help === $text ? $long : $translation;
		add_filter( 'gettext', $filter, 10, 3 );
		try {
			$page = $this->page();
			ob_start();
			$page->output();
			$html = (string) ob_get_clean();
			$field = self::field( $page, 'mapping' );
		} finally {
			remove_filter( 'gettext', $filter, 10 );
		}

		self::assertSame( 300, mb_strlen( $long ) );
		self::assertSame( $long, $field['description'], 'the help, whole' );
		self::assertStringStartsWith( '<div class="cbuild-form" data-cbuild-form="cbuild-settings">', ltrim( $html ), 'and the tab drew its form' );
		self::assertStringContainsString( 'name="cbuild_order[0]"', $html );
	}

	public function test_the_tab_draws_its_server_form_inside_the_kit_with_a_summary_that_links_to_each_control(): void {
		$_POST['cbuild_terms'] = wp_slash( array( 'discount' => '150', 'coupons' => 'kit', 'rate' => '60', 'header' => '', 'default_on' => '', 'fee' => '0', 'lead_time' => '', 'returns_notice' => '' ) );
		$page = $this->send( array(), array( 'table', 'field', 'attribute' ) );
		ob_start();
		$page->output();
		$html = (string) ob_get_clean();

		self::assertStringStartsWith( '<div class="cbuild-form" data-cbuild-form="cbuild-settings">', ltrim( $html ) );
		self::assertStringContainsString( 'href="#cbuild-terms-discount"', $html, "the summary's link goes to the control the tab drew" );
		self::assertStringContainsString( 'id="cbuild-terms-discount"', $html );
		self::assertStringContainsString( 'name="cbuild_order[0]"', $html, 'the no-script form is the page, as it was' );
		self::assertStringEndsWith( '</div></div>', rtrim( $html ) );
	}
}
