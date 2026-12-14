<?php
/**
 * The admin kit's description of a form: its fields, its cards and the server's errors, as the script reads them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowsField;
use CreativeBranding\SkateboardBuilder\Admin\Form\FieldId;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
use CreativeBranding\SkateboardBuilder\Admin\Form\Rows;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * M15's principles 1 to 3 (docs/research/admin-ux-2026.md): one description of each field, in PHP, printed for the
 * script; the script writes each value into the field's own input name, so the same POST and the server's checks run;
 * the server's errors come back to their fields.
 */
final class FormTest extends TestCase {

	public function test_a_field_describes_itself_for_the_script_with_only_what_it_has(): void {
		$field = Field::of( 'lead_days', 'cbuild_settings[lead_days]', 'Assembly time', 'integer' )
			->help( 'Business days to assemble a board.' )
			->rules( required: true, min: 0, max: 30 )
			->suffix( 'days' )
			->value( '3' );
		self::assertSame(
			array(
				'id'          => 'lead_days',
				'name'        => 'cbuild_settings[lead_days]',
				'label'       => 'Assembly time',
				'type'        => 'integer',
				'value'       => '3',
				'description' => 'Business days to assemble a board.',
				'rules'       => array(
					'required' => true,
					'min'      => 0,
					'max'      => 30,
				),
				'suffix'      => 'days',
			),
			$field->toArray()
		);
		self::assertSame(
			array(
				'id'    => 'name',
				'name'  => 'name',
				'label' => 'Name',
				'type'  => 'text',
				'value' => '',
			),
			Field::of( 'name', 'name', 'Name', 'text' )->toArray(),
			'a bare field carries nothing it was not given'
		);
	}

	public function test_a_field_with_choices_a_control_a_read_only_source_and_a_condition(): void {
		$field = Field::of( 'unit', 'map[0][unit]', 'Unit', 'text' )
			->control( 'select' )
			->choices( array( 'mm' => 'Millimetres', 'in' => 'Inches' ) )
			->placeholder( 'From the parent' )
			->visibleWhen( 'spec', array( 'deck_width', 'wheelbase' ) );
		$array = $field->toArray();
		self::assertSame( 'select', $array['control'] ?? null );
		self::assertSame(
			array(
				array( 'value' => 'mm', 'label' => 'Millimetres' ),
				array( 'value' => 'in', 'label' => 'Inches' ),
			),
			$array['elements'] ?? null
		);
		self::assertSame( 'From the parent', $array['placeholder'] ?? null );
		self::assertSame( array( 'spec' => array( 'deck_width', 'wheelbase' ) ), $array['visibleWhen'] ?? null );

		$read = Field::of( 'width', 'specs[deck_width]', 'Width', 'text' )->readOnly( 'From the attribute Width' )->toArray();
		self::assertTrue( $read['readOnly'] ?? null );
		self::assertSame( 'From the attribute Width', $read['source'] ?? null );
	}

	public function test_a_field_is_immutable(): void {
		$bare = Field::of( 'name', 'name', 'Name', 'text' );
		$bare->help( 'Shown to shoppers.' );
		self::assertArrayNotHasKey( 'description', $bare->toArray() );
	}

