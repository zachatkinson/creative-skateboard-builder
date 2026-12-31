<?php
/**
 * The settings, checked and saved.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Service\SettingsEditor;
use CreativeBranding\SkateboardBuilder\Service\ShopRoute;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopDefaults;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPrintTerms;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, Settings: the attribute mapping and which source wins. All of what is sent is saved, or none.
 */
final class SettingsEditorTest extends TestCase {

	private const ORDER = array( 'table', 'field', 'attribute' );

	private InMemoryShopSettings $settings;

	private SettingsEditor $editor;

	protected function setUp(): void {
		$this->settings = new InMemoryShopSettings();
		$this->editor   = new SettingsEditor( $this->settings );
	}

	/**
	 * A line as the form sends it.
	 */
	private static function line( string $attribute, string $spec, string $unit = '' ): array {
		return compact( 'attribute', 'spec', 'unit' );
	}

	/**
	 * The problems of a submission, as code@line.
	 *
	 * @param array<mixed> $lines The lines.
	 * @param array<mixed> $order The order.
	 * @return list<string>
	 */
	private function problems( array $lines, array $order = self::ORDER ): array {
		return array_map( static fn( array $problem ): string => $problem['code'] . '@' . $problem['line'], $this->editor->submit( $lines, $order )->problems );
	}

	public function test_a_mapping_and_an_order_with_nothing_wrong_are_saved(): void {
		$draft = $this->editor->submit(
			array( self::line( ' pa_width ', 'deck_width', 'in' ), self::line( 'Length', 'deck_length' ), self::line( 'pa_pattern', 'hole_pattern' ) ),
			array( 'field', 'attribute', 'table' )
		);
		self::assertTrue( $draft->saved() );
		self::assertSame( array(), $draft->problems );
		self::assertSame( 1, $this->settings->saves );
		self::assertSame(
			array(
				array( 'attribute' => 'pa_width', 'spec' => 'deck_width', 'unit' => 'in' ),
				array( 'attribute' => 'Length', 'spec' => 'deck_length', 'unit' => '' ),
				array( 'attribute' => 'pa_pattern', 'spec' => 'hole_pattern', 'unit' => '' ),
			),
			array_map( static fn( AttributeMap $map ): array => $map->toArray(), $this->settings->mapping )
		);
		self::assertSame( $draft->mapping, $this->settings->mapping );
		self::assertSame( array( 'field', 'attribute', 'table' ), $this->settings->order?->names() );
		self::assertSame( $draft->order, $this->settings->order );
	}

	public function test_a_blank_line_is_no_line_and_an_empty_mapping_is_saved(): void {
		$draft = $this->editor->submit(
			array( self::line( '', '' ), self::line( '  ', '', 'mm' ), 'not a line', array( 'attribute' => 7, 'spec' => null ), array() ),
			self::ORDER
		);
		self::assertTrue( $draft->saved() );
		self::assertSame( array(), $this->settings->mapping );
		self::assertSame( 1, $this->settings->saves );
		self::assertEquals( SourceOrder::standard(), $this->settings->order );
	}

	public function test_each_thing_wrong_with_a_line_is_named_with_its_line_as_the_screen_counts_them(): void {
		$long = str_repeat( 'a', 191 );
		self::assertSame(
			array(
				'mapping_attribute_missing@2',
				'mapping_spec_missing@4',
				'mapping_attribute_long@5',
				'mapping_spec_unknown@6',
				'mapping_unit_unknown@7',
				'mapping_unit_not_measure@8',
				'mapping_duplicate@9',
			),
			$this->problems(
				array(
					self::line( 'pa_width', 'deck_width' ),
					self::line( '', 'deck_width' ),
					self::line( '', '' ),
					self::line( 'pa_width', '' ),
					self::line( $long, 'deck_width' ),
					self::line( 'pa_width', 'deck_girth' ),
					self::line( 'pa_width', 'grip_width', 'cm' ),
					self::line( 'pa_pattern', 'hole_pattern', 'in' ),
					self::line( ' pa_width', 'deck_width', 'mm' ),
				)
			)
		);
		self::assertSame( 0, $this->settings->saves, 'one line wrong, and none of it is saved' );
		self::assertNull( $this->settings->order );
	}

