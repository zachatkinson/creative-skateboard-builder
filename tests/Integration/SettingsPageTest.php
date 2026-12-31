<?php
/**
 * WooCommerce > Settings > Builder, on real WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Settings\Cards;
use CreativeBranding\SkateboardBuilder\Admin\Settings\Controls;
use CreativeBranding\SkateboardBuilder\Admin\Settings\PluginReasons;
use CreativeBranding\SkateboardBuilder\Admin\SettingsHooks;
use CreativeBranding\SkateboardBuilder\Admin\SettingsPage;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Scope;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Service\SettingsFields;
use CreativeBranding\SkateboardBuilder\Service\ShopRoute;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\SendsSettings;

/**
 * Spec, Admin: the settings tab, who may save it, and what it stores. Audit, Security: a state change needs the
 * capability and the nonce; nothing a person typed is echoed unescaped.
 */
final class SettingsPageTest extends IntegrationTestCase {

	use SendsSettings;

	public function set_up(): void {
		parent::set_up();
		self::settingsClasses();
	}

	public function tear_down(): void {
		unset( $_POST['cbuild_mapping'], $_POST['cbuild_order'], $_POST['cbuild_terms'], $_POST['_wpnonce'], $_REQUEST['_wpnonce'] );
		delete_option( 'woocommerce_price_decimal_sep' );
		delete_option( Options::SETTINGS );
		delete_option( Options::REINDEX );
		parent::tear_down();
	}

	/**
	 * What a field draws.
	 *
	 * @param SettingsPage $page  The tab.
	 * @param string       $field `mappingField` or `orderField`.
	 */
	private static function drawn( SettingsPage $page, string $field ): string {
		ob_start();
		$page->$field();
		return (string) ob_get_clean();
	}

	public function test_the_tab_is_added_to_woocommerces_settings_in_the_admin_alone(): void {
		$admin = Scope::atBoot( true, false, false );
		$front = Scope::atBoot( false, false, false );
		$built = static fn( array $scopes ): array => array_map( 'get_class', ( new Container() )->hookablesFor( ...$scopes ) );
		self::assertContains( SettingsHooks::class, $built( $admin ) );
		self::assertNotContains( SettingsHooks::class, $built( $front ), 'a storefront request builds nothing of the settings screen' );

		$pages = $this->service( SettingsHooks::class )->add( array( 'theirs' ) );
		self::assertIsArray( $pages );
		self::assertSame( 'theirs', $pages[0] );
		self::assertInstanceOf( SettingsPage::class, $pages[1] );
		self::assertSame( 'cbuild', $pages[1]->get_id() );
		self::assertSame( 'Builder', $pages[1]->get_label() );
		self::assertSame( array( 'theirs' => 'x', 'cbuild' => 'Builder' ), $pages[1]->add_settings_page( array( 'theirs' => 'x' ) ) );
		self::assertSame( 'not a list', $this->service( SettingsHooks::class )->add( 'not a list' ) );
		self::assertSame(
			array( 'title', 'cbuild_mapping', 'cbuild_order', 'sectionend', 'title', 'cbuild_terms', 'sectionend', 'title', 'cbuild_terms', 'sectionend', 'title', 'cbuild_terms', 'sectionend', 'title', 'cbuild_terms', 'sectionend', 'title', 'cbuild_terms', 'sectionend', 'title', 'cbuild_terms', 'sectionend' ),
			array_column( $pages[1]->get_settings_for_section( '' ), 'type' )
		);
	}