	/**
	 * @return iterable<string, array{0: callable(): mixed, 1: string}>
	 */
	public static function refused(): iterable {
		yield 'an id that is no slug' => array( static fn() => Field::of( 'Lead days', 'x', 'X', 'text' ), '"Lead days" is not' );
		yield 'an id that starts as a slug and goes on as none' => array( static fn() => Field::of( 'lead-days', 'x', 'X', 'text' ), '"lead-days" is not' );
		yield 'an empty input name' => array( static fn() => Field::of( 'x', '', 'X', 'text' ), '"x" needs an input name' );
		yield 'an empty label' => array( static fn() => Field::of( 'x', 'x', ' ', 'text' ), '"x" needs a label' );
		yield 'a drawn part with an id that is no slug' => array( static fn() => Field::drawn( 'Fit', 'X', 'fit-control' ), '"Fit" is not' );
		yield 'a drawn part with no label' => array( static fn() => Field::drawn( 'fit', ' ', 'fit-control' ), '"fit" needs a label' );
		yield 'a drawn part with no control' => array( static fn() => Field::drawn( 'fit', 'Fit', '' ), '"fit" needs the id of what the server drew.' );
		yield 'words with an id that is no slug' => array( static fn() => Field::says( 'Says', 'X', 'Words.' ), '"Says" is not' );
		yield 'words with no label' => array( static fn() => Field::says( 'says', '', 'Words.' ), '"says" needs a label' );
		yield 'a list with no input name' => array( static fn() => RowsField::of( Rows::of( 'guide', array( Field::of( 'size', '[size]', 'Size', 'text' ) ), 5 ), '', 'Guide' ), '"guide" needs an input name' );
		yield 'a list with no label' => array( static fn() => RowsField::of( Rows::of( 'guide', array( Field::of( 'size', '[size]', 'Size', 'text' ) ), 5 ), 'g', '' ), '"guide" needs a label' );
		yield 'a type DataForm has not' => array( static fn() => Field::of( 'x', 'x', 'X', 'colour' ), 'the type "colour", which DataForm has not' );
		yield 'a control DataForm has not' => array( static fn() => Field::of( 'x', 'x', 'X', 'text' )->control( 'slider' ), 'the control "slider", which DataForm has not' );
		yield 'a minimum over the maximum' => array( static fn() => Field::of( 'x', 'x', 'X', 'integer' )->rules( min: 5, max: 4 ), '"x" has a min over its max' );
		yield 'a card with no fields' => array( static fn() => Card::of( 'c', 'C', array() ), 'The card "c" has no field.' );
		yield 'a card naming a field the form has not' => array(
			static fn() => Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' ) ), array( Card::of( 'c', 'C', array( 'b' ) ) ) ),
			'names "b", which the form has not',
		);
		yield 'a closed card summed up by a field the form has not' => array(
			static fn() => Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' ) ), array( Card::of( 'c', 'C', array( 'a' ) )->closed( 'z' ) ) ),
			'summed up by "z", which the form has not',
		);
		yield 'two fields with one id' => array(
			static fn() => Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' ), Field::of( 'a', 'b', 'B', 'text' ) ), array() ),
			'has two fields "a"',
		);
		yield 'a condition on a field the form has not' => array(
			static fn() => Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' )->visibleWhen( 'z', array( '1' ) ) ), array() ),
			'shown with "z", which the form has not',
		);
		yield 'a second condition on a field the form has not (D-1904)' => array(
			static fn() => Form::of( 'f', array( Field::of( 'b', 'b', 'B', 'text' ), Field::of( 'a', 'a', 'A', 'text' )->visibleWhen( 'b', array( '1' ) )->visibleWhen( 'y', array( '1' ) ) ), array() ),
			'shown with "y", which the form has not',
		);
	}

	public function test_a_field_shown_with_two_others_keeps_both_conditions_in_order(): void {
		$field = Field::of( 'trick', 'trick', 'Trick', 'boolean' )->visibleWhen( 'board_view', array( '3d', 'both' ) )->visibleWhen( 'tricks', array( 'true' ) );
		self::assertSame( array( 'board_view' => array( '3d', 'both' ), 'tricks' => array( 'true' ) ), $field->toArray()['visibleWhen'] ?? null, 'each condition kept, the first first (D-1904)' );
		self::assertSame( 'board_view', $field->condition() );
		self::assertSame( array( 'tricks' => array( 'false' ) ), Field::of( 'a', 'a', 'A', 'text' )->visibleWhen( 'tricks', array( 'true' ) )->visibleWhen( 'tricks', array( 'false' ) )->toArray()['visibleWhen'] ?? null, 'a condition on the same field again replaces it' );
		Form::of( 'f', array( Field::of( 'board_view', 'b', 'B', 'text' ), Field::of( 'tricks', 't', 'T', 'boolean' ), $field ), array() );
	}