	public function test_what_is_checked_first(): void {
		$long = str_repeat( 'a', 191 );
		self::assertSame( array( 'mapping_spec_missing@1' ), $this->problems( array( self::line( $long, '', 'cm' ) ) ) );
		self::assertSame( array( 'mapping_attribute_long@1' ), $this->problems( array( self::line( $long, 'deck_girth', 'cm' ) ) ) );
		self::assertSame( array( 'mapping_spec_unknown@1' ), $this->problems( array( self::line( 'a', 'deck_girth', 'cm' ) ) ) );
		self::assertSame( array( 'mapping_unit_unknown@1' ), $this->problems( array( self::line( 'a', 'hole_pattern', 'cm' ) ) ) );
		self::assertSame( array(), $this->problems( array( self::line( str_repeat( 'a', 190 ), 'deck_width', 'mm' ) ) ), 'a name of 190 characters is kept' );
	}

	public function test_two_attributes_may_feed_one_spec_and_one_attribute_two_specs(): void {
		$lines = array( self::line( 'pa_width', 'deck_width' ), self::line( 'Width', 'deck_width' ), self::line( 'pa_width', 'grip_width' ) );
		self::assertSame( array(), $this->problems( $lines ), 'the Catalogue check shows where they disagree (D-069)' );
		self::assertCount( 3, $this->settings->mapping );
		self::assertSame( array( 'mapping_duplicate@2', 'mapping_duplicate@4' ), $this->problems( array( $lines[0], $lines[0], $lines[1], $lines[1] ) ) );
	}

	public function test_a_line_that_was_refused_does_not_make_a_later_one_a_duplicate(): void {
		self::assertSame(
			array( 'mapping_unit_unknown@1' ),
			$this->problems( array( self::line( 'pa_width', 'deck_width', 'cm' ), self::line( 'pa_width', 'deck_width' ) ) )
		);
	}

	public function test_a_mapping_holds_fifty_lines_at_most(): void {
		$lines = array();
		foreach ( range( 1, 50 ) as $number ) {
			$lines[] = self::line( 'attribute ' . $number, 'deck_width' );
		}
		self::assertSame( 50, SettingsEditor::MAX_LINES );
		self::assertSame( array(), $this->problems( $lines ) );
		self::assertCount( 50, $this->settings->mapping );
		$lines[] = self::line( 'attribute 51', 'deck_width' );
		self::assertSame( array( 'mapping_too_many@0' ), $this->problems( $lines ) );
		self::assertSame( 1, $this->settings->saves );
	}

	public function test_an_order_that_is_not_each_source_once_is_refused_with_the_mapping(): void {
		$lines = array( self::line( 'pa_width', 'deck_width' ) );
		foreach ( array( array(), array( 'table', 'field' ), array( 'table', 'table', 'field' ), array( 'table', 'field', 'feed' ), array( 'table', 'field', 'attribute', 'table' ) ) as $order ) {
			$draft = $this->editor->submit( $lines, $order );
			self::assertFalse( $draft->saved() );
			self::assertNull( $draft->order );
			self::assertCount( 1, $draft->mapping, 'the lines that read are kept for the screen' );
			self::assertSame( array( array( 'code' => 'order_invalid', 'line' => 0 ) ), $draft->problems );
		}
		self::assertSame( 0, $this->settings->saves );
		self::assertSame(
			array( 'mapping_spec_missing@1', 'order_invalid@0' ),
			$this->problems( array( self::line( 'pa_width', '' ) ), array() ),
			'both are told at once'
		);
	}

