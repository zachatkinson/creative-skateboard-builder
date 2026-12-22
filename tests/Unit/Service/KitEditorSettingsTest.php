<?php
/**
 * What the Build tab sends: the questions, the guides, the assembly time and the fee.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\DocumentError;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitEditorFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, The kit's Build tab: each setting is checked against its schema; one that fails isn't saved, the rest saves, and each problem is named with its field. The questions, the width and wheel guides and the assembly settings.
 */
final class KitEditorSettingsTest extends TestCase {

	use KitEditorFixture;

	// The options audit's C1 (D-652): a slot's question is typed in its row and kept in the settings by the slot's key,
	// so the slots document is as 1.4.0 reads it. A slot with none, or a form without the slots, changes nothing else.
	public function test_each_slots_question_is_kept_in_the_settings_by_the_slots_key(): void {
		$sent                          = self::sent();
		$sent['slots'][0]['question']  = '  Which deck do you ride?  ';
		$sent['slots'][2]['question']  = '   ';
		$sent['slots'][7]              = array(
			'label'    => 'Stickers',
			'units'    => '1',
			'question' => 'Any stickers?',
		);
		$draft = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems );
		self::assertSame(
			array(
				'schema_version' => 1,
				'slot_questions' => array(
					'deck'     => 'Which deck do you ride?',
					'stickers' => 'Any stickers?',
				),
			),
			$draft->documents[ Codes::SETTINGS ] ?? null,
			'none stored and the settings not sent: the questions alone'
		);
		self::assertArrayNotHasKey( 'question', $draft->documents[ self::SLOTS ]['slots'][0], 'the slots document is as 1.4.0 reads it' );