	public function test_a_shop_manager_saves_the_mapping_and_the_order_and_a_reindex_is_asked_for(): void {
		$this->send(
			'shop_manager',
			array(
				array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => 'in' ),
				array( 'attribute' => '', 'spec' => '', 'unit' => '' ),
				array( 'attribute' => 'Board\'s "length"', 'spec' => 'deck_length', 'unit' => '' ),
			),
			array( 'field', 'table', 'attribute' )
		);
		self::assertSame(
			array(
				'attribute_mapping' => array(
					array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => 'in' ),
					array( 'attribute' => 'Board\'s "length"', 'spec' => 'deck_length', 'unit' => '' ),
				),
				'source_order'      => array( 'field', 'table', 'attribute' ),
			),
			get_option( Options::SETTINGS ),
			'as typed, with no slash added'
		);
		$settings = $this->service( ShopSettings::class );
		self::assertSame( 'Board\'s "length"', $settings->attributeMapping()[1]->attribute );
		self::assertSame( Origin::Field, $settings->sourceOrder()->origins[0] );
		self::assertSame( 1, $this->service( IndexJobs::class )->state()?->run, 'every part is read again' );
		self::assertCount( 1, self::waiting( Options::JOB_REINDEX ) );

		// Saved again unchanged, nothing is indexed again.
		$this->send( 'shop_manager', get_option( Options::SETTINGS )['attribute_mapping'], array( 'field', 'table', 'attribute' ) );
		self::assertSame( 1, $this->service( IndexJobs::class )->state()?->run );
	}

	public function test_who_cannot_manage_woocommerce_saves_nothing(): void {
		foreach ( array( 'editor', 'customer', 'subscriber' ) as $role ) {
			$this->send( $role, array( array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => '' ) ) );
			self::assertFalse( get_option( Options::SETTINGS ), $role );
		}
		wp_set_current_user( 0 );
		$this->page()->save();
		self::assertFalse( get_option( Options::SETTINGS ), 'signed out' );
	}

	public function test_without_the_forms_nonce_nothing_is_saved(): void {
		try {
			$this->send( 'administrator', array( array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => '' ) ), array( 'table', 'field', 'attribute' ), false );
			self::fail( 'WordPress stops the request' );
		} catch ( \WPDieException $stopped ) {
			self::assertFalse( get_option( Options::SETTINGS ) );
		}
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'another-form' );
		try {
			$this->page()->save();
			self::fail( 'another form\'s nonce is not this one\'s' );
		} catch ( \WPDieException $stopped ) {
			self::assertFalse( get_option( Options::SETTINGS ) );
		}
	}

	// Claude in Cowork's review of milestone 3, minor 8: a unit problem was not tied to the unit's own control.
	public function test_a_units_problem_is_tied_to_the_unit_control_of_its_line(): void {
		$page    = $this->send(
			'shop_manager',
			array(
				array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => 'in' ),
				array( 'attribute' => 'pa_pattern', 'spec' => 'hole_pattern', 'unit' => 'mm' ),
			),
			array( 'table', 'field', 'attribute' )
		);
		$mapping = self::drawn( $page, 'mappingField' );
		self::assertStringContainsString( 'This spec is not a length, so it has no unit.', $mapping );
		self::assertMatchesRegularExpression( '/id="cbuild-mapping-2-unit"\s+name="cbuild_mapping\[1\]\[unit\]"\s+aria-describedby="cbuild-mapping-problem-2"\s+aria-invalid="true"/', $mapping );
		self::assertDoesNotMatchRegularExpression( '/id="cbuild-mapping-1-unit"[^>]*aria-invalid/', $mapping );
		self::assertSame( 3, substr_count( $mapping, 'aria-invalid="true"' ), 'the line\'s attribute, spec and unit' );
	}

	public function test_a_line_that_is_wrong_saves_nothing_and_is_shown_again_with_what_is_wrong(): void {
		update_option( Options::SETTINGS, array( 'attribute_mapping' => array( array( 'attribute' => 'pa_old', 'spec' => 'deck_width', 'unit' => '' ) ) ) );
		$before = get_option( Options::SETTINGS );
		$page   = $this->send(
			'shop_manager',
			array(
				array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => 'in' ),
				array( 'attribute' => 'pa_length', 'spec' => '', 'unit' => '' ),
			),
			array( 'field', 'field', 'attribute' )
		);
		self::assertSame( $before, get_option( Options::SETTINGS ), 'none of it is saved' );

		ob_start();
		\WC_Admin_Settings::show_messages();
		$messages = (string) ob_get_clean();
		self::assertStringContainsString( 'The settings were not saved.', $messages );

		$mapping = self::drawn( $page, 'mappingField' );
		self::assertStringContainsString( 'value="pa_width"', $mapping, 'what was typed is kept' );
		self::assertStringContainsString( 'value="pa_length"', $mapping );
		self::assertStringNotContainsString( 'pa_old', $mapping );
		self::assertStringContainsString( 'Choose the spec this attribute feeds, or clear the line.', $mapping );
		self::assertSame( 2, substr_count( $mapping, 'aria-invalid="true"' ), 'the attribute and the spec of the line that is wrong' );
		self::assertSame( 1, substr_count( $mapping, 'aria-describedby="cbuild-mapping-problem-2 cbuild-mapping-help"' ), 'the attribute, with the help (D-1637)' );
		self::assertSame( 1, substr_count( $mapping, 'aria-describedby="cbuild-mapping-problem-2"' ), 'the spec' );
		self::assertSame( 1, substr_count( $mapping, 'id="cbuild-mapping-problem-2"' ) );
		self::assertSame( 5, substr_count( $mapping, '[attribute]"' ), 'the two sent and three blank' );
		// Issue #19: the order's problem is the order's to show, and no id is on the page twice.
		self::assertStringNotContainsString( 'Put each source in one place', $mapping );
		self::assertStringNotContainsString( 'id="cbuild-mapping-problem"', $mapping );

		$order = self::drawn( $page, 'orderField' );
		self::assertStringContainsString( 'Put each source in one place: first, second and third.', $order );
		self::assertSame( 3, substr_count( $order, 'aria-invalid="true"' ) );
		self::assertSame( 2, substr_count( $order, '<option value="field"  selected=\'selected\'>' ), 'as sent' );
	}

	public function test_the_fields_draw_what_is_saved_every_control_named_and_nothing_unescaped(): void {
		wc_create_attribute( array( 'name' => 'Width <b>', 'slug' => 'cbuildwidth' ) );
		$evil = '"><script>alert(1)</script>';
		update_option(
			Options::SETTINGS,
			array(
				'attribute_mapping' => array(
					array( 'attribute' => 'pa_cbuildwidth', 'spec' => 'deck_width', 'unit' => 'mm' ),
					array( 'attribute' => $evil, 'spec' => 'deck_length', 'unit' => '' ),
				),
				'source_order'      => array( 'attribute', 'field', 'table' ),
			)
		);
		$page    = $this->page();
		$mapping = self::drawn( $page, 'mappingField' );
		self::assertStringNotContainsString( '<script>', $mapping );
		self::assertStringNotContainsString( 'Width <b>', $mapping );
		self::assertStringContainsString( 'value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', $mapping );
		// WooCommerce 11.3.1 strips the markup from an attribute's label as it saves it (#95); 11.3.0 keeps it, and the
		// page escapes it. Either way the attribute is offered and nothing of the label is printed unescaped.
		self::assertMatchesRegularExpression( '#<option value="pa_cbuildwidth" label="Width(?: &lt;b&gt;)?">#', $mapping, 'the shop\'s attributes are offered' );
		self::assertStringContainsString( '<option value="deck_width"  selected=\'selected\'>Deck width</option>', $mapping );
		self::assertStringContainsString( '<option value="mm"  selected=\'selected\'>Millimetres (mm)</option>', $mapping );
		self::assertStringNotContainsString( 'aria-invalid', $mapping );
		self::assertSame( 5, substr_count( $mapping, '[attribute]"' ), 'two saved and three blank' );
		foreach ( range( 1, 5 ) as $line ) {
			self::assertStringContainsString( 'Line ' . $line, $mapping );
			foreach ( array( 'attribute', 'spec', 'unit' ) as $control ) {
				self::assertSame( 1, substr_count( $mapping, '<label for="cbuild-mapping-' . $line . '-' . $control . '">' ), 'a visible label' );
				self::assertSame( 1, substr_count( $mapping, 'id="cbuild-mapping-' . $line . '-' . $control . '"' ), 'for one control' );
			}
		}
		self::assertSame( 5, substr_count( $mapping, '<fieldset' ) );
		self::assertSame( 5, substr_count( $mapping, '<legend>' ), 'each line a named group' );
		self::assertSame( 5, substr_count( $mapping, '<option value="">No spec</option>' ), 'each line offers no spec, and every spec' );
		self::assertSame( 5 * ( count( SpecKey::cases() ) + 1 + count( Unit::cases() ) + 1 ) + 1, substr_count( $mapping, '<option' ), 'and the one attribute the shop has' );
		self::assertSame( 5, substr_count( $mapping, '>Number in a set</option>' ) );

		$order = self::drawn( $page, 'orderField' );
		self::assertSame( 3, substr_count( $order, '<label for="cbuild-order-' ) );
		self::assertMatchesRegularExpression( '/id="cbuild-order-0".*?<option value="attribute"  selected=\'selected\'>A mapped attribute/s', $order );
		self::assertMatchesRegularExpression( '/id="cbuild-order-2".*?<option value="table"  selected=\'selected\'>The maker&#039;s chart/s', $order );
		self::assertStringContainsString( '<legend', $order );
	}

	public function test_saving_leaves_the_shops_other_settings_as_they_are(): void {
		update_option( Options::SETTINGS, array( 'build_discount' => '5', 'source_order' => array( 'attribute', 'field', 'table' ) ) );
		$this->service( ShopSettings::class )->save( array(), SourceOrder::standard() );
		self::assertSame(
			array( 'build_discount' => '5', 'source_order' => array( 'table', 'field', 'attribute' ), 'attribute_mapping' => array() ),
			get_option( Options::SETTINGS )
		);
	}

	public function test_the_schema_and_the_domain_agree_on_what_a_setting_is(): void {
		$schema = wp_json_file_decode( CBUILD_PATH . 'schema/settings.json', array( 'associative' => true ) );
		self::assertIsArray( $schema );
		$line = $schema['properties']['attribute_mapping']['items']['properties'];
		self::assertSame( array_column( SpecKey::cases(), 'value' ), $line['spec']['enum'] );
		self::assertSame( array_merge( array( '' ), array_column( Unit::cases(), 'value' ) ), $line['unit']['enum'] );
		self::assertSame( AttributeMap::MAX_NAME, $line['attribute']['maxLength'] );
		self::assertSame( SettingsEditor::MAX_LINES, $schema['properties']['attribute_mapping']['maxItems'] );
		self::assertSame( array_column( Origin::cases(), 'value' ), array_values( array_intersect( array( 'field', 'attribute', 'table' ), $schema['properties']['source_order']['items']['enum'] ) ) );
		self::assertCount( count( Origin::cases() ), $schema['properties']['source_order']['items']['enum'] );

		$accepts = static fn( array $document ): bool => true === rest_validate_value_from_schema( $document, $schema, 'cbuild_settings' );
		self::assertTrue( $accepts( array() ), 'a shop that has saved nothing' );
		self::assertTrue( $accepts( array( 'attribute_mapping' => array(), 'source_order' => array( 'attribute', 'table', 'field' ), 'a_later_setting' => 1 ) ) );

		// What the schema refuses, the reader does not take as a setting either.
		$settings = $this->service( ShopSettings::class );
		$refused  = array(
			'two sources'    => array( 'source_order' => array( 'table', 'field' ) ),
			'one twice'      => array( 'source_order' => array( 'table', 'table', 'field' ) ),
			'a fourth'       => array( 'source_order' => array( 'table', 'field', 'attribute', 'feed' ) ),
			'an unknown one' => array( 'source_order' => array( 'table', 'field', 'feed' ) ),
			'no attribute'   => array( 'attribute_mapping' => array( array( 'attribute' => '', 'spec' => 'deck_width', 'unit' => '' ) ) ),
			'a long name'    => array( 'attribute_mapping' => array( array( 'attribute' => str_repeat( 'a', 191 ), 'spec' => 'deck_width', 'unit' => '' ) ) ),
			'an unknown spec' => array( 'attribute_mapping' => array( array( 'attribute' => 'pa_width', 'spec' => 'deck_girth', 'unit' => '' ) ) ),
		);
		foreach ( $refused as $what => $document ) {
			self::assertFalse( $accepts( $document ), $what );
			update_option( Options::SETTINGS, $document );
			self::assertEquals( SourceOrder::standard(), $settings->sourceOrder(), $what );
			self::assertSame( array(), $settings->attributeMapping(), $what );
		}
		self::assertFalse( $accepts( array( 'attribute_mapping' => array( array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => 'cm' ) ) ) ), 'an unknown unit' );
		self::assertFalse( $accepts( array( 'attribute_mapping' => array( array( 'attribute' => 'pa_width', 'spec' => 'deck_width' ) ) ) ), 'a line with no unit key' );
	}

	public function test_a_document_the_schema_refuses_is_not_stored(): void {
		update_option( Options::SETTINGS, array( 'attribute_mapping' => 'broken by another plugin', 'source_order' => array( 'table' ) ) );
		$this->service( ShopSettings::class )->save( array(), SourceOrder::standard() );
		self::assertSame( array( 'attribute_mapping' => array(), 'source_order' => array( 'table', 'field', 'attribute' ) ), get_option( Options::SETTINGS ), 'the two keys are replaced whole' );

		$lines = array();
		foreach ( range( 1, 51 ) as $number ) {
			$lines[] = AttributeMap::read( array( 'attribute' => 'a' . $number, 'spec' => 'deck_width' ) );
		}
		$this->expectException( PluginException::class );
		$this->expectExceptionMessage( 'schema/settings.json' );
		$this->service( ShopSettings::class )->save( array_values( array_filter( $lines ) ), SourceOrder::standard() );
	}

	/**
	 * The terms as the form sends them, with nothing wrong, in a shop that writes decimals with a comma.
	 */
	private const array TERMS = array(
		'discount'       => '7,5',
		'coupons'        => 'parts',
		'recommended'    => 'menu_order',
		'rate'           => '60',
		'header'         => 'X-Forwarded-For',
		'default_on'     => '1',
		'fee'            => '15,50',
		'lead_time'      => 'Two working days',
		'returns_notice' => "An assembled board\ncan't be \"returned\".",
	);

	/**
	 * Send the form with its terms as this role.
	 *
	 * @param string       $role  The user's role.
	 * @param array<mixed> $terms The fields that differ from the ones with nothing wrong.
	 * @param array<mixed> $lines The mapping's lines.
	 */
	private function terms( string $role, array $terms = array(), array $lines = array() ): SettingsPage {
		update_option( 'woocommerce_price_decimal_sep', ',' );
		$_POST['cbuild_terms'] = wp_slash( $terms + self::TERMS );
		return $this->send( $role, $lines );
	}

	/**
	 * The three groups of terms as the tab draws them.
	 *
	 * @param SettingsPage $page The tab.
	 */
	private static function groups( SettingsPage $page ): string {
		$drawn = '';
		foreach ( array( 'pricing', 'requests', 'kits' ) as $group ) {
			ob_start();
			$page->termsField( array( 'group' => $group ) );
			$drawn .= (string) ob_get_clean();
		}
		return $drawn;
	}

	// The rotation read's ROT-A-403: each card's terms built every term's row, each described again, so a page of seven
	// cards built them seven times. The cards after the first read the rows the first built.
	public function test_the_terms_rows_are_built_once_for_every_card(): void {
		$this->signedInAs( 'shop_manager' );
		$page  = $this->page();
		$asked = 0;
		$count = static function ( string $said, string $text ) use ( &$asked ): string {
			$asked += 'Build discount (%)' === $text ? 1 : 0;
			return $said;
		};
		ob_start();
		$page->termsField( array( 'group' => 'pricing' ) );
		add_filter( 'gettext', $count, 10, 2 );
		try {
			$page->termsField( array( 'group' => 'requests' ) );
			$page->termsField( array( 'group' => 'kits' ) );
		} finally {
			remove_filter( 'gettext', $count );
			$drawn = (string) ob_get_clean();
		}
		self::assertSame( 0, $asked, 'the terms are not described again for each card' );
		self::assertStringContainsString( 'id="' . Controls::term( SettingsFields::RATE ) . '"', $drawn, 'the later cards still draw their terms' );
	}

	public function test_a_shop_manager_saves_the_terms_and_no_part_is_read_again(): void {
		$this->terms( 'shop_manager' );
		$stored = get_option( Options::SETTINGS );
		self::assertSame(
			array(
				'build_discount'       => '7.5',
				'fixed_coupons'        => 'parts',
				'kit_defaults'         => array(
					'assembly' => array(
						'schema_version' => 1,
						'default_on'     => true,
						'fee'            => '15.5',
						'lead_time'      => 'Two working days',
						'returns_notice' => "An assembled board\ncan't be \"returned\".",
					),
				),
				'recommended_order'    => 'menu_order',
				'attribute_mapping'    => array(),
				'source_order'         => array( 'table', 'field', 'attribute' ),
				'rate_limit'           => 60,
				'trusted_proxy_header' => 'X-Forwarded-For',
			),
			$stored,
			'as typed, the notice with its line break and no slash added'
		);
		self::assertSame( array_keys( $stored ), array_values( array_intersect( array_keys( $stored ), Options::settingsKeys() ) ), 'every key is one the plugin names' );
		$terms = $this->service( ShopSettings::class )->terms();
		self::assertSame( 750, $terms->discount );
		self::assertSame( array( 60, 'X-Forwarded-For' ), array( ShopRoute::of( $this->service( ShopSettings::class ) )->rateLimit, ShopRoute::of( $this->service( ShopSettings::class ) )->proxyHeader ), 'the route\'s own, saved beside the build terms (D-4240)' );
		self::assertNull( $this->service( IndexJobs::class )->state(), 'the terms feed no spec' );
		self::assertSame( array(), self::waiting( Options::JOB_REINDEX ) );
	}

	// Module A (D-2112): the graphics' five settings, in their card, saved with the terms; one out of its range is shown
	// again beside its field and nothing is saved; a form drawn before them, without them, keeps them.
	public function test_the_graphics_settings_are_drawn_saved_and_refused_on_their_fields(): void {
		$graphics = array(
			'graphic_megabytes'      => '20',
			'graphic_megapixels'     => '40',
			'graphic_count'          => '8',
			'graphic_unordered_days' => '14',
			'graphic_ordered_days'   => '120',
		);
		// The shop's own 20 MB, not a network's 1,500 KB on the multisite leg (D-2487).
		self::networkTakes();
		$this->terms( 'shop_manager', $graphics );
		$stored = get_option( Options::SETTINGS );
		self::assertSame( array( 20, 40, 8, 14, 120 ), array_values( array_intersect_key( $stored, $graphics ) ) );
		self::assertSame( 20 * 1048576, $this->service( GraphicTerms::class )->limits()->bytes );
		self::assertSame( 120, $this->service( GraphicTerms::class )->retention()->orderedDays );

		$page = $this->terms( 'shop_manager', array( 'graphic_count' => '21' ) + $graphics );
		self::assertSame( $stored, get_option( Options::SETTINGS ), 'nothing saved' );
		ob_start();
		$page->termsField( array( 'group' => 'graphics' ) );
		$drawn = (string) ob_get_clean();
		self::assertSame( 1, substr_count( $drawn, 'aria-invalid="true"' ) );
		self::assertMatchesRegularExpression( '/<input[^>]*id="cbuild-terms-graphic_count"[^>]*value="21"[^>]*aria-invalid="true"/', $drawn );
		self::assertStringContainsString( '<div class="notice notice-error inline" id="cbuild-terms-graphic_count-problem"><p>Type a whole number from 1 to 20.</p></div>', $drawn );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_ordered_days"[^>]*value="120"/', $drawn, 'what was right is shown as sent' );

		$this->terms( 'shop_manager', array( 'discount' => '5' ) );
		self::assertSame( array( 20, 40, 8, 14, 120 ), array_values( array_intersect_key( get_option( Options::SETTINGS ), $graphics ) ), 'a form without them keeps them' );
		ob_start();
		$this->page()->termsField( array( 'group' => 'graphics' ) );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_megabytes"[^>]*value="20"/', (string) ob_get_clean(), 'drawn as stored' );
	}

	// The release audit's ALL-R-9 (D-3025): ten reasons of 200 characters with a blank line between each are 2,018
	// characters, which the domain took and the schema's `maxLength` then refused with an exception nothing caught,
	// after the shop's own settings were saved. The reasons are stored one a line, so they always fit.
	public function test_the_most_reasons_with_blank_lines_between_are_saved_one_a_line(): void {
		$reason = str_repeat( 'é', PrintSettings::REASON_LONGEST );
		$this->terms( 'shop_manager', array( 'graphic_refusals' => '  ' . implode( "\r\n\r\n", array_fill( 0, PrintSettings::REASONS_MOST, $reason ) ) . "\n" ) );
		$stored = get_option( Options::SETTINGS );
		self::assertSame( implode( "\n", array_fill( 0, PrintSettings::REASONS_MOST, $reason ) ), $stored['graphic_refusals'] ?? null );
		self::assertCount( PrintSettings::REASONS_MOST, PrintSettings::read( $stored )->reasons() );
	}

	// A3 (D-2200, D-2503): the printing's seven settings are drawn in their own card, saved with the terms, the reasons
	// with their lines; one sent wrong is said again beside its field and nothing is saved; a form without them keeps
	// them. From 1.11.0 the least resolution to order is among them (#323, D-3182; the 1.11.0 audit's ALL-L3-18).
	public function test_the_printing_settings_are_drawn_saved_and_refused_on_their_fields(): void {
		$printing = array(
			'graphic_print_dpi'    => '600',
			'graphic_least_dpi'    => '75',
			'graphic_lead_days'    => '14',
			'graphic_white'        => 'white',
			'graphic_print_type'   => 'jpeg',
			'graphic_print_colour' => 'cmyk',
			'graphic_print_bleed'  => '0,25',
			'graphic_refusals'     => "It uses a logo you don't own.\r\nIt is too soft to print.",
		);
		ob_start();
		$this->page()->termsField( array( 'group' => 'printing' ) );
		$defaults = (string) ob_get_clean();
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_print_dpi"[^>]*value="300"/', $defaults, 'drawn with its default' );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_least_dpi"[^>]*value="' . PrintBand::SOFT . '"/', $defaults, 'the floor drawn with its default' );
		self::assertStringContainsString( '<option value="wood"  selected=\'selected\'>Shows the wood</option>', $defaults );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_print_bleed"[^>]*value="0.125"/', $defaults );
		// ALL-I-8 (D-2924): with no script the bleed's keypad has its decimal point and no field takes more than
		// its limit, as the admin kit's form has them. A comma, which a French keypad types, is read as the point.
		self::assertSame( 1, preg_match( '/<input[^>]*id="cbuild-terms-graphic_print_bleed"[^>]*>/s', $defaults, $bleed ) );
		self::assertMatchesRegularExpression( '/\smaxlength="5"\s/', $bleed[0] );
		self::assertMatchesRegularExpression( '/\sinputmode="decimal"\s/', $bleed[0] );
		self::assertSame( 1, preg_match( '/<input[^>]*id="cbuild-terms-graphic_print_dpi"[^>]*>/s', $defaults, $dpi ) );
		self::assertMatchesRegularExpression( '/\smaxlength="3"\s/', $dpi[0] );
		self::assertMatchesRegularExpression( '/\sinputmode="numeric"\s/', $dpi[0] );
		self::assertStringNotContainsString( 'maxlength="0"', $defaults );
		// Cowork's 1.10.0 review, #353 (D-3274): with no script the empty reasons show the plugin's three, one a line.
		self::assertSame( 1, preg_match( '/<textarea[^>]*id="cbuild-terms-graphic_refusals"[^>]*>/s', $defaults, $reasons ) );
		self::assertStringContainsString( 'placeholder="The graphic uses art you don&#039;t own or have permission to print.' . "\n" . 'The graphic is too low in resolution to print well on the deck.' . "\n" . 'The graphic shows something the shop doesn&#039;t print."', $reasons[0] );
		self::assertSame( 1, substr_count( $defaults, 'placeholder=' ), 'the one field with a placeholder' );

		// What is kept of the printing's settings, by key, whatever order the option holds them in.
		$kept     = static function ( array $from ) use ( $printing ): array {
			$kept = array_intersect_key( $from, $printing );
			ksort( $kept );
			return $kept;
		};
		$expected = array(
			'graphic_lead_days'   => 14,
			'graphic_least_dpi'   => 75,
			'graphic_print_bleed' => '0.25',
			'graphic_print_dpi'   => 600,
			'graphic_print_type'  => 'jpeg',
			'graphic_refusals'    => "It uses a logo you don't own.\nIt is too soft to print.",
			'graphic_white'       => 'white',
		);
		$this->terms( 'shop_manager', $printing );
		$stored = get_option( Options::SETTINGS );
		self::assertSame( $expected, $kept( $stored ) );
		self::assertArrayNotHasKey( 'graphic_print_colour', $stored, 'sRGB only: a colour sent is not kept (D-2503)' );
		self::assertSame( $expected, $kept( $this->service( PrintTerms::class )->settings()->values ), 'read back as stored' );

		$page = $this->terms( 'shop_manager', array( 'graphic_print_bleed' => '1/8' ) + $printing );
		self::assertSame( $stored, get_option( Options::SETTINGS ), 'nothing saved' );
		ob_start();
		$page->termsField( array( 'group' => 'printing' ) );
		$drawn = (string) ob_get_clean();
		self::assertSame( 1, substr_count( $drawn, 'aria-invalid="true"' ) );
		self::assertStringContainsString( '<div class="notice notice-error inline" id="cbuild-terms-graphic_print_bleed-problem"><p>Type the bleed in inches, from 0 to 0.5, with up to three decimals, such as 0.125.</p></div>', $drawn );

		// The floor past its most: refused on its own field, nothing saved.
		$page = $this->terms( 'shop_manager', array( 'graphic_least_dpi' => (string) ( PrintBand::SHARP + 1 ) ) + $printing );
		self::assertSame( $stored, get_option( Options::SETTINGS ), 'nothing saved: the floor' );
		ob_start();
		$page->termsField( array( 'group' => 'printing' ) );
		$drawn = (string) ob_get_clean();
		self::assertSame( 1, substr_count( $drawn, 'aria-invalid="true"' ) );
		self::assertStringContainsString( '<div class="notice notice-error inline" id="cbuild-terms-graphic_least_dpi-problem"><p>Type a whole number from 50 to 200.</p></div>', $drawn );

		$this->terms( 'shop_manager', array( 'discount' => '5' ) );
		// ALL-T-4 (D-2965): all seven stored, the reasons and the floor among them, read by key.
		self::assertSame( $expected, $kept( get_option( Options::SETTINGS ) ), 'a form without them keeps them' );
	}

	/**
	 * The 1.9.0 release's multisite leg (D-2485, D-2486): a network holds uploads to its Max upload file size, 1,500 KB
	 * by default, so the shop's 20 MB is kept as typed and a shopper's file is held to the network's. The Largest file
	 * says so, beside the field on the page and in the admin kit's help, and says nothing once the network takes more.
	 */
	public function test_on_a_network_the_largest_file_says_the_network_holds_it_to_its_upload_limit(): void {
		if ( ! is_multisite() ) {
			self::markTestSkipped( 'The multisite leg (composer test:integration:multisite): a single site has no network.' );
		}
		self::networkTakes( 1500 );
		$this->terms( 'shop_manager', array( 'graphic_megabytes' => '20' ) );
		$graphics = $this->service( GraphicTerms::class );
		self::assertSame( 20, get_option( Options::SETTINGS )['graphic_megabytes'] ?? null, 'kept as typed' );
		self::assertSame( 1500 * KB_IN_BYTES, $graphics->limits()->bytes, 'a shopper\'s file is held to the network\'s' );
		$said = 'This network takes uploads of up to 1.4 MB, so a shopper\'s file is held to that, not to the size set here. A network admin can raise the network\'s Max upload file size.';
		$page = $this->page()->withGraphics( $graphics );
		ob_start();
		$page->termsField( array( 'group' => 'graphics' ) );
		$drawn = (string) ob_get_clean();
		self::assertStringContainsString( '<div class="notice notice-warning inline" id="cbuild-terms-graphic_megabytes-capped"><p>' . esc_html( $said ) . '</p></div>', $drawn );
		self::assertMatchesRegularExpression( '/<input[^>]*id="cbuild-terms-graphic_megabytes"[^>]*aria-describedby="cbuild-terms-graphic_megabytes-note cbuild-terms-graphic_megabytes-capped"/', $drawn, 'read with the field' );
		self::assertSame( 1, substr_count( $drawn, 'notice-warning' ), 'on the Largest file alone' );
		self::assertSame( 'Shoppers\' files are held to 1.4 MB, the most this network takes in one upload. From 1 to 50 MB.', self::help( $page, 'graphic_megabytes' ) );

		self::networkTakes( 25 * 1024 );
		ob_start();
		$page->termsField( array( 'group' => 'graphics' ) );
		self::assertStringNotContainsString( 'notice-warning', (string) ob_get_clean(), 'a network that takes the size says nothing' );
		self::assertSame( 'A file larger than this is refused before it is read. From 1 to 50 MB.', self::help( $page, 'graphic_megabytes' ) );
		self::assertSame( 20 * 1048576, $graphics->limits()->bytes );
	}

	/**
	 * D-2486: where the host's own limit holds the Largest file, on a single site or a network that takes more, the
	 * field names the site, not a network.
	 */
	public function test_the_largest_file_says_the_sites_upload_limit_holds_it(): void {
		self::networkTakes();
		$host = static fn(): int => 2 * 1048576;
		// After the network's own filter, at 10, as a host's limit is read before it.
		add_filter( 'upload_size_limit', $host, 20 );
		try {
			$this->terms( 'shop_manager', array( 'graphic_megabytes' => '20' ) );
			$page = $this->page()->withGraphics( $this->service( GraphicTerms::class ) );
			ob_start();
			$page->termsField( array( 'group' => 'graphics' ) );
			self::assertStringContainsString( '<div class="notice notice-warning inline" id="cbuild-terms-graphic_megabytes-capped"><p>This site takes uploads of up to 2 MB, so a shopper&#039;s file is held to that, not to the size set here. The host can raise it.</p></div>', (string) ob_get_clean() );
			self::assertSame( 'Shoppers\' files are held to 2 MB, the most this site takes in one upload. From 1 to 50 MB.', self::help( $page, 'graphic_megabytes' ) );
		} finally {
			remove_filter( 'upload_size_limit', $host, 20 );
		}
	}

	// Cowork's 1.9.0 review, #297 (D-2732): under Graphics the site keeps, the page with no script says how many
	// graphics no order holds the site keeps now, read with the field; the page the container builds says it, and no
	// other card does.
	public function test_graphics_the_site_keeps_says_how_many_the_site_keeps_now_read_with_the_field(): void {
		$page = $this->service( SettingsPage::class );
		ob_start();
		$page->termsField( array( 'group' => 'graphics' ) );
		$drawn = (string) ob_get_clean();
		self::assertStringContainsString( '<p class="description" id="cbuild-terms-graphic_site_count-kept">The site keeps 0 graphics no order holds, of the 200 it allows.</p>', $drawn );
		self::assertMatchesRegularExpression( '/<input[^>]*id="cbuild-terms-graphic_site_count"[^>]*aria-describedby="[^"]*cbuild-terms-graphic_site_count-kept[^"]*"/', $drawn, 'read with the field' );
		self::assertSame( 1, preg_match_all( '/ id="[^"]*-kept"/', $drawn ), 'under that field alone' );
		ob_start();
		$page->termsField( array( 'group' => 'printing' ) );
		self::assertStringNotContainsString( '-kept', (string) ob_get_clean(), 'nor in another card' );
		ob_start();
		$this->page()->termsField( array( 'group' => 'graphics' ) );
		self::assertStringNotContainsString( '-kept', (string) ob_get_clean(), 'a page built without the count, by 1.9.0\'s container, says nothing' );
	}

	/**
	 * The 1.9.0 release audit's COH-B2-12 (D-2341): the tab draws the graphics' settings as `GraphicTerms` reads them,
	 * the port its save goes through, not from the option itself; and the container's page is given it.
	 */
	public function test_the_graphics_fields_show_what_the_graphic_terms_read(): void {
		$read = GraphicSettings::read( array( 'graphic_megabytes' => 7, 'graphic_ordered_days' => 99 ) );
		$port = new class( $read ) implements GraphicTerms {
			/**
			 * Constructor.
			 *
			 * @param GraphicSettings $read What it reads.
			 */
			public function __construct( private GraphicSettings $read ) {}

			public function limits(): UploadLimits {
				return UploadLimits::read( array() );
			}

			public function shown(): UploadLimits {
				return $this->limits();
			}

			public function retention(): GraphicRetention {
				return GraphicRetention::read( array() );
			}

			public function settings(): GraphicSettings {
				return $this->read;
			}

			public function save( GraphicSettings $settings ): void {}
		};
		update_option( Options::SETTINGS, array( 'graphic_megabytes' => 20 ) );
		ob_start();
		$this->page()->withGraphics( $port )->termsField( array( 'group' => 'graphics' ) );
		$drawn = (string) ob_get_clean();
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_megabytes"[^>]*value="7"/', $drawn, 'as the port reads it, not the option' );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_ordered_days"[^>]*value="99"/', $drawn );
		ob_start();
		$this->service( SettingsPage::class )->termsField( array( 'group' => 'graphics' ) );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_megabytes"[^>]*value="20"/', (string) ob_get_clean(), 'the container\'s page reads the shop\'s' );
	}

	public function test_the_terms_keys_are_the_domains(): void {
		self::assertSame(
			array( BuildTerms::DISCOUNT, BuildTerms::COUPONS, RouteTerms::RATE, RouteTerms::PROXY, BuildTerms::KIT_DEFAULTS, BuildTerms::ORDER ),
			array( Options::SETTING_BUILD_DISCOUNT, Options::SETTING_FIXED_COUPONS, Options::SETTING_RATE_LIMIT, Options::SETTING_PROXY_HEADER, Options::SETTING_KIT_DEFAULTS, Options::SETTING_RECOMMENDED_ORDER )
		);
		self::assertSame( array( BuildTerms::DISCOUNT, BuildTerms::COUPONS, BuildTerms::KIT_DEFAULTS, BuildTerms::ORDER ), array_keys( BuildTerms::read( null )->toArray() ), 'the route\'s two are `RouteTerms`\' alone (D-4240)' );
		self::assertSame( array( Options::SETTING_BUILD_DISCOUNT, Options::SETTING_FIXED_COUPONS, Options::SETTING_RATE_LIMIT, Options::SETTING_PROXY_HEADER, Options::SETTING_KIT_DEFAULTS, Options::SETTING_RECOMMENDED_ORDER ), array_slice( Options::settingsKeys(), 2, 6 ) );
	}

	// The options audit's B1 (D-661): the Recommended order, best-selling first for a shop that saved before 1.5.0, kept
	// where a form sends none, and refused, with nothing saved, where it is neither choice.
	public function test_the_recommended_order_is_best_selling_for_a_shop_saved_before_and_only_a_choice_is_saved(): void {
		update_option( Options::SETTINGS, array( 'build_discount' => '5' ) );
		$settings = $this->service( ShopSettings::class );
		self::assertSame( 'best_selling', $settings->terms()->recommendedOrder, 'a shop saved before 1.5.0' );
		self::assertStringContainsString( '<option value="best_selling"  selected=\'selected\'>Featured, then by popularity</option>', self::groups( $this->page() ) );

		$this->terms( 'shop_manager' );
		self::assertSame( 'menu_order', $settings->terms()->recommendedOrder );
		self::assertStringContainsString( '<option value="menu_order"  selected=\'selected\'>The shop&#039;s own order</option>', self::groups( $this->page() ) );
		$this->terms( 'shop_manager', array( 'recommended' => '' ) );
		self::assertSame( 'menu_order', $settings->terms()->recommendedOrder, 'a form that sends none keeps it' );

		$before = get_option( Options::SETTINGS );
		foreach ( array( 'newest', 'MENU_ORDER', '"><b>x</b>', array( 'menu_order' ) ) as $hostile ) {
			$page = $this->terms( 'shop_manager', array( 'recommended' => $hostile ) );
			if ( is_array( $hostile ) ) {
				self::assertSame( $before, get_option( Options::SETTINGS ), 'a list is no order: kept' );
				continue;
			}
			self::assertSame( $before, get_option( Options::SETTINGS ), var_export( $hostile, true ) . ' saves nothing' );
			$drawn = self::groups( $page );
			self::assertStringContainsString( 'id="cbuild-terms-recommended-problem"><p>Choose the Recommended order from the list.</p>', $drawn );
			self::assertStringNotContainsString( '<b>x</b>', $drawn );
		}
		$this->terms( 'shop_manager', array( 'recommended' => 'best_selling' ) );
		self::assertSame( 'best_selling', get_option( Options::SETTINGS )['recommended_order'] );
	}

	public function test_who_cannot_manage_woocommerce_saves_no_terms(): void {
		$this->terms( 'editor' );
		self::assertFalse( get_option( Options::SETTINGS ) );
	}

	public function test_a_form_without_the_terms_leaves_them_as_they_are(): void {
		$this->terms( 'shop_manager' );
		unset( $_POST['cbuild_terms'] );
		$this->send( 'shop_manager', array( array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => '' ) ) );
		self::assertSame( 750, $this->service( ShopSettings::class )->terms()->discount );
		self::assertCount( 1, $this->service( ShopSettings::class )->attributeMapping() );
	}

	public function test_a_term_that_is_wrong_saves_nothing_and_is_shown_again_beside_what_is_wrong(): void {
		$this->terms( 'shop_manager' );
		$before = get_option( Options::SETTINGS );
		$evil   = '"><script>alert(1)</script>';
		$page   = $this->terms(
			'shop_manager',
			array(
				'discount' => '100',
				'rate'     => '5',
				'header'   => $evil,
				'fee'      => 'free',
				'coupons'  => 'kit',
			),
			array( array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => '' ) )
		);
		self::assertSame( $before, get_option( Options::SETTINGS ), 'not the mapping either' );
		ob_start();
		\WC_Admin_Settings::show_messages();
		self::assertStringContainsString( 'The settings were not saved. Each problem is shown beside its field.', (string) ob_get_clean() );

		$mapping = self::drawn( $page, 'mappingField' );
		self::assertStringNotContainsString( 'aria-invalid', $mapping, 'the mapping shows none of the terms\' problems' );
		self::assertStringNotContainsString( 'notice-error', $mapping );
		self::assertStringContainsString( 'value="pa_width"', $mapping, 'and is shown as sent' );

		$drawn = self::groups( $page );
		self::assertStringNotContainsString( '<script>', $drawn );
		self::assertSame( 4, substr_count( $drawn, 'aria-invalid="true"' ) );
		$wrong = array(
			'discount' => array( '100', 'Type a percentage below 100 with up to two decimals, or 0 for none.' ),
			'rate'     => array( '5', 'Type a whole number from 10 to 6,000.' ),
			'header'   => array( '&quot;&gt;', 'Type the header&#039;s name alone, such as X-Forwarded-For: letters, digits and hyphens, starting with a letter, 64 characters at most.' ),
			'fee'      => array( 'free', 'Type an amount with up to four decimals, or 0 for none.' ),
		);
		foreach ( $wrong as $field => $shown ) {
			self::assertMatchesRegularExpression( '/<input[^>]*id="cbuild-terms-' . $field . '"[^>]*value="' . preg_quote( $shown[0], '/' ) . '"[^>]*aria-describedby="cbuild-terms-' . $field . '-note cbuild-terms-' . $field . '-problem"[^>]*aria-invalid="true"/', $drawn, $field );
			self::assertStringContainsString( '<div class="notice notice-error inline" id="cbuild-terms-' . $field . '-problem"><p>' . $shown[1] . '</p></div>', $drawn, $field );
		}
		// What was right is shown as sent, not as saved.
		self::assertStringContainsString( '<option value="kit"  selected=\'selected\'>', $drawn );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-lead_time"[^>]*value="Two working days"/', $drawn );
	}

	public function test_a_long_lead_time_and_a_long_notice_are_each_named(): void {
		$page  = $this->terms( 'shop_manager', array( 'lead_time' => str_repeat( 'a', 201 ) ) );
		$drawn = self::groups( $page );
		self::assertStringContainsString( 'id="cbuild-terms-lead_time-problem"><p>The assembly time is too long. Use 200 characters or fewer.</p>', $drawn );
		$page  = $this->terms( 'shop_manager', array( 'returns_notice' => str_repeat( 'a', 1001 ) ) );
		$drawn = self::groups( $page );
		self::assertStringContainsString( 'id="cbuild-terms-returns_notice-problem"><p>The returns notice is too long. Use 1,000 characters or fewer.</p>', $drawn );
		$page  = $this->terms( 'shop_manager', array( 'coupons' => 'cart' ) );
		$drawn = self::groups( $page );
		self::assertStringContainsString( 'id="cbuild-terms-coupons-problem"><p>Choose where the coupon applies from the list.</p>', $drawn );
		self::assertFalse( get_option( Options::SETTINGS ) );
	}

	public function test_the_terms_draw_what_is_saved_with_the_shops_separator_and_every_control_named(): void {
		$drawn = self::groups( $this->page() );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-discount"[^>]*value="0"/', $drawn, 'a shop that has saved nothing' );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-rate"[^>]*value="120"/', $drawn );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-header"[^>]*value=""/', $drawn );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-fee"[^>]*value="0"/', $drawn );
		self::assertStringContainsString( '<option value="kit"  selected=\'selected\'>', $drawn );
		self::assertDoesNotMatchRegularExpression( '/id="cbuild-terms-default_on"[^>]*checked/', $drawn );

		$this->terms( 'shop_manager' );
		$drawn = self::groups( $this->page() );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-discount"[^>]*value="7,5"/', $drawn );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-fee"[^>]*value="15,5"/', $drawn );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-rate"[^>]*value="60"/', $drawn );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-header"[^>]*value="X-Forwarded-For"/', $drawn );
		self::assertStringContainsString( '<option value="parts"  selected=\'selected\'>', $drawn );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-default_on"[^>]*checked/', $drawn );
		self::assertStringContainsString( ">An assembled board\ncan&#039;t be &quot;returned&quot;.</textarea>", $drawn );
		self::assertStringNotContainsString( 'aria-invalid', $drawn );
		self::assertStringNotContainsString( 'notice-error', $drawn );
		foreach ( array( 'discount', 'coupons', 'recommended', 'rate', 'header', 'default_on', 'fee', 'lead_time', 'returns_notice' ) as $field ) {
			self::assertSame( 1, substr_count( $drawn, '<label for="cbuild-terms-' . $field . '">' ), $field . ': a visible label' );
			self::assertSame( 1, preg_match_all( '/\sid="cbuild-terms-' . $field . '"/', $drawn ), $field . ': for one control' );
			self::assertSame( 1, preg_match_all( '/\sname="cbuild_terms\[' . $field . '\]"/', $drawn ), $field );
		}
		self::assertSame( 9, substr_count( $drawn, '<th scope="row" class="titledesc">' ) );
		self::assertSame( '', self::groups_of( $this->page(), 'nothing' ), 'a group the tab does not have draws nothing' );
	}

	/**
	 * One group as the tab draws it.
	 *
	 * @param SettingsPage $page  The tab.
	 * @param string       $group The group.
	 */
	private static function groups_of( SettingsPage $page, string $group ): string {
		ob_start();
		$page->termsField( array( 'group' => $group ) );
		return (string) ob_get_clean();
	}

	public function test_the_schema_and_the_domain_agree_on_what_a_term_is(): void {
		$schema = wp_json_file_decode( CBUILD_PATH . 'schema/settings.json', array( 'associative' => true ) );
		self::assertIsArray( $schema );
		$kit = wp_json_file_decode( CBUILD_PATH . 'schema/kit-assembly.json', array( 'associative' => true ) );
		self::assertIsArray( $kit );
		$assembly = $schema['properties']['kit_defaults']['properties']['assembly'];
		foreach ( array( 'type', 'additionalProperties', 'required', 'properties' ) as $part ) {
			self::assertSame( $kit[ $part ], $assembly[ $part ], 'a new kit\'s assembly is a kit\'s: ' . $part );
		}
		self::assertSame( RouteTerms::RATE_MIN, $schema['properties']['rate_limit']['minimum'] );
		self::assertSame( RouteTerms::RATE_MAX, $schema['properties']['rate_limit']['maximum'] );
		self::assertSame( array( BuildTerms::ON_KIT, BuildTerms::ON_PARTS ), $schema['properties']['fixed_coupons']['enum'] );

		$accepts = static fn( array $document ): bool => true === rest_validate_value_from_schema( $document, $schema, 'cbuild_settings' );
		self::assertTrue( $accepts( BuildTerms::read( null )->toArray() ), 'the defaults' );
		$most = array(
			'build_discount'       => '99.99',
			'fixed_coupons'        => 'parts',
			'rate_limit'           => 6000,
			'trusted_proxy_header' => 'X' . str_repeat( '1', 63 ),
			'kit_defaults'         => array(
				'assembly' => array(
					'schema_version' => 1,
					'default_on'     => true,
					'fee'            => '999999999.9999',
					'lead_time'      => str_repeat( 'é', 200 ),
					'returns_notice' => str_repeat( 'é', 1000 ),
				),
			),
			'recommended_order'    => 'menu_order',
		);
		self::assertTrue( $accepts( $most ), 'the most each takes' );
		self::assertSame( array_diff_key( $most, array_flip( array( RouteTerms::RATE, RouteTerms::PROXY ) ) ), BuildTerms::read( $most )->toArray() );
		$route = RouteTerms::read( $most );
		self::assertSame( array( $most['rate_limit'], $most['trusted_proxy_header'] ), array( $route->rateLimit, $route->proxyHeader ) );

		// What the schema refuses, the reader does not take as a setting either.
		$none    = BuildTerms::read( null )->toArray();
		$refused = array(
			'all of it'          => array( 'build_discount' => '100' ),
			'three places'       => array( 'build_discount' => '5.125' ),
			'a number'           => array( 'build_discount' => 5 ),
			'a line after'       => array( 'build_discount' => "5\n" ),
			'the cart'           => array( 'fixed_coupons' => 'cart' ),
			'an order in a list' => array( 'recommended_order' => array( 'menu_order' ) ),
			'too few'            => array( 'rate_limit' => 9 ),
			'too many'           => array( 'rate_limit' => 6001 ),
			'a rate in text'     => array( 'rate_limit' => 'often' ),
			'a header with more' => array( 'trusted_proxy_header' => 'X-Real-IP: 1' ),
			'a long header'      => array( 'trusted_proxy_header' => 'X' . str_repeat( '1', 64 ) ),
			'defaults in text'   => array( 'kit_defaults' => 'none' ),
			'a fee in words'     => array( 'kit_defaults' => array( 'assembly' => array( 'fee' => 'free' ) + $none['kit_defaults']['assembly'] ) ),
			'a long lead time'   => array( 'kit_defaults' => array( 'assembly' => array( 'lead_time' => str_repeat( 'a', 201 ) ) + $none['kit_defaults']['assembly'] ) ),
		);
		$settings = $this->service( ShopSettings::class );
		foreach ( $refused as $what => $document ) {
			self::assertFalse( $accepts( $document ), $what );
			update_option( Options::SETTINGS, $document );
			self::assertSame( $none, $settings->terms()->toArray(), $what );
		}
	}

	// The 1.11.0 audit's ALL-A-2 (D-3322): the printing card shows the print terms as `Port\PrintTerms` reads them, the
	// port the save goes through, not a second read of the stored option.
	public function test_the_printing_card_shows_the_print_terms_as_their_port_reads_them(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$port           = new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPrintTerms();
		$port->settings = array( 'graphic_print_dpi' => 450 );
		ob_start();
		$this->page()->withPrinting( $port )->termsField( array( 'group' => 'printing' ) );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_print_dpi"[^>]*value="450"/', (string) ob_get_clean() );
		ob_start();
		$this->page()->termsField( array( 'group' => 'printing' ) );
		self::assertMatchesRegularExpression( '/id="cbuild-terms-graphic_print_dpi"[^>]*value="300"/', (string) ob_get_clean(), 'a page built without it reads the stored settings, as 1.10.0\'s container builds it' );
	}

	// Cowork's 1.10.0 review, #347 (D-3270): the settings screen says why a kit isn't on the shop's defaults, and where
	// the box that puts it on them is.
	public function test_the_settings_screen_says_why_a_kit_is_not_on_the_defaults_and_where_to_put_it_on_them(): void {
		KitFactory::kit( 'Kit of its own', array( Options::META_KIT_SETTINGS => array( 'shop_switches' => array() ) ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$page = $this->page()->withSwitches( $this->service( ShopDefaults::class ) );
		ob_start();
		$page->output();
		$html = (string) ob_get_clean();
		self::assertStringContainsString( 'The default for each kit feature that its Build tab sets to Shop default. A new kit starts on these. A kit set up before these defaults existed keeps its own features, and is listed under the cards.', $html, 'the card says which kits it reaches' );
		self::assertStringContainsString( 'To put every feature of a kit on them, tick Use the shop&#039;s defaults in the Layout card of its Build tab, then update the kit. To put one feature on them, choose Shop default for it.', $html, 'and the list says how to put a kit on them' );
	}

	// Cowork's 1.11.0 review, #363 (D-3720): the page with no script keeps each card's description and each field's
	// note, the reasons' quoted three tied to their field, while the admin kit's form now says each card's help too.
	public function test_the_page_with_no_script_keeps_each_cards_description_and_the_reasons_note_beside_the_kits_helps(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$page = $this->page();
		ob_start();
		$page->output();
		$html = (string) ob_get_clean();
		foreach ( Cards::all() as $key => $card ) {
			// WooCommerce draws a section's description through wptexturize(), as its curly apostrophes show.
			self::assertStringContainsString( wptexturize( $card['desc'] ), $html, $key . ' on the page' );
		}
		ob_start();
		$page->termsField( array( 'group' => 'printing' ) );
		$drawn = (string) ob_get_clean();
		self::assertMatchesRegularExpression( '/<textarea[^>]*id="cbuild-terms-graphic_refusals"[^>]*aria-describedby="cbuild-terms-graphic_refusals-note[" ]/', $drawn, 'the note read with the field' );
		self::assertStringContainsString( esc_html( PluginReasons::quoted() ), $drawn, 'the three, quoted, to copy' );
		$cards = array_column( $page->form()->toArray()['cards'], 'description', 'id' );
		$helped = 0;
		foreach ( Cards::all() as $key => $card ) {
			// A card with a help says it, one without says its description.
			self::assertSame( isset( $card['help'] ) ? $card['help'] : $card['desc'], $cards[ $key ], $key . ': the kit says the card\'s help' );
			$helped += isset( $card['help'] ) ? 1 : 0;
		}
		self::assertGreaterThan( 0, $helped, 'a card with a help is among them' );
		self::assertCount( count( Cards::all() ), $cards, 'and no card besides' );
	}
}