	public function test_the_codes_are_the_ones_the_screen_has_words_for(): void {
		self::assertSame(
			array( 'mapping_attribute_missing', 'mapping_spec_missing', 'mapping_attribute_long', 'mapping_spec_unknown', 'mapping_unit_unknown', 'mapping_unit_not_measure', 'mapping_duplicate', 'mapping_too_many', 'order_invalid' ),
			array( SettingsEditor::ATTRIBUTE_MISSING, SettingsEditor::SPEC_MISSING, SettingsEditor::ATTRIBUTE_LONG, SettingsEditor::SPEC_UNKNOWN, SettingsEditor::UNIT_UNKNOWN, SettingsEditor::UNIT_NOT_MEASURE, SettingsEditor::DUPLICATE, SettingsEditor::TOO_MANY, SettingsEditor::ORDER_INVALID )
		);
	}

	/**
	 * The terms as the form sends them, with nothing wrong.
	 */
	private const array TERMS = array(
		'discount'       => '7,5',
		'coupons'        => 'parts',
		'rate'           => '60',
		'header'         => ' CF-Connecting-IP ',
		'default_on'     => '1',
		'fee'            => '15,50',
		'lead_time'      => ' Two working days ',
		'returns_notice' => 'An assembled board cannot be returned.',
	);

	/**
	 * The problems of the terms, as code@line, and the field each is on (the cohesion review's C-40).
	 *
	 * @param array<string, mixed> $terms The fields that differ from the ones with nothing wrong.
	 * @return list<string>
	 */
	private function wrong( array $terms ): array {
		return array_map( static fn( array $problem ): string => $problem['code'] . '@' . $problem['line'] . ' ' . ( $problem['field'] ?? '' ), $this->editor->submit( array(), self::ORDER, $terms + self::TERMS, ',' )->problems );
	}

	// Module A (D-2112): the graphics' five settings are sent with the terms, saved with them, and each one out of its
	// range is refused on its field, and nothing is saved.
	public function test_the_graphics_settings_are_saved_with_the_terms_and_each_one_out_of_range_is_refused(): void {
		$graphics = new InMemoryGraphics();
		$editor   = $this->editor->withGraphics( $graphics );
		$sent     = self::TERMS + array(
			'graphic_megabytes'      => '20',
			'graphic_megapixels'     => '40',
			'graphic_count'          => '8',
			'graphic_hourly'         => '12',
			'graphic_unordered_days' => '14',
		);
		self::assertTrue( $editor->submit( array(), self::ORDER, $sent, ',' )->saved() );
		self::assertSame(
			array(
				'graphic_megabytes'      => 20,
				'graphic_megapixels'     => 40,
				'graphic_count'          => 8,
				'graphic_hourly'         => 12,
				'graphic_site_count'     => 200,
				'graphic_unordered_days' => 14,
				'graphic_ordered_days'   => 90,
				'graphic_space_margin'   => 500,
			),
			$graphics->settings,
			'one not sent keeps the stored'
		);

		$draft = $editor->submit( array(), self::ORDER, array( 'graphic_megabytes' => '51', 'graphic_ordered_days' => '0' ) + $sent, ',' );
		self::assertFalse( $draft->saved() );
		self::assertSame(
			array(
				array( 'code' => 'graphic_megabytes_invalid', 'field' => 'graphic_megabytes', 'line' => 0 ),
				array( 'code' => 'graphic_ordered_days_invalid', 'field' => 'graphic_ordered_days', 'line' => 0 ),
			),
			$draft->problems
		);
		self::assertSame( 20, $graphics->settings['graphic_megabytes'], 'nothing saved' );
		self::assertSame( 1, $this->settings->saves, 'nor the terms' );

		$this->editor->submit( array(), self::ORDER, array( 'graphic_megabytes' => '51' ) + $sent, ',' );
		self::assertSame( 2, $this->settings->saves, 'an editor the previous release built takes no graphics\' settings' );

		$editor->submit( array(), self::ORDER, null, ',' );
		self::assertSame( 20, $graphics->settings['graphic_megabytes'], 'no terms sent, the graphics\' settings stay' );
	}