		$stored                        = self::stored();
		$stored[ Codes::SETTINGS ] = array(
			'schema_version' => 1,
			'assembly'       => 'never',
			'slot_questions' => array( 'trucks' => 'Which trucks?' ),
		);
		self::assertSame(
			array(
				'schema_version' => 1,
				'assembly'       => 'never',
				'slot_questions' => array(
					'deck'     => 'Which deck do you ride?',
					'stickers' => 'Any stickers?',
				),
			),
			$this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ] ?? null,
			'the settings not sent: the kit\'s kept, and the questions in place of its own'
		);
		$sent['settings'] = array( 'start_button' => '1' );
		self::assertSame(
			array(
				'deck'     => 'Which deck do you ride?',
				'stickers' => 'Any stickers?',
			),
			$this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ]['slot_questions'] ?? null,
			'the settings sent with the slots'
		);

		$plain = self::sent();
		self::assertArrayNotHasKey( Codes::SETTINGS, $this->editor->draft( $plain, self::stored() )->documents, 'no question and no settings: none written' );
		$cleared = $this->editor->draft( $plain, $stored )->documents[ Codes::SETTINGS ] ?? array();
		self::assertSame( array( 'schema_version' => 1, 'assembly' => 'never' ), $cleared, 'every question emptied: the kit\'s go' );

		$alone = array( 'settings' => array( 'start_button' => '1' ) );
		self::assertSame( array( 'trucks' => 'Which trucks?' ), $this->editor->draft( $alone, $stored )->documents[ Codes::SETTINGS ]['slot_questions'] ?? null, 'the slots not sent: the kit\'s questions kept' );

		$long                         = self::sent();
		$long['slots'][1]['question'] = str_repeat( 'é', 85 );
		self::assertSame( array( 'trucks' => str_repeat( 'é', 80 ) ), $this->editor->draft( $long, self::stored() )->documents[ Codes::SETTINGS ]['slot_questions'] ?? null, 'cut to 80 characters, as the field takes' );
		$long['slots'][1]['question'] = str_repeat( 'a', 79 ) . ' bcd';
		self::assertSame( array( 'trucks' => str_repeat( 'a', 79 ) ), $this->editor->draft( $long, self::stored() )->documents[ Codes::SETTINGS ]['slot_questions'] ?? null, 'and a space it is cut at, trimmed' );
		$long['slots'][1]['question'] = array( 'Which trucks?' );
		self::assertArrayNotHasKey( Codes::SETTINGS, $this->editor->draft( $long, self::stored() )->documents, 'a question that is not text is none' );
	}

	// C1 (D-652): slots refused keep the questions the kit has, since a new slot's key is made only once it is saved.
	public function test_slots_refused_keep_the_kits_questions(): void {
		$stored                        = self::stored();
		$stored[ Codes::SETTINGS ] = array(
			'schema_version' => 1,
			'slot_questions' => array( 'trucks' => 'Which trucks?' ),
		);
		$sent                         = self::sent();
		$sent['slots'][1]['question'] = 'Which trucks fit?';
		$sent['slots'][3]['units']    = 'two';
		$draft                        = $this->editor->draft( $sent, $stored );
		self::assertSame( array( 'slots document_wrong_type slots[3].units' ), self::problems( $draft ) );
		self::assertArrayNotHasKey( Codes::SETTINGS, $draft->documents, 'the settings not sent: nothing written' );
		$sent['settings'] = array( 'start_button' => '' );
		$draft            = $this->editor->draft( $sent, $stored );
		self::assertSame( array( 'trucks' => 'Which trucks?' ), $draft->documents[ Codes::SETTINGS ]['slot_questions'] ?? null, 'the settings sent: the kit\'s questions kept' );
		self::assertFalse( $draft->documents[ Codes::SETTINGS ]['start_button'] ?? null, 'and the rest saved' );
	}

	// #113: the Builder page is a page's ID, or nothing for the kit's own page. Where the tab says which pages may be
	// chosen, any other is refused; a select not sent at all keeps the page the kit has.
	public function test_the_builder_page_is_kept_as_an_id_and_one_not_offered_is_refused(): void {
		$sent           = self::sent();
		$sent['settings'] = array(
			'builder_page' => '42',
			'start_button' => '1',
		);
		$draft          = $this->editor->draft( $sent, self::stored(), '.', array( 42, 43 ) );
		self::assertSame( array(), $draft->problems );
		self::assertSame( array( 'schema_version' => 1, 'start_button' => true, 'builder_page' => 42 ), $draft->documents[ Codes::SETTINGS ] );

		foreach ( array( '', '0', ' ' ) as $own ) {
			$sent['settings']['builder_page'] = $own;
			$draft                          = $this->editor->draft( $sent, self::stored(), '.', array( 42 ) );
			self::assertSame( array(), $draft->problems, var_export( $own, true ) );
			self::assertArrayNotHasKey( 'builder_page', $draft->documents[ Codes::SETTINGS ], 'the kit\'s own page: ' . var_export( $own, true ) );
		}

		$sent['settings']['builder_page'] = '44';
		$draft                          = $this->editor->draft( $sent, self::stored(), '.', array( 42, 43 ) );
		self::assertSame( array( 'settings ' . Codes::BUILDER_PAGE . ' builder_page' ), self::problems( $draft ), 'a page the tab does not offer' );
		self::assertSame( array( 'schema_version' => 1, 'start_button' => true ), $draft->documents[ Codes::SETTINGS ] ?? null, 'the rest saved, with the page the kit has: none (D-385)' );
		self::assertSame( 44, $draft->refused[ Codes::SETTINGS ]['builder_page'] ?? null, 'shown as chosen' );

		// Settings refused for another field too: each is named at its own field, and the page is checked as well.
		$sent['settings']['width_guide'] = array( 'rows' => array( array( 'shoe' => 'EU 40', 'from' => '21' ) ) );
		$draft                         = $this->editor->draft( $sent, self::stored(), '.', array( 42, 43 ) );
		self::assertSame( array( 'settings ' . Codes::GUIDE_WIDTH . ' width_guide.rows[0].from', 'settings ' . Codes::BUILDER_PAGE . ' builder_page' ), self::problems( $draft ) );
		unset( $sent['settings']['width_guide'] );

		$sent['settings']['builder_page'] = 'https://elsewhere.example/';
		$draft                          = $this->editor->draft( $sent, self::stored(), '.', array( 42 ) );
		self::assertSame( array( 'settings document_wrong_type builder_page' ), self::problems( $draft ), 'an address is no page' );

		$sent['settings']['builder_page'] = '44';
		$draft                          = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array(), $draft->problems, 'where the tab names no pages, none is checked' );

		unset( $sent['settings']['builder_page'] );
		$stored                     = self::stored();
		$stored[ Codes::SETTINGS ] = array(
			'schema_version' => 1,
			'builder_page'   => 43,
		);
		$draft                      = $this->editor->draft( $sent, $stored, '.', array() );
		self::assertSame( array(), $draft->problems );
		self::assertSame( 43, $draft->documents[ Codes::SETTINGS ]['builder_page'] ?? null, 'a form with no Builder page keeps the kit\'s' );
	}

	// #114: the width guide's section. A box to show the guide, a box for the plugin's rows, and the shop's own rows,
	// each width as the shop writes a measure. A row left empty is no row, and the plugin's rows store none.
	public function test_the_width_guide_keeps_the_shops_rows_or_the_plugins_and_whether_it_is_shown(): void {
		$sent           = self::sent();
		$sent['settings'] = array(
			'width_guide' => array(
				'shown' => '1',
				'rows'  => array(
					array( 'shoe' => ' EU 38 to 40 ', 'from' => '7,75', 'to' => '8 in' ),
					array( 'shoe' => '', 'from' => '', 'to' => '' ),
					array( 'shoe' => 'EU 41 and up', 'from' => '8 1/4', 'to' => '' ),
				),
			),
		);
		$draft = $this->editor->draft( $sent, self::stored(), ',' );
		self::assertSame( array(), $draft->problems );
		self::assertSame(
			array(
				'shown' => true,
				'rows'  => array(
					array( 'shoe' => 'EU 38 to 40', 'from' => '7.75', 'to' => '8' ),
					array( 'shoe' => 'EU 41 and up', 'from' => '8.25' ),
				),
			),
			$draft->documents[ Codes::SETTINGS ]['width_guide'] ?? null
		);

		// The plugin's rows ticked: whatever the rows hold, none is stored, and the guide shows the plugin's.
		$sent['settings']['width_guide']['plugins'] = '1';
		unset( $sent['settings']['width_guide']['shown'] );
		$draft = $this->editor->draft( $sent, self::stored(), ',' );
		self::assertSame( array( 'shown' => false ), $draft->documents[ Codes::SETTINGS ]['width_guide'] ?? null, 'hidden, with the plugin\'s rows' );

		// No rows typed is the plugin's rows too.
		$sent['settings']['width_guide'] = array(
			'shown' => '1',
			'rows'  => array( array( 'shoe' => ' ', 'from' => '', 'to' => '' ) ),
		);
		$draft = $this->editor->draft( $sent, self::stored() );
		self::assertSame( array( 'shown' => true ), $draft->documents[ Codes::SETTINGS ]['width_guide'] ?? null );

		// Settings that send no guide store none, and the kit shows the plugin's rows.
		$sent['settings'] = array( 'start_button' => '1' );
		self::assertArrayNotHasKey( 'width_guide', $this->editor->draft( $sent, self::stored() )->documents[ Codes::SETTINGS ] );
	}

	// #114: what is wrong with a row is named at its field, and the settings are not saved.
	public function test_a_width_guide_row_that_is_wrong_is_named_at_its_field(): void {
		foreach ( array(
			'a width with no shoe size'      => array( array( 'shoe' => '', 'from' => '8', 'to' => '' ), 'settings document_field_missing width_guide.rows[1].shoe' ),
			'a shoe size with no width'      => array( array( 'shoe' => 'EU 40', 'from' => '', 'to' => '8.5' ), 'settings document_field_missing width_guide.rows[1].from' ),
			'a width that is no number'      => array( array( 'shoe' => 'EU 40', 'from' => 'eight', 'to' => '' ), 'settings document_bad_measure width_guide.rows[1].from' ),
			'a width no deck has'            => array( array( 'shoe' => 'EU 40', 'from' => '8', 'to' => '21' ), 'settings ' . Codes::GUIDE_WIDTH . ' width_guide.rows[1].to' ),
			'a shoe size the guide has'      => array( array( 'shoe' => 'EU 38', 'from' => '8', 'to' => '' ), 'settings ' . Codes::GUIDE_SHOE_TWICE . ' width_guide.rows[1].shoe' ),
			'a widest under the narrowest'   => array( array( 'shoe' => 'EU 40', 'from' => '8.5', 'to' => '8' ), 'settings rules_out_of_order width_guide.rows[1].to' ),
		) as $case => [ $row, $expected ] ) {
			$sent           = self::sent();
			$sent['settings'] = array(
				'width_guide' => array(
					'shown' => '1',
					'rows'  => array( array( 'shoe' => 'EU 38', 'from' => '7.75' ), $row ),
				),
			);
			$draft          = $this->editor->draft( $sent, self::stored() );
			self::assertSame( array( $expected ), self::problems( $draft ), $case );
			self::assertSame( array( 'schema_version' => 1, 'start_button' => false ), $draft->documents[ Codes::SETTINGS ] ?? null, $case . ': the rest saved, with no guide, as the kit has (D-385)' );
		}
	}

	// #134: the wheel guide, a row of sizes a riding style, sent by style. A style left empty has the plugin's sizes and
	// is stored as no row, so a later release's change of them reaches the kit. One size alone is that size.
	public function test_the_wheel_guide_keeps_the_sizes_the_shop_types_for_each_style_and_none_for_the_rest(): void {
		$sent             = self::sent();
		$sent['settings'] = array(
			'wheel_guide' => array(
				'street'   => array( 'from' => ' 52 ', 'to' => '54,5' ),
				'park'     => array( 'from' => '', 'to' => '' ),
				'bowl'     => array( 'from' => '56 mm', 'to' => '' ),
				'cruising' => array( 'from' => '', 'to' => ' ' ),
			),
		);
		$draft            = $this->editor->draft( $sent, self::stored(), ',' );
		self::assertSame( array(), $draft->problems );
		self::assertSame(
			array(
				'rows' => array(
					array( 'style' => 'street', 'from' => '52', 'to' => '54.5' ),
					array( 'style' => 'bowl', 'from' => '56' ),
				),
			),
			$draft->documents[ Codes::SETTINGS ]['wheel_guide'] ?? null
		);

		// Nothing typed is the plugin's sizes for every style.
		$sent['settings']['wheel_guide'] = array( 'street' => array( 'from' => '', 'to' => '' ) );
		self::assertSame( array(), $this->editor->draft( $sent, self::stored() )->documents[ Codes::SETTINGS ]['wheel_guide'] ?? null );

		// A style the question does not ask is not read, and settings that send no guide store none.
		$sent['settings']['wheel_guide'] = array( 'vert' => array( 'from' => '60' ) );
		self::assertSame( array(), $this->editor->draft( $sent, self::stored() )->documents[ Codes::SETTINGS ]['wheel_guide'] ?? null );
		$sent['settings'] = array( 'start_button' => '1' );
		self::assertArrayNotHasKey( 'wheel_guide', $this->editor->draft( $sent, self::stored() )->documents[ Codes::SETTINGS ] );
	}

	// #134: what is wrong with a style's sizes is named at that style's field, whatever row it is stored in, and the
	// guide alone is refused (D-385): it keeps what the kit has, and the rest is saved.
	public function test_a_wheel_guide_size_that_is_wrong_is_named_at_its_style_and_refused_alone(): void {
		$stored                        = self::stored();
		$stored[ Codes::SETTINGS ] = array(
			'schema_version' => 1,
			'wheel_guide'    => array( 'rows' => array( array( 'style' => 'park', 'from' => '54' ) ) ),
		);
		foreach ( array(
			'a size no wheel has'          => array( array( 'from' => '52', 'to' => '95' ), 'settings ' . Codes::WHEEL_SIZE . ' wheel_guide.cruising.to' ),
			'a size under 40 mm'           => array( array( 'from' => '39' ), 'settings ' . Codes::WHEEL_SIZE . ' wheel_guide.cruising.from' ),
			'a size that is no number'     => array( array( 'from' => 'big' ), 'settings document_bad_measure wheel_guide.cruising.from' ),
			'a largest with no smallest'   => array( array( 'to' => '60' ), 'settings document_field_missing wheel_guide.cruising.from' ),
			'a largest under the smallest' => array( array( 'from' => '60', 'to' => '58' ), 'settings rules_out_of_order wheel_guide.cruising.to' ),
		) as $case => [ $sizes, $expected ] ) {
			$sent             = self::sent();
			$sent['settings'] = array(
				'start_button' => '1',
				'wheel_guide'  => array(
					'street'   => array( 'from' => '51' ),
					'cruising' => $sizes,
				),
			);
			$draft            = $this->editor->draft( $sent, $stored );
			self::assertSame( array( $expected ), self::problems( $draft ), $case );
			self::assertSame(
				array(
					'schema_version' => 1,
					'start_button'   => true,
					'wheel_guide'    => array( 'rows' => array( array( 'style' => 'park', 'from' => '54' ) ) ),
				),
				$draft->documents[ Codes::SETTINGS ] ?? null,
				$case . ': the rest saved, with the guide the kit has'
			);
			self::assertSame( 'cruising', $draft->refused[ Codes::SETTINGS ]['wheel_guide']['rows'][1]['style'] ?? null, $case . ': shown as typed' );
		}
	}

	// #142: the assembly time in business days, beside the lead time and kept in the settings (D-354). Each form an
	// owner types is kept as "2-4"; empty is none; a form that does not send it keeps the kit's.
	public function test_the_assembly_time_is_kept_as_business_days_and_one_that_is_not_is_named_at_its_field(): void {
		$sent = self::sent();
		foreach ( array(
			'2'      => '2',
			' 2-4 '  => '2-4',
			'2 - 4'  => '2-4',
			'2–4'    => '2-4',
			'0'      => '0',
			'60'     => '60',
			// Arabic-Indic and full-width digits are the days they say, not none (the audit's third pass).
			'٢-٤'    => '2-4',
			'٥'      => '5',
			'２'      => '2',
		) as $typed => $kept ) {
			$sent['settings'] = array(
				'start_button' => '1',
				'lead_days'    => (string) $typed,
			);
			$draft            = $this->editor->draft( $sent, self::stored() );
			self::assertSame( array(), $draft->problems, (string) $typed );
			self::assertSame( array( 'schema_version' => 1, 'start_button' => true, 'lead_days' => $kept ), $draft->documents[ Codes::SETTINGS ], (string) $typed );
		}

		$stored                        = self::stored();
		$stored[ Codes::SETTINGS ] = array(
			'schema_version' => 1,
			'lead_days'      => '3',
		);
		$sent['settings']              = array( 'lead_days' => ' ' );
		self::assertArrayNotHasKey( 'lead_days', $this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ], 'left empty, none' );
		$sent['settings'] = array( 'start_button' => '1' );
		self::assertSame( '3', $this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ]['lead_days'] ?? null, 'a form with no assembly time keeps the kit\'s' );

		foreach ( array(
			'61'       => Codes::LEAD_DAYS_RANGE,
			'2-90'     => Codes::LEAD_DAYS_RANGE,
			'two days' => Codes::LEAD_DAYS_FORM,
			'2.5'      => Codes::LEAD_DAYS_FORM,
			'2 to 4'   => Codes::LEAD_DAYS_FORM,
			'4-2'      => Codes::LEAD_DAYS_FORM,
		) as $typed => $code ) {
			$sent['settings'] = array( 'lead_days' => (string) $typed );
			$draft            = $this->editor->draft( $sent, $stored );
			self::assertSame( array( 'settings ' . $code . ' lead_days' ), self::problems( $draft ), (string) $typed );
			self::assertSame( array( 'schema_version' => 1, 'start_button' => false, 'lead_days' => '3' ), $draft->documents[ Codes::SETTINGS ] ?? null, (string) $typed . ': the rest saved, with the time the kit has (D-385)' );
			self::assertSame( (string) $typed, $draft->refused[ Codes::SETTINGS ]['lead_days'] ?? null, 'shown as typed' );
		}
	}

	// #381 (D-3887): the most common adult width, kept in inches as the shop types a measure, empty for the default,
	// and one out of range named at its field, the rest of the kit saved.
	public function test_the_most_common_adult_width_is_kept_in_inches_and_one_out_of_range_is_named_at_its_field(): void {
		$sent = self::sent();
		foreach ( array(
			'8.25'   => '8.25',
			' 8 '    => '8',
			'8 1/4'  => '8.25',
			'12'     => '12',
		) as $typed => $kept ) {
			$sent['settings'] = array( 'common_width' => (string) $typed );
			$draft            = $this->editor->draft( $sent, self::stored() );
			self::assertSame( array(), $draft->problems, (string) $typed );
			self::assertSame( $kept, $draft->documents[ Codes::SETTINGS ]['common_width'] ?? null, (string) $typed );
		}

		// The 1.13.0 audit's TST-12: a shop that writes decimals with a comma types the width as it types every measure.
		foreach ( array(
			'8,25'   => '8.25',
			'7,875'  => '7.875',
			'8 1/4'  => '8.25',
		) as $typed => $kept ) {
			$sent['settings'] = array( 'common_width' => (string) $typed );
			$draft            = $this->editor->draft( $sent, self::stored(), ',' );
			self::assertSame( array(), $draft->problems, 'with a comma: ' . $typed );
			self::assertSame( $kept, $draft->documents[ Codes::SETTINGS ]['common_width'] ?? null, 'with a comma: ' . $typed );
		}

		$stored                    = self::stored();
		$stored[ Codes::SETTINGS ] = array(
			'schema_version' => 1,
			'common_width'   => '8',
		);
		$sent['settings']          = array( 'common_width' => '' );
		self::assertArrayNotHasKey( 'common_width', $this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ], 'left empty, the default' );
		$sent['settings'] = array( 'start_button' => '1' );
		self::assertSame( '8', $this->editor->draft( $sent, $stored )->documents[ Codes::SETTINGS ]['common_width'] ?? null, 'a form with no width keeps the kit\'s' );

		foreach ( array(
			'4.5'  => Codes::GUIDE_WIDTH,
			'13'   => Codes::GUIDE_WIDTH,
			'wide' => DocumentError::BadMeasure->value,
		) as $typed => $code ) {
			$typed            = (string) $typed;
			$sent['settings'] = array( 'common_width' => $typed );
			$draft            = $this->editor->draft( $sent, $stored );
			self::assertSame( array( 'settings ' . $code . ' common_width' ), self::problems( $draft ), $typed );
			self::assertSame( '8', $draft->documents[ Codes::SETTINGS ]['common_width'] ?? null, $typed . ': the rest saved, with the width the kit has (D-385)' );
			self::assertSame( $typed, $draft->refused[ Codes::SETTINGS ]['common_width'] ?? null, 'shown as typed' );
		}
	}

	// D-385: a problem's path names the settings field it is in, the key before its first "." or "[", as the editor
	// refuses it and the Build tab names it.
	public function test_a_problems_path_names_the_settings_field_it_is_in(): void {
		foreach ( array(
			'lead_days'                => 'lead_days',
			'builder_page'             => 'builder_page',
			'width_guide.rows[0].from' => 'width_guide',
			'width_guide[rows]'        => 'width_guide',
			'width_guide.shown'        => 'width_guide',
			''                         => '',
		) as $path => $field ) {
			self::assertSame( $field, Codes::fieldOf( (string) $path ), (string) $path );
		}
		self::assertSame( 'width_guide', Codes::fieldOf( "width_guide.rows[0]\n.from" ), 'a line in the rest' );
	}

	// The walkthrough of M12, finding 6 (D-385): one field of the settings that is wrong is refused alone. The Builder
	// page, the start button, the width guide and the assembly time are four settings in three sections, so the
	// others are saved as sent, and the wrong one keeps what the kit has.
	public function test_a_settings_field_that_is_wrong_is_refused_alone_and_the_rest_is_saved(): void {
		$stored                        = self::stored();
		$stored[ Codes::SETTINGS ] = array(
			'schema_version' => 1,
			'start_button'   => true,
			'width_guide'    => array( 'shown' => false ),
			'builder_page'   => 43,
			'lead_days'      => '3',
		);
		$sent             = self::sent();
		$guide            = array(
			'shown' => '1',
			'rows'  => array( array( 'shoe' => 'EU 38', 'from' => '7.75', 'to' => '' ) ),
		);
		$sent['settings'] = array(
			'width_guide'  => $guide,
			'builder_page' => '42',
			'lead_days'    => '61',
		);
		$draft            = $this->editor->draft( $sent, $stored, '.', array( 42, 43 ) );
		self::assertSame( array( 'settings ' . Codes::LEAD_DAYS_RANGE . ' lead_days' ), self::problems( $draft ) );
		self::assertSame(
			array(
				'schema_version' => 1,
				'start_button'   => false,
				'width_guide'    => array(
					'shown' => true,
					'rows'  => array( array( 'shoe' => 'EU 38', 'from' => '7.75' ) ),
				),
				'builder_page'   => 42,
				'lead_days'      => '3',
			),
			$draft->documents[ Codes::SETTINGS ] ?? null,
			'the button, the guide and the page saved; the time the kit had kept'
		);
		self::assertSame( '61', $draft->refused[ Codes::SETTINGS ]['lead_days'] ?? null, 'shown as typed' );

		// Three wrong: each named, and each keeps what the kit has.
		$sent['settings']['width_guide']['rows'][0]['from'] = '21';
		$sent['settings']['builder_page']                   = '44';
		$draft = $this->editor->draft( $sent, $stored, '.', array( 42, 43 ) );
		self::assertSame(
			array(
				'settings ' . Codes::GUIDE_WIDTH . ' width_guide.rows[0].from',
				'settings ' . Codes::LEAD_DAYS_RANGE . ' lead_days',
				'settings ' . Codes::BUILDER_PAGE . ' builder_page',
			),
			self::problems( $draft )
		);
		self::assertSame(
			array(
				'schema_version' => 1,
				'start_button'   => false,
				'width_guide'    => array( 'shown' => false ),
				'builder_page'   => 43,
				'lead_days'      => '3',
			),
			$draft->documents[ Codes::SETTINGS ] ?? null
		);

		// What the kit has for the field no longer reads either: nothing of the settings is saved, and the field is named once.
		$stored[ Codes::SETTINGS ]['lead_days'] = '99';
		$sent['settings']                           = array( 'lead_days' => '61' );
		$draft                                      = $this->editor->draft( $sent, $stored, '.', array( 42, 43 ) );
		self::assertSame( array( 'settings ' . Codes::LEAD_DAYS_RANGE . ' lead_days' ), self::problems( $draft ), 'named once' );
		self::assertArrayNotHasKey( Codes::SETTINGS, $draft->documents );
	}

	public function test_assembly_takes_a_fee_as_the_shop_writes_money_and_each_thing_wrong_is_named(): void {
		$stored                             = self::stored();
		$sent                               = self::sent();
		$sent['assembly']                   = array(
			'fee'            => ' 15,5 ',
			'lead_time'      => ' Two working days. ',
			'returns_notice' => "Assembled boards\ncannot be returned.",
		);
		$draft                              = $this->editor->draft( $sent, $stored, ',' );
		self::assertSame( array(), $draft->problems );
		self::assertSame(
			array(
				'schema_version' => 1,
				'default_on'     => false,
				'fee'            => '15.5',
				'lead_time'      => 'Two working days.',
				'returns_notice' => "Assembled boards\ncannot be returned.",
			),
			$draft->documents[ self::ASSEMBLY ]
		);

		$sent['assembly']['fee'] = '';
		self::assertSame( '0', $this->editor->draft( $sent, $stored )->documents[ self::ASSEMBLY ]['fee'], 'no fee is a fee of nothing' );

		foreach ( array(
			'assembly document_bad_measure fee'            => array( 'fee' => 'free' ),
			'assembly document_bad_measure fee '           => array( 'fee' => '-1' ),
			'assembly document_bad_measure fee  '          => array( 'fee' => '1 500' ),
			'assembly document_out_of_range lead_time'     => array( 'lead_time' => str_repeat( 'd', 201 ) ),
			'assembly document_out_of_range returns_notice' => array( 'returns_notice' => str_repeat( 'r', 1001 ) ),
		) as $expected => $fields ) {
			$sent['assembly'] = $fields;
			$draft = $this->editor->draft( $sent, $stored, ',' );
			self::assertSame( array( trim( $expected ) ), self::problems( $draft ) );
			self::assertArrayNotHasKey( self::ASSEMBLY, $draft->documents );
		}
	}
}
