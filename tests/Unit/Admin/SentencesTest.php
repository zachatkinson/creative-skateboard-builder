<?php
/**
 * The sentences the admin and the command line share.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Admin\SpecTablesScreen;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin: the services return codes, and each code has one sentence that says what is wrong and what to do.
 * A code with no sentence is shown as it is, so nothing is ever blank.
 */
final class SentencesTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_decimal'] );
	}

	/**
	 * A finding of the Catalogue check, and its sentence.
	 *
	 * @return array<string, array{0: CheckFinding, 1: string}>
	 */
	public static function findings(): array {
		$finding = static fn( string $code, string $slot = '', string $spec = '', array $values = array() ): CheckFinding => new CheckFinding( $code, 12, 3, $slot, $spec, $values );
		return array(
			'two sources disagree'                   => array(
				$finding(
					'sources_disagree',
					'',
					'deck_width',
					array(
						'kept_from'  => 'table',
						'kept'       => '8.25',
						'other_from' => 'attribute',
						'other'      => '8.5',
					)
				),
				'Deck width: two sources disagree. The maker\'s chart says 8.25 in, which is used. A mapped attribute says 8.5 in.',
			),
			'they disagree, the sources not said'    => array(
				$finding( 'sources_disagree', '', 'deck_width', array( 'kept' => '8.25' ) ),
				'Deck width: two sources disagree. The part\'s own field says 8.25 in, which is used. The part\'s own field says .',
			),
			'they disagree over a spec not known'    => array(
				$finding(
					'sources_disagree',
					'',
					'concave',
					array(
						'kept_from'  => 'field',
						'kept'       => 'deep',
						'other_from' => 'nowhere',
						'other'      => 'mellow',
					)
				),
				'concave: two sources disagree. The part\'s own field says deep, which is used. The part\'s own field says mellow.',
			),
			'a chart that is gone'                   => array(
				$finding( 'value_unread', '', '', array( 'reason' => 'table_missing' ) ),
				'It names a maker\'s chart that is no longer there. Choose another on its Part specs.',
			),
			'a size its chart does not have'         => array(
				$finding(
					'value_unread',
					'',
					'',
					array(
						'reason' => 'size_missing',
						'text'   => '149',
					)
				),
				'It names the size "149", which its maker\'s chart does not have.',
			),
			'a size missing, the size not said'      => array(
				$finding( 'value_unread', '', '', array( 'reason' => 'size_missing' ) ),
				'It names the size "", which its maker\'s chart does not have.',
			),
			'a value that cannot be read'            => array(
				$finding(
					'value_unread',
					'',
					'wheel_diameter',
					array(
						'reason' => 'measure_malformed',
						'from'   => 'attribute',
						'text'   => 'big',
					)
				),
				'Wheel diameter: A mapped attribute holds "big", which cannot be read as a value.',
			),
			'unread, with nothing said'              => array(
				$finding( 'value_unread', '', 'wheel_diameter' ),
				'Wheel diameter: The part\'s own field holds "", which cannot be read as a value.',
			),
			'the reindex failed'                     => array(
				$finding( 'reindex_failed' ),
				'Reading every part again stopped after five failures. Start it again with "Read every part again" on this page; WooCommerce > Status > Logs has the reason.',
			),
			'the import failed'                      => array(
				$finding( 'import_failed' ),
				'The last specs import stopped before its end. Import the file again; WooCommerce > Status > Logs has the reason.',
			),
			'one job failed'                         => array(
				$finding( 'jobs_failed', '', '', array( 'count' => '1' ) ),
				'1 background job of the builder has failed.',
			),
			'many jobs failed'                       => array(
				$finding( 'jobs_failed', '', '', array( 'count' => '1200' ) ),
				'1,200 background jobs of the builder have failed.',
			),
			'jobs failed, the number not said'       => array(
				$finding( 'jobs_failed' ),
				'0 background jobs of the builder have failed.',
			),
			'a slot with no parts'                   => array( $finding( 'slot_empty', 'trucks' ), 'The slot "trucks" has no parts.' ),
			'a kit that does not read'               => array( new CheckFinding( 'kit_unread', kit: 9 ), 'The builder cannot read this kit\'s settings, so no shopper can open it. Open its Build tab, put right what it names, and save.' ),
			'a slot with nothing in stock'           => array( $finding( 'slot_out_of_stock', 'wheels' ), 'The slot "wheels" has nothing in stock.' ),
			'a spec missing'                         => array(
				$finding( 'spec_missing', 'trucks', 'axle_width' ),
				'Axle width is missing, so the part is not offered in the slot "trucks".',
			),
			'a spec assumed'                         => array(
				$finding( 'spec_assumed', 'decks', 'hole_pattern' ),
				'Deck hole pattern is not filled in, so the builder assumes the usual one.',
			),
			'a size the 3D view assumed'             => array(
				$finding( 'spec_assumed', 'deck', 'nose_length', array( 'note' => 'scene_assumed' ) ),
				'Nose length is not filled in, so the 3D view draws the usual one. The part is still offered.',
			),
			'a part\'s sizes the 3D view assumed, in one row' => array(
				$finding(
					'spec_assumed',
					'deck',
					'nose_length',
					array(
						'note'  => 'scene_assumed',
						'specs' => ',nose_length,,tail_length,a_new_size',
					)
				),
				'Nose length, Tail length and a_new_size are not filled in, so the 3D view draws the usual ones. The part is still offered.',
			),
			'one size the 3D view assumed, in one row' => array(
				$finding(
					'spec_assumed',
					'deck',
					'nose_length',
					array(
						'note'  => 'scene_assumed',
						'specs' => 'tail_length',
					)
				),
				'Nose length is not filled in, so the 3D view draws the usual one. The part is still offered.',
			),
			'a preset names a part not in the slot'  => array(
				$finding(
					'preset_broken',
					'decks',
					'',
					array(
						'preset'  => 'Street',
						'problem' => 'part_not_in_slot',
					)
				),
				'The preset "Street" names it for the slot "decks", and it is not one of that slot\'s parts now.',
			),
			'a preset names a part that is sold out' => array(
				$finding(
					'preset_broken',
					'decks',
					'',
					array(
						'preset'  => 'Street',
						'problem' => 'part_sold_out',
					)
				),
				'The preset "Street" names it for the slot "decks", and it is sold out.',
			),
			'a preset whose parts no longer fit'     => array(
				$finding(
					'preset_broken',
					'decks',
					'',
					array(
						'preset'  => 'Street',
						'problem' => 'fit',
					)
				),
				'The preset "Street" names it for the slot "decks", and it no longer fits the preset\'s other parts.',
			),
			'a preset, with nothing said'            => array(
				$finding( 'preset_broken', 'decks' ),
				'The preset "" names it for the slot "decks", and it no longer fits the preset\'s other parts.',
			),
			'a part the shop keeps out'              => array(
				new CheckFinding( 'part_not_offered', 10, values: array( 'from' => 'part' ) ),
				'Not offered in the builder is ticked on its Part specs, so no kit offers it.',
			),
			'a variation its product keeps out'      => array(
				new CheckFinding( 'part_not_offered', 11, values: array( 'from' => 'product' ) ),
				'Not offered in the builder is ticked on its product\'s Part specs, so no kit offers it or the product\'s other variations.',
			),
			'a code with no sentence'                => array( $finding( 'something_new', 'decks', 'deck_width' ), 'something_new' ),
		);
	}

	#[DataProvider( 'findings' )]
	public function test_each_finding_of_the_check_has_its_sentence( CheckFinding $finding, string $sentence ): void {
		self::assertSame( $sentence, Sentences::finding( $finding ) );
	}

	public function test_a_findings_values_are_written_as_the_shops_locale_writes_numbers(): void {
		$GLOBALS['cbuild_test_decimal'] = ',';
		self::assertSame(
			'Deck width: two sources disagree. The maker\'s chart says 8,25 in, which is used. The part\'s own field says 8,5 in.',
			Sentences::finding(
				new CheckFinding(
					'sources_disagree',
					12,
					0,
					'',
					'deck_width',
					array(
						'kept_from'  => 'table',
						'kept'       => '8.25',
						'other_from' => 'field',
						'other'      => '8.5',
					)
				)
			)
		);
	}

	public function test_each_reason_a_file_is_refused_has_its_sentence(): void {
		$sentences = array(
			'upload_missing'     => 'Choose a CSV file first.',
			'upload_failed'      => 'The file did not arrive whole. Choose it again.',
			'upload_not_csv'     => 'That is not a .csv file. Save the sheet as CSV and choose it again.',
			'file_too_big'       => 'The file is over 2 MB. Split it into smaller files.',
			'file_not_utf8'      => 'The file is not saved as UTF-8. Save it as CSV UTF-8 and choose it again.',
			'file_empty'         => 'The file has no rows under its headings.',
			'rows_too_many'      => 'The file has more than 5,000 rows. Split it into smaller files.',
			'key_column_missing' => 'The file has no column for what parts are matched by. Add an id or a sku column, or change the choice below.',
			'column_twice'       => 'A column is in the file twice. Keep one of each.',
			'no_spec_columns'    => 'The file has no spec columns, so there is nothing to import.',
			'import_running'     => 'An import is running. Wait for it to finish.',
			'something_new'      => 'something_new',
			''                   => '',
		);
		foreach ( $sentences as $code => $sentence ) {
			self::assertSame( $sentence, Sentences::fileRefused( (string) $code ), (string) $code );
		}
	}

	public function test_a_refused_deck_range_names_both_ends_as_the_locale_writes_them(): void {
		self::assertSame( array( '8.6 in', '8.375 in' ), Sentences::ends( "8.6000\t8.3750" ) );
		self::assertSame( array( '9 in', '0 in' ), Sentences::ends( '9.0000' ), 'a text with one end is not an error' );
		$GLOBALS['cbuild_test_decimal'] = ',';
		self::assertSame( 'The narrowest deck, 8,6 in, is wider than the widest deck, 8,375 in.', Sentences::rowProblem( 'deck_range_reversed', "8.6000\t8.3750" ) );
	}

	public function test_each_problem_with_a_row_has_its_sentence_and_names_what_the_row_held(): void {
		$sentences = array(
			'key_missing'              => 'The row does not say which part it is for.',
			'key_twice'                => '"YEA-DK" is in the file more than once. Keep one row for it.',
			'part_missing'             => 'No product is "YEA-DK".',
			'sku_mismatch'             => 'The product with this ID does not have the SKU "YEA-DK". Check the row is for this shop, or match parts by SKU.',
			'table_unknown'            => 'There is no chart named "YEA-DK". Add it under Spec tables first.',
			'table_ambiguous'          => 'More than one chart is named "YEA-DK". Rename one under Spec tables.',
			'size_missing'             => 'The chart has no size "YEA-DK".',
			'size_long'                => 'The size is too long. Use 40 characters or fewer.',
			'table_missing'            => 'That chart is no longer there.',
			'deck_range_reversed'      => 'The narrowest deck, 8.6 in, is wider than the widest deck, 8.375 in.',
			'measure_malformed'        => '"YEA-DK" is not a measurement. Use a number, or a fraction such as 8 1/4.',
			'measure_zero_denominator' => '"YEA-DK" has a fraction that divides by zero.',
			'measure_negative'         => '"YEA-DK" is below zero.',
			'spec_not_positive'        => '"YEA-DK" must be more than 0.',
			'spec_too_many'            => '"YEA-DK" is too large a number.',
			'something_new'            => '"YEA-DK" is not a value this field takes.',
		);
		foreach ( $sentences as $code => $sentence ) {
			self::assertSame( $sentence, Sentences::rowProblem( $code, 'deck_range_reversed' === $code ? "8.6000\t8.3750" : 'YEA-DK' ), $code );
		}
	}

	/**
	 * The 1.6.0 audit's S3-6: a spec's value refused was worded three times, by the import, Part specs and Spec tables,
	 * and only Part specs knew a value that must be more than 0 or is too large; a CSV set size of 0 was "not a value
	 * this column takes". Each surface now says the one sentence, with its own field's name where it has one.
	 */
	public function test_a_specs_refused_value_is_said_the_same_on_every_surface(): void {
		$panel  = new \ReflectionMethod( PartSpecsPanel::class, 'problem' );
		$tables = new \ReflectionMethod( SpecTablesScreen::class, 'figure' );
		foreach ( array( 'measure_malformed', 'measure_zero_denominator', 'measure_negative', 'spec_not_positive', 'spec_too_many', 'something_new' ) as $code ) {
			$said = Sentences::specProblem( $code, '0' );
			self::assertSame( $said, Sentences::rowProblem( $code, '0' ), 'the import and WP-CLI: ' . $code );
			self::assertSame( 'Deck width was not saved: ' . $said, $panel->invoke( null, 'deck_width', $code, '0' ), 'Part specs: ' . $code );
			self::assertSame( 'Deck width: ' . $said, $tables->invoke( null, 'Deck width', '0', $code ), 'Spec tables: ' . $code );
		}
		self::assertSame( '"0" must be more than 0.', Sentences::rowProblem( 'spec_not_positive', '0' ), 'a set size of 0 in a CSV' );
	}

	// D-287: the Layer image field and the import say why an image was refused in the same sentence; any other code
	// is not a layer image's.
	public function test_each_reason_a_layer_image_is_refused_has_its_sentence(): void {
		$sentences = array(
			'layer_not_image'  => array( '4o4', 'Layer image was not saved: "4o4" is not the ID of an image in the Media Library.' ),
			'layer_not_found'  => array( 'deck.png', 'Layer image was not saved: no image in the Media Library has the file name "deck.png".' ),
			'layer_ambiguous'  => array( "deck.png\t11, 12, 40", 'Layer image was not saved: more than one image in the Media Library has the file name "deck.png" (IDs 11, 12 and 40). Use the ID of the one you mean.' ),
			'layer_wrong_type' => array( 'image/jpeg', 'Layer image was not saved: it is image/jpeg, and a layer must be a PNG, WebP or AVIF with a transparent background.' ),
			'layer_unreadable' => array( 'image/avif', 'Layer image was not saved: it is image/avif, and this server\'s image library cannot read that type. Upload the cut-out as a PNG or WebP, or ask your host to turn on AVIF in GD or Imagick.' ),
			'layer_opaque'     => array( 'image/png', 'Layer image was not saved: its corners are not transparent. Export the cut-out with a transparent background.' ),
			'layer_too_small'  => array( "image/png\t1200\t3400", 'Layer image was not saved: it is too small for the size the picture draws this part. It needs at least 1,200 pixels across or 3,400 along.' ),
		);
		foreach ( $sentences as $code => [ $text, $sentence ] ) {
			self::assertSame( $sentence, Sentences::layer( $code, $text ), $code );
			self::assertSame( $sentence, Sentences::rowProblem( $code, $text ), 'the import says the same: ' . $code );
		}
		self::assertSame( 'Layer image was not saved: it is too small for the size the picture draws this part. It needs at least 0 pixels across or 0 along.', Sentences::layer( 'layer_too_small', 'image/png' ), 'pixels not given are none' );
		self::assertSame( 'Layer image was not saved: more than one image in the Media Library has the file name "deck.png" (IDs ). Use the ID of the one you mean.', Sentences::layer( 'layer_ambiguous', 'deck.png' ), 'IDs not given are none' );
		self::assertNull( Sentences::layer( 'measure_negative', 'x' ) );
	}

	public function test_each_problem_with_a_kits_setting_has_its_sentence_and_names_its_field(): void {
		$field     = 'The Trucks slot, Units per build';
		$sentences = array(
			'document_field_missing'      => 'The Trucks slot, Units per build: fill this in.',
			'document_bad_measure'        => 'The Trucks slot, Units per build: type a number, such as 0.25.',
			'document_out_of_range'       => 'The Trucks slot, Units per build: this is more than the kit takes, or less. A slot takes 1 to 99 units, a kit 20 slots and 6 presets, and text no more than its field allows.',
			'document_duplicate'          => 'The Trucks slot, Units per build: the kit already has a slot of this kind. A kit takes one of each.',
			'slots_deck_not_first'        => 'The Trucks slot, Units per build: the deck\'s slot must come first, since every other part is checked against the deck. Move it up.',
			'slots_risers_after_hardware' => 'The Trucks slot, Units per build: the risers\' slot must come before the hardware\'s, since the bolts\' length depends on the riser. Move it up.',
			'rules_out_of_order'          => 'The Trucks slot, Units per build: this must not be less than the figure before it.',
			'presets_unknown_slot'        => 'The Trucks slot, Units per build: the kit has no such slot now. Clear the part, or keep the slot.',
			'presets_slot_not_filled'     => 'The Trucks slot, Units per build: choose a part. A build must have one.',
			'slots_leave_presets'         => 'The slots were not saved. A preset the kit already has names a slot these leave out, or leaves empty one a build must now have. Put that preset right, or remove it, in the same save.',
			'presets_without_slots'       => 'Presets need the kit\'s slots. Put the slots right and save, then add the presets.',
			'picture_wheelbase_range'     => 'The Trucks slot, Units per build: type a wheelbase from 10 to 20 in, or leave it empty.',
			'layout_builder_page_not_offered' => 'The Trucks slot, Units per build: choose one of the pages listed, or the kit\'s own page. A page is listed when it is published and holds this kit\'s Builder block.',
			'width_guide_width_range'     => 'The Trucks slot, Units per build: type a width from 5 to 12 in.',
			'width_guide_shoe_twice'      => 'The Trucks slot, Units per build: the guide already has a row for this shoe size. Give each row its own.',
			'wheel_guide_size_range'      => 'The Trucks slot, Units per build: type a size from 40 to 90 mm.',
			'settings_lead_days_form'     => 'The Trucks slot, Units per build: type a number of business days, such as 2, or a range with the fewer first, such as 2-4.',
			'settings_lead_days_range'    => 'The Trucks slot, Units per build: type business days from 0 to 60, such as 2 or 2-4.',
			'preset_part_not_in_slot'     => 'The Trucks slot, Units per build: Indy 144 is not a part the Trucks slot takes, or it cannot be bought now.',
			'preset_part_blocked'         => 'The Trucks slot, Units per build: Indy 144 does not fit the other parts of "Street". The rule "Truck fits the deck\'s width" does not let them go together.',
			'document_wrong_type'         => 'The Trucks slot, Units per build: this is not a value the field takes.',
			'document_schema'             => 'The Trucks slot, Units per build: what was sent could not be read. Load the page again and try once more.',
			'document_bad_key'            => 'The Trucks slot, Units per build: what was sent could not be read. Load the page again and try once more.',
			'document_not_an_object'      => 'The Trucks slot, Units per build: what was sent could not be read. Load the page again and try once more.',
			'document_unknown_version'    => 'The Trucks slot, Units per build: what was sent could not be read. Load the page again and try once more.',
		);
		$values    = array(
			'preset'  => 'Street',
			'slot'    => 'Trucks',
			'part'    => 'Indy 144',
			'rule'    => 'r1',
			'message' => 'deck_below_range',
		);
		foreach ( $sentences as $code => $sentence ) {
			self::assertSame( $sentence, Sentences::kit( $code, $field, $values ), $code );
			// The 1.6.0 audit's S11-3: a rule is named as the Rules card names it, never by its number.
			self::assertDoesNotMatchRegularExpression( '/\bR[1-6]\b/', Sentences::kit( $code, $field, $values ), $code );
		}
		self::assertSame(
			'Preset 1, Deck: Plain deck lacks a spec that the rule "Grip tape covers the deck" reads, so the builder does not offer it. Fill it in on its Part specs.',
			Sentences::kit(
				'preset_part_blocked',
				'Preset 1, Deck',
				array(
					'part'    => 'Plain deck',
					'rule'    => 'r6',
					'message' => 'spec_missing',
				)
			)
		);
		// With nothing to name, the words still stand.
		self::assertSame( 'Preset 1:  is not a part the  slot takes, or it cannot be bought now.', Sentences::kit( 'preset_part_not_in_slot', 'Preset 1' ) );
		self::assertSame( 'Preset 1:  does not fit the other parts of "". The rule "" does not let them go together.', Sentences::kit( 'preset_part_blocked', 'Preset 1' ) );
		self::assertSame( 'Preset 1:  lacks a spec that the rule "" reads, so the builder does not offer it. Fill it in on its Part specs.', Sentences::kit( 'preset_part_blocked', 'Preset 1', array( 'message' => 'spec_missing' ) ) );
	}
}