	// D-2492: the shop's defaults for the kits' switches are sent with the terms and saved with them; a value not of a
	// switch's kind keeps the shop's, and a form that sends none, as one drawn before 1.10.0, saves none.
	public function test_the_kit_switches_defaults_are_saved_with_the_terms(): void {
		$defaults = new InMemoryShopDefaults( ShopSwitches::read( array( 'switch_defaults' => array( 'picks' => false ) ) ) );
		$editor   = $this->editor->withSwitches( $defaults );
		$sent     = array(
			'switch_guide'      => '0',
			'switch_picks'      => '1',
			'switch_board_view' => '3d',
			'switch_ratings'    => 'maybe',
			'switch_ar'         => '0',
		);
		self::assertTrue( $editor->submit( array(), self::ORDER, $sent + self::TERMS, ',' )->saved() );
		self::assertSame( 1, $defaults->saves );
		$expected = ShopSwitches::read( null )->with( 'guide', false )->with( 'board_view', '3d' )->with( 'ar', false );
		self::assertSame( $expected->toArray(), $defaults->stored->toArray(), 'picks sent 1 is on again; ratings sent as no choice keeps the shop\'s' );

		self::assertTrue( $editor->submit( array(), self::ORDER, self::TERMS, ',' )->saved() );
		self::assertSame( 1, $defaults->saves, 'a form that sends none saves none' );
		$editor->submit( array(), self::ORDER, null, ',' );
		self::assertSame( 1, $defaults->saves, 'no terms sent' );
		self::assertFalse( $editor->submit( array(), self::ORDER, array( 'discount' => 'x' ) + $sent + self::TERMS, ',' )->saved() );
		self::assertSame( 1, $defaults->saves, 'nothing is saved with a term refused' );
		self::assertTrue( $this->editor->submit( array(), self::ORDER, $sent + self::TERMS, ',' )->saved(), 'an editor the previous release built takes no defaults' );
		self::assertSame( 1, $defaults->saves );
	}

	// TEST-1 (D-2140): a form drawn before 1.9.0 sends none of the graphics' settings, and what is stored for them is
	// left as it is, not written again with its defaults.
	public function test_terms_sent_with_none_of_the_graphics_settings_leave_them_as_stored(): void {
		$graphics = new InMemoryGraphics();
		self::assertTrue( $this->editor->withGraphics( $graphics )->submit( array(), self::ORDER, self::TERMS, ',' )->saved() );
		self::assertSame( array(), $graphics->settings );
	}

