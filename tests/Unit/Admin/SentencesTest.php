<?php
/**
 * The sentences the admin and the command line share.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\ProblemWords;
use CreativeBranding\SkateboardBuilder\Admin\PackWords;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingSentence;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Admin\SpecProblem;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartWords;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureError;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerError;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecError;
use CreativeBranding\SkateboardBuilder\Port\UploadRefused;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\ChartNotSaved;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use CreativeBranding\SkateboardBuilder\Service\PackOnSize;
use CreativeBranding\SkateboardBuilder\Service\PackWheels;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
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

	public function test_each_reason_a_file_is_refused_has_its_sentence(): void {
		$sentences = array(
			'upload_missing'     => 'Choose a CSV file first.',
			'upload_failed'      => 'The file did not arrive whole. Choose it again.',
			'upload_not_csv'     => 'That is not a .csv file. Save the sheet as CSV and choose it again.',
			'file_too_big'       => 'The file is over 2 MB. Split it into smaller files.',
			'file_not_utf8'      => 'The file is not saved as UTF-8. Save it as CSV UTF-8 and choose it again.',
			'file_empty'         => 'The file has no rows under its headings. Add a row for each part, and choose the file again.',
			'rows_too_many'      => 'The file has more than 5,000 rows. Split it into smaller files.',
			'key_column_missing' => 'The file has no column for what parts are matched by. Add an id or a sku column, or change the choice below.',
			'column_twice'       => 'A column is in the file twice. Keep one of each.',
			'no_spec_columns'    => 'The file has no spec columns, so there is nothing to import. Add a column for each spec, and choose the file again.',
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
		self::assertSame( 'The narrowest deck, 8,6 in, is wider than the widest deck, 8,375 in. Check the two widths on this row.', Sentences::rowProblem( 'deck_range_reversed', "8.6000\t8.3750" ) );
	}

	public function test_each_problem_with_a_row_has_its_sentence_and_names_what_the_row_held(): void {
		$sentences = array(
			'key_missing'              => 'The row does not say which part it is for. Fill in its id or sku.',
			'key_twice'                => '"YEA-DK" is in the file more than once. Keep one row for it.',
			'part_missing'             => 'No product is "YEA-DK". Check the id or sku in the row.',
			'sku_mismatch'             => 'The product with this ID does not have the SKU "YEA-DK". Check the row is for this shop, or match parts by SKU.',
			'table_unknown'            => 'There is no chart named "YEA-DK". Add it under Spec tables first.',
			'table_ambiguous'          => 'More than one chart is named "YEA-DK". Rename one under Spec tables.',
			'size_missing'             => 'The chart has no size "YEA-DK". Add it under Spec tables, or use a size the chart has.',
			'size_long'                => 'The size is too long. Use 40 characters or fewer.',
			'table_missing'            => 'That chart is no longer there. Choose another.',
			'deck_range_reversed'      => 'The narrowest deck, 8.6 in, is wider than the widest deck, 8.375 in. Check the two widths on this row.',
			'measure_malformed'        => '"YEA-DK" is not a measurement. Use a number, or a fraction such as 8 1/4.',
			'measure_zero_denominator' => '"YEA-DK" has a fraction that divides by zero. Use a number, or a fraction such as 8 1/4.',
			'measure_negative'         => '"YEA-DK" is below zero. Use 0 or more.',
			'spec_not_positive'        => '"YEA-DK" must be more than 0. Use a number above 0.',
			'spec_too_many'            => '"YEA-DK" is too large a number. Use a smaller one.',
			'something_new'            => '"YEA-DK" is not a value this field takes. Use one of the choices it offers.',
			'pack_on_size'             => 'A pack is listed on its product\'s row, not on a size\'s. Put these wheels on the row of YEA-DK.',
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
		foreach ( array( 'measure_malformed', 'measure_zero_denominator', 'measure_negative', 'spec_not_positive', 'spec_too_many', 'something_new' ) as $code ) {
			$said = SpecProblem::sentence( $code, '0' );
			self::assertSame( $said, Sentences::rowProblem( $code, '0' ), 'the import and WP-CLI: ' . $code );
			self::assertSame( 'Deck width was not saved: ' . $said, ProblemWords::of( 'deck_width', $code, '0' ), 'Part specs: ' . $code );
			self::assertSame( 'Deck width: ' . $said, ChartWords::figure( 'Deck width', '0', $code ), 'Spec tables: ' . $code );
		}
		self::assertSame( '"0" must be more than 0. Use a number above 0.', Sentences::rowProblem( 'spec_not_positive', '0' ), 'a set size of 0 in a CSV' );
		// The bushings' colour, no SpecKey case, by its own name; a key this version has no name for, by the key (D-2011).
		$unknown = SpecProblem::sentence( 'spec_unknown_choice', 'teal' );
		self::assertSame( 'Bushing colour was not saved: ' . $unknown, ProblemWords::of( 'bushing_colour', 'spec_unknown_choice', 'teal' ) );
		self::assertSame( 'grip_grit was not saved: ' . $unknown, ProblemWords::of( 'grip_grit', 'spec_unknown_choice', 'teal' ) );
	}

	// D-287: the Layer image field and the import say why an image was refused in the same sentence; any other code
	// is not a layer image's.
	public function test_each_reason_a_layer_image_is_refused_has_its_sentence(): void {
		$sentences = array(
			'layer_not_image'  => array( '4o4', 'Layer image was not saved: "4o4" is not the ID of an image in the Media Library. Use the ID or the file name of an image there.' ),
			'layer_not_found'  => array( 'deck.png', 'Layer image was not saved: no image in the Media Library has the file name "deck.png". Upload the image first, or check its file name.' ),
			'layer_ambiguous'  => array( "deck.png\t11, 12, 40", 'Layer image was not saved: more than one image in the Media Library has the file name "deck.png" (IDs 11, 12 and 40). Use the ID of the one you mean.' ),
			'layer_wrong_type' => array( 'image/jpeg', 'Layer image was not saved: it is image/jpeg, and a layer must be a PNG, WebP or AVIF with a transparent background. Export the cut-out as one of those.' ),
			'layer_unreadable' => array( 'image/avif', 'Layer image was not saved: it is image/avif, and this server\'s image library cannot read that type. Upload the cut-out as a PNG or WebP, or ask your host to turn on AVIF in GD or Imagick.' ),
			'layer_opaque'     => array( 'image/png', 'Layer image was not saved: its corners are not transparent. Export the cut-out with a transparent background.' ),
			'layer_too_small'  => array( "image/png\t1200\t3400", 'Layer image was not saved: it is too small for the size the picture draws this part. It needs at least 1,200 pixels across or 3,400 along. Upload a larger cut-out.' ),
		);
		foreach ( $sentences as $code => [ $text, $sentence ] ) {
			self::assertSame( $sentence, Sentences::layer( $code, $text ), $code );
			self::assertSame( $sentence, Sentences::rowProblem( $code, $text ), 'the import says the same: ' . $code );
		}
		self::assertSame( 'Layer image was not saved: it is too small for the size the picture draws this part. It needs at least 0 pixels across or 0 along. Upload a larger cut-out.', Sentences::layer( 'layer_too_small', 'image/png' ), 'pixels not given are none' );
		self::assertSame( 'Layer image was not saved: more than one image in the Media Library has the file name "deck.png". Use the ID of the one you mean.', Sentences::layer( 'layer_ambiguous', 'deck.png' ), 'IDs not given are none' );
		self::assertNull( Sentences::layer( 'measure_negative', 'x' ) );
	}

	public function test_each_problem_with_a_kits_setting_has_its_sentence_and_names_its_field(): void {
		$field     = 'The Trucks slot, Units per build';
		$sentences = array(
			'document_field_missing'      => 'The Trucks slot, Units per build: fill this in.',
			'document_bad_measure'        => 'The Trucks slot, Units per build: type a number, such as 0.25.',
			'document_out_of_range'       => 'The Trucks slot, Units per build: the field does not take this. Shorten it, or choose one the field offers.',
			'slot_units_range'            => 'The Trucks slot, Units per build: type a whole number from 1 to 99.',
			'kit_slots_count'             => 'The Trucks slot, Units per build: a kit takes 1 to 20 slots.',
			'kit_presets_count'           => 'The Trucks slot, Units per build: a kit takes 6 presets at most. Remove one to add another.',
			'document_duplicate'          => 'The Trucks slot, Units per build: the kit already has a slot of this kind. A kit takes one of each.',
			'slots_deck_not_first'        => 'The Trucks slot, Units per build: the deck\'s slot must come first, since every other part is checked against the deck. Move it up.',
			'slots_risers_after_hardware' => 'The Trucks slot, Units per build: the risers\' slot must come before the hardware\'s, since the bolts\' length depends on the riser. Move it up.',
			'rules_out_of_order'          => 'The Trucks slot, Units per build: this must not be less than the figure before it.',
			'presets_unknown_slot'        => 'The Trucks slot, Units per build: the kit has no such slot now. Clear the part, or keep the slot.',
			'presets_slot_not_filled'     => 'The Trucks slot, Units per build: choose a part. A build must have one.',
			'slots_leave_presets'         => 'The slots were not saved. A preset the kit already has names a slot these leave out, or leaves empty one a build must now have. Put that preset right, or remove it, in the same save.',
			'presets_without_slots'       => 'Presets need the kit\'s slots. Put the slots right and save, then add the presets.',
			'picture_wheelbase_range'     => 'The Trucks slot, Units per build: type a wheelbase from 10 to 20 in, or leave it empty.',
			'layout_builder_page_not_offered' => 'The Trucks slot, Units per build: choose one of the pages listed, or the kit\'s own page. A page is listed when it is published and holds this kit\'s Skateboard builder block.',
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
		// With nothing to name, the sentence names nothing, and has no hole (the 1.11.0 release audit's ALL-K3-6).
		self::assertSame( 'Preset 1: the part chosen is not one its slot takes, or it cannot be bought now.', Sentences::kit( 'preset_part_not_in_slot', 'Preset 1' ) );
		self::assertSame( 'Preset 1: the part chosen is not one its slot takes, or it cannot be bought now.', Sentences::kit( 'preset_part_not_in_slot', 'Preset 1', array( 'part' => 'Indy 144' ) ) );
		self::assertSame( 'Preset 1: the part chosen does not fit the preset\'s other parts. One of the kit\'s rules does not let them go together.', Sentences::kit( 'preset_part_blocked', 'Preset 1' ) );
		self::assertSame( 'Preset 1: the part chosen does not fit the preset\'s other parts. One of the kit\'s rules does not let them go together.', Sentences::kit( 'preset_part_blocked', 'Preset 1', array( 'part' => 'Indy 144', 'rule' => 'r1' ) ) );
		self::assertSame( 'Preset 1: the part chosen lacks a spec that one of the kit\'s rules reads, so the builder does not offer it. Fill it in on its Part specs.', Sentences::kit( 'preset_part_blocked', 'Preset 1', array( 'message' => 'spec_missing' ) ) );
	}

	// L2-3, D-1901: a pack's refusals, said the same on the product screen and in the import's results.
	public function test_each_wheel_a_pack_cannot_list_has_its_sentence(): void {
		$sentences = array(
			'pack_not_wheel' => 'WH-A is not listed in the pack: it is not a published product that a kit\'s wheels slot takes. Choose a published wheel.',
			'pack_itself'    => 'WH-A is not listed in the pack: a pack cannot list itself. Choose the wheels it holds.',
			'pack_too_many'  => 'WH-A is not listed in the pack: a pack lists 4 wheels at most. Remove one to list another.',
		);
		foreach ( $sentences as $code => $sentence ) {
			self::assertSame( $sentence, PackWords::problem( $code, 'WH-A' ), $code );
			self::assertSame( $sentence, Sentences::rowProblem( $code, 'WH-A' ), 'the import says the same: ' . $code );
		}
		self::assertNull( PackWords::problem( 'part_missing', 'WH-A' ), 'not a pack\'s code' );
		self::assertSame( 'No product is "WH-A". Check the id or sku in the row.', Sentences::rowProblem( 'part_missing', 'WH-A' ) );
	}

	/**
	 * The 1.8.0 release audit's UX-8 (D-2024), as D-1793 holds the builder's: each refusal a maker reads on the import,
	 * Part specs or Spec tables ends with what to do, a sentence of its own that starts with the verb. Every code each
	 * reader knows, not a hand list of them (the 1.11.0 release audit's ALL-K3-5).
	 */
	public function test_each_refusal_ends_with_what_to_do(): void {
		$said  = array();
		$codes = array_merge(
			array_map( static fn( MeasureError $error ): string => $error->value, MeasureError::cases() ),
			array_map( static fn( SpecError $error ): string => $error->value, SpecError::cases() ),
			array( 'something_new' )
		);
		foreach ( $codes as $code ) {
			$said[ 'spec: ' . $code ]       = SpecProblem::sentence( $code, 'x' );
			$said[ 'part specs: ' . $code ] = ProblemWords::of( 'deck_width', $code, 'x' );
			$said[ 'chart: ' . $code ]      = ChartWords::figure( 'Width', 'x', $code );
		}
		$rows = array_merge( $codes, array_map( static fn( LayerError $error ): string => $error->value, LayerError::cases() ) );
		foreach ( array( SpecImport::class, SpecWriter::class, LayerCheck::class, PackWheels::class, PackOnSize::class ) as $class ) {
			$rows = array_merge( $rows, self::codes( $class ) );
		}
		foreach ( $rows as $code ) {
			$said[ 'row: ' . $code ] = Sentences::rowProblem( $code, "deck.png\t11, 12\t40" );
		}
		foreach ( array_merge( self::codes( UploadRefused::class ), self::codes( SpecImport::class ) ) as $code ) {
			$said[ 'file: ' . $code ] = Sentences::fileRefused( $code );
		}
		foreach ( array_merge( self::codes( SpecTableEditor::class ), array( ChartNotSaved::CODE ) ) as $code ) {
			$said[ 'chart: ' . $code ] = ChartWords::problem( $code );
		}
		$said['chart: range']                       = ChartWords::figure( 'Width', 'x', SpecTableEditor::RANGE );
		$said['part specs: range']                  = ProblemWords::of( 'deck_min', SpecWriter::RANGE, "8\t7" );
		$said['part specs: table missing']          = ProblemWords::of( SpecWriter::TABLE, SpecWriter::TABLE_MISSING, '' );
		$said['part specs: size missing']           = ProblemWords::of( SpecWriter::TABLE, SpecWriter::SIZE_MISSING, '9' );
		$said['part specs: another chart problem'] = ProblemWords::of( SpecWriter::TABLE, 'something_new', '' );
		$wrong = array();
		foreach ( $said as $code => $sentence ) {
			$code = (string) $code;
			// A code a reader has no sentence for comes back as itself, and is not one of its refusals.
			if ( str_ends_with( $code, ': ' . $sentence ) ) {
				continue;
			}
			$sentences = preg_split( '/(?<=[.?]) (?=[A-Z])/', $sentence );
			$last      = (string) end( $sentences );
			if ( 1 !== preg_match( '/\A(?:Use|Add|Fill|Choose|Remove|Keep|Check|Rename|Split|Wait|Save|Put|Upload|Export|Type|Clear|Give) [^.]+(?:\.[^ .][^.]*)*\.\z/', $last ) ) {
				$wrong[] = $code . ': ' . $sentence;
			}
		}
		self::assertGreaterThan( 50, count( $said ) );
		self::assertSame( array(), $wrong );
	}

	/**
	 * A class's string constants: the codes it may refuse with, among names that are not codes, which no reader knows.
	 *
	 * @param class-string $class The class.
	 * @return list<string>
	 */
	private static function codes( string $class ): array {
		return array_values( array_filter( ( new \ReflectionClass( $class ) )->getConstants(), 'is_string' ) );
	}

	// UX-6 (D-2024): how many wheels a pack lists is a count, so a language with other plural forms can say it.
	public function test_the_most_wheels_a_pack_lists_is_a_count(): void {
		self::assertMatchesRegularExpression( '/PackWheels::TOO_MANY => sprintf\( _n\(/', (string) file_get_contents( __DIR__ . '/../../../src/Admin/PackWords.php' ) );
	}

	/**
	 * TEST-1 (D-2140): the previous release's call for a finding says what its home says.
	 */
	public function test_a_finding_is_said_as_its_home_says_it(): void {
		$finding = new CheckFinding( CatalogueCheck::NOT_OFFERED, 5, 1, 'deck' );
		self::assertSame( FindingSentence::of( $finding, 'Deck' ), Sentences::finding( $finding, 'Deck' ) );
		self::assertSame( FindingSentence::of( $finding ), Sentences::finding( $finding ) );
	}
}