	/**
	 * One rule says what a field's, a list's column's or a range's id may be, and the field, the table and the list each
	 * ask it, with no field made only to check an id (the cohesion review's C-60).
	 */
	public function test_one_rule_says_which_ids_a_field_a_column_or_a_range_may_take(): void {
		foreach ( array( 'a', 'lead_days', 'x2' ) as $slug ) {
			self::assertTrue( FieldId::is( $slug ), $slug );
		}
		foreach ( array( '', 'Lead', 'lead-days', '2x', '_x', 'lead days', "lead\n" ) as $other ) {
			self::assertFalse( FieldId::is( $other ), $other );
		}
		self::assertSame( 'says', Field::says( 'says', 'Says', 'Words.' )->id );
		self::assertSame( '', Field::says( 'says', 'Says', 'Words.' )->name );
	}

	/**
	 * A description that would draw a broken form is refused where it is written, not on a shop's screen.
	 *
	 * @param callable(): mixed $make     What makes it.
	 * @param string            $mentions What the refusal says, the value it names quoted (ALL-K2-3), before it is escaped.
	 */
	#[DataProvider( 'refused' )]
	public function test_a_description_that_cannot_be_drawn_is_refused( callable $make, string $mentions ): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( esc_html( $mentions ) );
		$make();
	}

	public function test_a_form_lists_its_fields_and_its_cards_for_the_script(): void {
		$form = Form::of(
			'cbuild-settings',
			array(
				Field::of( 'spec', 'spec', 'Spec', 'text' ),
				Field::of( 'proxy', 'proxy', 'Trusted header', 'text' ),
				Field::of( 'proxy_state', 'proxy_state', 'Visitor requests', 'text' )->readOnly( 'Set below' )->value( 'Off' ),
			),
			array(
				Card::of( 'specs', 'Where specs come from', array( 'spec' ) ),
				Card::of( 'advanced', 'Advanced: visitor requests', array( 'proxy' ) )->closed( 'proxy_state' ),
			)
		);
		$array = $form->toArray();
		self::assertSame( 'cbuild-settings', $array['id'] );
		self::assertSame( array( 'spec', 'proxy', 'proxy_state' ), array_column( $array['fields'], 'id' ) );
		self::assertSame(
			array(
				array(
					'id'     => 'specs',
					'label'  => 'Where specs come from',
					'fields' => array( 'spec' ),
					'open'   => true,
				),
				array(
					'id'      => 'advanced',
					'label'   => 'Advanced: visitor requests',
					'fields'  => array( 'proxy' ),
					'open'    => false,
					'summary' => 'proxy_state',
				),
			),
			$array['cards']
		);
		self::assertSame( array(), $array['errors'] );
	}

	// The admin styling research's Should 3 (M16's review, S12): a card of one or two fields stays open, with nothing to
	// collapse; a card closed after it collapses again.
	public function test_a_card_can_stay_open_with_nothing_to_collapse(): void {
		$card = Card::of( 'chart', 'Chart', array( 'maker' ) );
		self::assertSame( array( 'id' => 'chart', 'label' => 'Chart', 'fields' => array( 'maker' ), 'open' => true, 'collapsible' => false ), $card->closed( 'maker' )->alwaysOpen()->toArray() );
		self::assertArrayNotHasKey( 'collapsible', $card->toArray(), 'the card it was called on is as it was' );
		self::assertArrayNotHasKey( 'collapsible', $card->alwaysOpen()->closed( 'maker' )->toArray(), 'a card closed collapses' );
	}

	// The admin styling research's Should 6 (D-1066): short related fields of a card drawn side by side.
	public function test_a_cards_paired_fields_are_drawn_side_by_side_and_only_its_own(): void {
		$card = Card::of( 'deck', 'Deck', array( 'width', 'length', 'wheelbase', 'nose', 'tail' ) );
		$both = $card->paired( array( array( 'width', 'length' ), array( 'nose', 'tail' ) ) );
		self::assertSame( array( array( 'width', 'length' ), array( 'nose', 'tail' ) ), $both->toArray()['pairs'] );
		self::assertArrayNotHasKey( 'pairs', $card->toArray(), 'the card it was called on is as it was, and a card with none says nothing' );
		self::assertSame( $both->toArray()['pairs'], $both->closed( '' )->toArray()['pairs'], 'kept when the card is closed' );
		// A pair with a field the card does not hold is left out, so one description serves a card that shows a part of a
		// group: the variation's, or a part whose kind lacks a field.
		self::assertSame( array( array( 'width', 'length' ) ), Card::of( 'deck', 'Deck', array( 'width', 'length', 'nose' ) )->paired( array( array( 'width', 'length' ), array( 'nose', 'tail' ) ) )->toArray()['pairs'] );
		self::assertArrayNotHasKey( 'pairs', Card::of( 'deck', 'Deck', array( 'width' ) )->paired( array( array( 'width', 'length' ) ) )->toArray(), 'none left' );
		// What is left is a list, as the script reads an array, not an object keyed by where each pair stood.
		self::assertSame( array( array( 'nose', 'tail' ) ), Card::of( 'deck', 'Deck', array( 'nose', 'tail' ) )->paired( array( array( 'width', 'length' ), array( 'nose', 'tail' ) ) )->toArray()['pairs'] );
	}

	public function test_the_servers_errors_go_to_their_fields_and_a_card_with_one_opens(): void {
		$form   = Form::of(
			'f',
			array( Field::of( 'a', 'a', 'A', 'integer' ), Field::of( 'b', 'b', 'B', 'text' ) ),
			array( Card::of( 'one', 'One', array( 'a' ) ), Card::of( 'two', 'Two', array( 'b' ) )->closed( 'b' ) )
		);
		$errors = Errors::none()->with( 'b', 'Use letters only.' )->with( 'b', 'Second word.' )->with( 'gone', 'Not a field.' );
		self::assertSame( array( 'b' => 'Use letters only.' ), $errors->for( $form )->toArray(), 'the first message a field has, and only the form\'s own fields' );
		$array = $form->failed( $errors )->toArray();
		self::assertSame( array( 'b' => 'Use letters only.' ), $array['errors'] );
		self::assertTrue( $array['cards'][1]['open'], 'a closed card with an error opens' );
		self::assertSame( array(), Errors::none()->toArray() );
	}

	public function test_a_form_warns_before_the_page_is_left_unless_its_page_warns_itself(): void {
		$form = Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' ) ), array() );
		self::assertTrue( $form->toArray()['leave'], 'the kit warns' );
		$host = $form->leftToHost();
		self::assertFalse( $host->toArray()['leave'], 'WooCommerce\'s Settings warn themselves' );
		self::assertTrue( $form->toArray()['leave'], 'the form it was called on is as it was' );
		self::assertFalse( $host->failed( Errors::none()->with( 'a', 'No.' ) )->toArray()['leave'], 'kept with the refusals' );
	}

	// The walkthrough of M15, finding 7 (D-772): a form lists its own refusals unless its page's notice lists them.
	public function test_a_form_lists_its_refusals_unless_its_page_lists_them(): void {
		$form = Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' ) ), array() );
		self::assertFalse( $form->listed, 'the form lists them' );
		$host = $form->listedByHost();
		self::assertTrue( $host->listed, 'the page lists them' );
		self::assertFalse( $form->listed, 'the form it was called on is as it was' );
		self::assertTrue( $host->leftToHost()->failed( Errors::none()->with( 'a', 'No.' ) )->listed, 'kept with the refusals' );
	}

	/**
	 * The width guide's columns: a shoe size and the board widths it takes.
	 *
	 * @return list<Field>
	 */
	private static function columns(): array {
		return array(
			Field::of( 'size', '[size]', 'Shoe size', 'text' )->rules( required: true, maxLength: 8 ),
			Field::of( 'from', '[from]', 'From', 'number' )->suffix( 'in' ),
			Field::of( 'to', '[widths][to]', 'To', 'number' ),
		);
	}

	public function test_a_field_names_its_own_control_where_a_screen_keeps_the_id_it_had(): void {
		$form = Form::of(
			'cbuild-settings',
			array(
				Field::of( 'discount', 'cbuild_terms[discount]', 'Build discount', 'text' )->at( 'cbuild-terms-discount' ),
				Field::of( 'rate', 'cbuild_terms[rate]', 'Requests a minute', 'integer' ),
			),
			array()
		);
		self::assertSame( 'cbuild-terms-discount', Mount::controlId( $form, 'discount' ), "the summary's link goes to the control the screen drew (D-608)" );
		self::assertSame( 'cbuild-form-cbuild-settings-rate', Mount::controlId( $form, 'rate' ), "and to the kit's own id for one that names none" );
		self::assertArrayNotHasKey( 'at', $form->toArray()['fields'][0], 'the script finds a control by its name' );
	}

	public function test_a_part_the_server_draws_shows_in_its_card_a_summary_only_says_and_a_card_and_a_list_carry_more(): void {
		$drawn = Field::drawn( 'slots', 'Slots', 'cbuild-kit-slots' );
		self::assertSame(
			array(
				'id'      => 'slots',
				'name'    => '',
				'label'   => 'Slots',
				'type'    => 'text',
				'value'   => '',
				'control' => 'drawn',
				'drawn'   => 'cbuild-kit-slots',
			),
			$drawn->toArray(),
			"the server's own markup, moved into its card as it was drawn, and posting nothing of the kit's (D-609)"
		);
		$says = Field::says( 'rules_on', 'Rules checked', '5 of 6 checked' );
		self::assertSame(
			array(
				'id'       => 'rules_on',
				'name'     => '',
				'label'    => 'Rules checked',
				'type'     => 'text',
				'value'    => '5 of 6 checked',
				'readOnly' => true,
			),
			$says->toArray(),
			"a closed card's summary: words, read-only, with no control to write to"
		);
		$guide = RowsField::of( Rows::of( 'guide', self::columns(), 12 ), 'cbuild[guide]', 'Width guide' )->visibleWhen( 'plugins', array( 'false' ) );
		$card  = Card::of( 'rules', 'Rules', array( 'slots' ) )->help( 'Quantities are always checked.' )->closed( 'rules_on' );
		$form  = Form::of( 'f', array( $drawn, $says, Field::of( 'plugins', 'p', 'Use the rows', 'boolean' ), $guide ), array( $card ) );

		self::assertSame( 'cbuild-kit-slots', Mount::controlId( $form, 'slots' ), "the summary's link goes to the part the server drew" );
		self::assertSame( 'Quantities are always checked.', $form->toArray()['cards'][0]['description'] );
		self::assertSame( array( 'plugins' => array( 'false' ) ), $form->toArray()['fields'][3]['visibleWhen'], 'a list shown by another field' );
	}

	// A translation from elsewhere can be longer than the kit's limit: it is drawn whole, never refused on a shop's
	// screen. CI holds the plugin's own words and shipped translations to the limit (HelpLengthTest, D-740).
	public function test_a_help_over_the_limit_is_kept_whole_on_a_field_and_a_card(): void {
		$long = str_repeat( 'é', Field::HELP_LIMIT + 160 );
		self::assertSame( $long, Field::of( 'x', 'x', 'X', 'text' )->help( $long )->toArray()['description'] );
		self::assertSame( $long, Card::of( 'rules', 'Rules', array( 'slots' ) )->help( $long )->toArray()['description'] );
	}

	public function test_a_fields_value_and_its_control_are_set_on_a_copy(): void {
		$bare = Field::of( 'name', 'name', 'Name', 'text' );
		self::assertSame( 'Ada', $bare->value( 'Ada' )->toArray()['value'] );
		self::assertSame( '', $bare->toArray()['value'], 'the field it was called on keeps its value' );
		self::assertSame( 'cbuild-name', $bare->at( 'cbuild-name' )->controlId() );
		self::assertNull( $bare->controlId(), 'and names no control' );
	}

	public function test_a_fields_rules_say_only_what_they_are_given_and_refuse_only_a_least_over_the_greatest(): void {
		$field = Field::of( 'rate', 'rate', 'Rate', 'integer' );
		self::assertSame( array( 'min' => 1 ), $field->rules( min: 1 )->toArray()['rules'], 'not required unless it is asked to be' );
		self::assertSame( array( 'min' => 5 ), $field->rules( min: 5 )->toArray()['rules'], 'a least value with no greatest' );
		self::assertSame( array( 'max' => -5 ), $field->rules( max: -5 )->toArray()['rules'], 'a greatest value with no least' );
		self::assertSame(
			array(
				'min' => 3,
				'max' => 3,
			),
			$field->rules( min: 3, max: 3 )->toArray()['rules'],
			'a least value that is the greatest'
		);
	}

	public function test_a_choice_and_a_condition_named_by_digits_stay_strings_for_the_script(): void {
		$field = Field::of( 'grade', 'grade', 'Grade', 'text' )->choices( array( '1' => 'One', '2' => 'Two' ) );
		self::assertSame(
			array(
				array( 'value' => '1', 'label' => 'One' ),
				array( 'value' => '2', 'label' => 'Two' ),
			),
			$field->toArray()['elements'],
			"PHP keeps a key of digits as a number; DataForm compares a choice's value with the input's string"
		);
		self::assertSame( '7', $field->visibleWhen( '7', array( 'on' ) )->condition() );
	}

	public function test_a_choice_offered_on_a_condition_carries_it_and_one_the_field_has_not_is_refused(): void {
		$field = Field::of( 'opens', 'opens', 'Opens', 'text' )->choices(
			array(
				'build' => 'Build',
				'2'     => 'Two',
			),
			array( '2' => array( 'two_on' => array( 'true' ) ) )
		);
		self::assertSame(
			array(
				array( 'value' => 'build', 'label' => 'Build' ),
				array(
					'value' => '2',
					'label' => 'Two',
					'when'  => array( 'two_on' => array( 'true' ) ),
				),
			),
			$field->toArray()['elements'],
			'#260, D-2173'
		);
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessageMatches( '/offers (&quot;|")top(&quot;|") on a condition, and has no such choice/' );
		$field->choices( array( 'build' => 'Build' ), array( 'top' => array( 'top_on' => array( 'true' ) ) ) );
	}

	public function test_a_card_is_closed_helped_and_opened_on_a_copy(): void {
		$card   = Card::of( 'rules', 'Rules', array( 'slots' ) );
		$closed = $card->closed( 'rules_on' );
		self::assertFalse( $closed->toArray()['open'] );
		self::assertTrue( $card->toArray()['open'], 'the card it was called on stays open' );
		self::assertSame( '', $card->summary, 'and is summed up by nothing' );
		self::assertTrue( $closed->opened()->toArray()['open'] );
		self::assertFalse( $closed->toArray()['open'], 'the closed card it was opened from stays closed' );
		self::assertSame( 'Checked always.', $card->help( 'Checked always.' )->toArray()['description'] );
		self::assertArrayNotHasKey( 'description', $card->toArray(), 'and says nothing under its heading' );
	}

	public function test_only_a_closed_card_holding_a_refused_field_opens_and_each_refusal_names_its_field(): void {
		$form   = Form::of(
			'f',
			array( Field::of( 'a', 'a', 'A', 'integer' ), Field::of( 'b', 'b', 'B', 'text' ), Field::of( 'c', 'c', 'C', 'text' ) ),
			array( Card::of( 'one', 'One', array( 'a', 'b' ) )->closed( 'a' ), Card::of( 'two', 'Two', array( 'c' ) )->closed( 'c' ) )
		);
		$failed = $form->failed( Errors::none()->with( 'b', 'Use letters only.' )->with( 'a', 'A whole number.' ) );
		self::assertSame( array( true, false ), array_column( $failed->toArray()['cards'], 'open' ), 'the card with no refused field stays closed' );
		self::assertSame( array( false, false ), array_column( $form->failed( Errors::none() )->toArray()['cards'], 'open' ), 'no refusal opens none' );
		self::assertSame(
			array(
				array(
					'id'      => 'a',
					'label'   => 'A',
					'message' => 'A whole number.',
				),
				array(
					'id'      => 'b',
					'label'   => 'B',
					'message' => 'Use letters only.',
				),
			),
			$failed->refusals(),
			"each refused field, in the form's order"
		);
	}
}