	// A3 (D-2200): the printing's seven settings are sent with the terms and saved with them; one sent wrong is refused
	// on its field and nothing is saved; one not sent keeps the stored; an editor an earlier release built takes none.
	public function test_the_printing_settings_are_saved_with_the_terms_and_each_one_wrong_is_refused(): void {
		$printing = new InMemoryPrintTerms();
		$printing->settings = array( 'graphic_print_dpi' => 600 );
		$editor   = $this->editor->withGraphics( new InMemoryGraphics() )->withPrinting( $printing );
		$sent     = self::TERMS + array(
			'graphic_lead_days'    => '10',
			'graphic_white'        => 'white',
			'graphic_print_type'   => 'jpeg',
			'graphic_print_colour' => 'cmyk',
			'graphic_print_bleed'  => '0,25',
			'graphic_refusals'     => "It isn't yours.\nIt is too soft.",
		);
		self::assertTrue( $editor->submit( array(), self::ORDER, $sent, ',' )->saved() );
		self::assertSame(
			array(
				'graphic_print_dpi'    => 600,
				'graphic_least_dpi'    => 100,
				'graphic_lead_days'    => 10,
				'graphic_white'        => 'white',
				'graphic_print_type'   => 'jpeg',
				'graphic_print_bleed'  => '0.25',
				'graphic_refusals'     => "It isn't yours.\nIt is too soft.",
			),
			$printing->settings,
			'the resolution not sent keeps the stored, and a colour sent is no setting (D-2503)'
		);

		$draft = $editor->submit( array(), self::ORDER, array( 'graphic_print_dpi' => '100', 'graphic_white' => 'grey', 'graphic_lead_days' => '3' ) + $sent, ',' );
		self::assertFalse( $draft->saved() );
		self::assertSame(
			array(
				array( 'code' => 'graphic_print_dpi_invalid', 'field' => 'graphic_print_dpi', 'line' => 0 ),
				array( 'code' => 'graphic_white_invalid', 'field' => 'graphic_white', 'line' => 0 ),
			),
			$draft->problems
		);
		self::assertSame( 10, $printing->settings['graphic_lead_days'], 'nothing saved' );
		self::assertSame( 1, $this->settings->saves, 'nor the terms' );

		$plain = $this->editor->withGraphics( new InMemoryGraphics() );
		$plain->withPrinting( $printing );
		self::assertTrue( $plain->submit( array(), self::ORDER, array( 'graphic_print_dpi' => '100' ) + $sent, ',' )->saved(), 'an editor an earlier release built takes no printing settings, and a copy given them leaves it so' );

		$fresh = new InMemoryPrintTerms();
		self::assertTrue( $this->editor->withPrinting( $fresh )->submit( array(), self::ORDER, self::TERMS, ',' )->saved() );
		self::assertSame( array(), $fresh->settings, 'none sent, none written' );
		$this->editor->withPrinting( $fresh )->submit( array(), self::ORDER, null, ',' );
		self::assertSame( array(), $fresh->settings, 'no terms sent, the printing settings stay' );
	}

	public function test_the_terms_are_saved_with_the_mapping_as_the_settings_write_them(): void {
		$draft = $this->editor->submit( array( self::line( 'pa_width', 'deck_width' ) ), self::ORDER, self::TERMS, ',' );
		self::assertTrue( $draft->saved() );
		self::assertSame( 1, $this->settings->saves );
		self::assertNotNull( $draft->terms );
		self::assertSame( $draft->terms, $this->settings->terms() );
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
						'returns_notice' => 'An assembled board cannot be returned.',
					),
				),
				'recommended_order'    => 'best_selling',
			),
			$this->settings->terms()->toArray()
		);
		// The route's two are its own, saved beside the build terms, which hold none of them from 1.15.0 (D-4240).
		self::assertSame(
			array(
				'rate_limit'           => 60,
				'trusted_proxy_header' => 'CF-Connecting-IP',
			),
			$this->settings->route
		);
	}

	// The options audit's B1 (D-661): the Recommended order is one of its two choices, kept as the shop has it where
	// none is sent, and anything else is refused with its code.
	public function test_the_recommended_order_is_saved_kept_where_none_is_sent_and_refused_where_it_is_no_choice(): void {
		$this->editor->submit( array(), self::ORDER, array( 'recommended' => 'menu_order' ) + self::TERMS, ',' );
		self::assertSame( 'menu_order', $this->settings->terms()->recommendedOrder );
		$this->editor->submit( array(), self::ORDER, self::TERMS, ',' );
		self::assertSame( 'menu_order', $this->settings->terms()->recommendedOrder, 'none sent: kept' );
		self::assertSame( array( 'recommended_order_unknown@0 recommended' ), $this->wrong( array( 'recommended' => 'newest' ) ) );
		self::assertSame( 'menu_order', $this->settings->terms()->recommendedOrder, 'nothing saved' );
		self::assertSame( array(), $this->wrong( array( 'recommended' => ' best_selling ' ) ), 'as typed, trimmed' );
		self::assertSame( 'best_selling', $this->settings->terms()->recommendedOrder );
	}

	public function test_fields_left_empty_are_no_discount_no_header_and_no_fee(): void {
		$draft = $this->editor->submit(
			array(),
			self::ORDER,
			array(
				'discount' => '',
				'coupons'  => 'kit',
				'rate'     => '120',
			)
		);
		self::assertTrue( $draft->saved() );
		self::assertSame( BuildTerms::read( null )->toArray(), $this->settings->terms()->toArray() );
		self::assertSame( array( 120, '' ), array( ShopRoute::of( $this->settings )->rateLimit, ShopRoute::of( $this->settings )->proxyHeader ) );
	}

	// D-4240: settings that cannot answer for the route, 1.14.0's object in the request that replaces the files, save
	// the rest of the terms, and the route's two are left as they are.
	public function test_settings_that_cannot_answer_for_the_route_save_the_rest(): void {
		$settings = $this->createMock( ShopSettings::class );
		$settings->method( 'terms' )->willReturn( BuildTerms::read( null ) );
		$settings->expects( self::once() )->method( 'save' );
		self::assertTrue( ( new SettingsEditor( $settings ) )->submit( array(), self::ORDER, self::TERMS, ',' )->saved() );
	}

	public function test_a_submission_without_terms_leaves_the_terms_as_they_are(): void {
		$this->editor->submit( array(), self::ORDER, self::TERMS, ',' );
		$draft = $this->editor->submit( array( self::line( 'pa_width', 'deck_width' ) ), self::ORDER );
		self::assertTrue( $draft->saved() );
		self::assertNull( $draft->terms );
		self::assertSame( 750, $this->settings->terms()->discount );
		self::assertSame( 60, ShopRoute::of( $this->settings )->rateLimit, 'the route\'s kept too' );
		self::assertCount( 1, $this->settings->mapping );
	}

	public function test_a_point_is_read_whatever_the_shops_separator(): void {
		self::assertSame(
			array(),
			$this->wrong(
				array(
					'discount' => '7.5',
					'fee'      => '15.50',
				)
			)
		);
		self::assertSame( 750, $this->settings->terms()->discount );
		self::assertSame( '15.5', $this->settings->terms()->assembly['fee'] );
	}

	/**
	 * @return iterable<string, array{array<string, mixed>, list<string>}>
	 */
	public static function wrongTerms(): iterable {
		yield 'a discount of everything' => array( array( 'discount' => '100' ), array( 'discount_invalid@0 discount' ) );
		yield 'a discount in words' => array( array( 'discount' => 'five' ), array( 'discount_invalid@0 discount' ) );
		yield 'a discount with three places' => array( array( 'discount' => '5,125' ), array( 'discount_invalid@0 discount' ) );
		yield 'coupons somewhere else' => array( array( 'coupons' => 'cart' ), array( 'coupons_invalid@0 coupons' ) );
		yield 'no coupons choice' => array( array( 'coupons' => '' ), array( 'coupons_invalid@0 coupons' ) );
		yield 'a rate below the least' => array( array( 'rate' => '9' ), array( 'rate_invalid@0 rate' ) );
		yield 'a rate above the most' => array( array( 'rate' => '6001' ), array( 'rate_invalid@0 rate' ) );
		yield 'a rate with a point' => array( array( 'rate' => '120.5' ), array( 'rate_invalid@0 rate' ) );
		yield 'a rate with a sign' => array( array( 'rate' => '+120' ), array( 'rate_invalid@0 rate' ) );
		yield 'a rate too long to be a number' => array( array( 'rate' => '00000000000000000000120' ), array( 'rate_invalid@0 rate' ) );
		yield 'no rate' => array( array( 'rate' => '' ), array( 'rate_invalid@0 rate' ) );
		yield 'a header with a space' => array( array( 'header' => 'X Real IP' ), array( 'header_invalid@0 header' ) );
		yield 'a header as PHP names it' => array( array( 'header' => 'HTTP_X_REAL_IP' ), array( 'header_invalid@0 header' ) );
		yield 'a fee in words' => array( array( 'fee' => 'free' ), array( 'fee_invalid@0 fee' ) );
		yield 'a fee with five places' => array( array( 'fee' => '1,00001' ), array( 'fee_invalid@0 fee' ) );
		yield 'a long lead time' => array( array( 'lead_time' => str_repeat( 'a', 201 ) ), array( 'lead_time_long@0 lead_time' ) );
		yield 'a long returns notice' => array( array( 'returns_notice' => str_repeat( 'a', 1001 ) ), array( 'returns_notice_long@0 returns_notice' ) );
		yield 'every field wrong' => array(
			array(
				'discount' => '-1',
				'coupons'  => 'both',
				'rate'     => 'often',
				'header'   => 'X:Y',
				'fee'      => '-1',
			),
			array( 'discount_invalid@0 discount', 'coupons_invalid@0 coupons', 'rate_invalid@0 rate', 'header_invalid@0 header', 'fee_invalid@0 fee' ),
		);
	}

	/**
	 * @param array<string, mixed> $terms    The fields that are wrong.
	 * @param list<string>         $problems What is said of them.
	 */
	#[DataProvider( 'wrongTerms' )]
	public function test_a_term_that_is_wrong_is_named_and_nothing_is_saved( array $terms, array $problems ): void {
		self::assertNotSame( array(), $problems, 'every case here is wrong' );
		self::assertSame( $problems, $this->wrong( $terms ) );
		self::assertSame( 0, $this->settings->saves );
		self::assertSame( array(), $this->settings->route, 'nor the route\'s' );
	}

	// Not a wrong term but none: a discount sent as no text is read as empty, nothing is named and the terms are saved
	// (its own case, out of the wrong terms' list, whose title says nothing is saved: ALL-K5-12).
	public function test_a_discount_that_is_no_text_is_read_as_none_and_saved(): void {
		self::assertSame( array(), $this->wrong( array( 'discount' => array( '5' ) ) ) );
		self::assertSame( 1, $this->settings->saves );
		self::assertSame( 0, $this->settings->terms()->discount );
	}

	/**
	 * The 1.9.0 release audit's COH-A8 (D-2336): the least and the most rate the route takes are saved, however
	 * many digits the most has.
	 */
	public function test_the_least_and_the_most_rate_are_saved(): void {
		foreach ( array( RouteTerms::RATE_MIN, RouteTerms::RATE_MAX ) as $rate ) {
			self::assertSame( array(), $this->wrong( array( 'rate' => (string) $rate ) ), (string) $rate );
		}
		self::assertSame( array( 'rate_invalid@0 rate' ), $this->wrong( array( 'rate' => '0' . RouteTerms::RATE_MAX ) ), 'a digit more than the most has is no rate' );
	}

	public function test_a_wrong_term_keeps_a_good_mapping_from_saving_and_a_wrong_line_keeps_good_terms(): void {
		$draft = $this->editor->submit( array( self::line( 'pa_width', 'deck_width' ) ), self::ORDER, array( 'rate' => '1' ) + self::TERMS, ',' );
		self::assertFalse( $draft->saved() );
		self::assertNull( $draft->terms );
		self::assertCount( 1, $draft->mapping );

		$draft = $this->editor->submit( array( self::line( 'pa_width', 'nothing' ) ), self::ORDER, self::TERMS, ',' );
		self::assertFalse( $draft->saved() );
		self::assertNotNull( $draft->terms );
		self::assertSame( 0, $this->settings->saves );
		self::assertSame( 0, $this->settings->terms()->discount );
	}

	public function test_the_most_and_the_least_a_field_takes_are_taken(): void {
		self::assertSame(
			array(),
			$this->wrong(
				array(
					'discount'       => '99,99',
					'rate'           => '6000',
					'lead_time'      => str_repeat( 'é', 200 ),
					'returns_notice' => str_repeat( 'é', 1000 ),
				)
			)
		);
		self::assertSame( array(), $this->wrong( array( 'rate' => '10' ) ) );
		self::assertSame( 10, ShopRoute::of( $this->settings )->rateLimit );
	}
}
