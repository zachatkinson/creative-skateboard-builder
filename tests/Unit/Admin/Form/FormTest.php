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
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\Mount;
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
		yield 'an id that is no slug' => array( static fn() => Field::of( 'Lead days', 'x', 'X', 'text' ), 'id' );
		yield 'an id that starts as a slug and goes on as none' => array( static fn() => Field::of( 'lead-days', 'x', 'X', 'text' ), 'lead-days' );
		yield 'an empty input name' => array( static fn() => Field::of( 'x', '', 'X', 'text' ), 'name' );
		yield 'an empty label' => array( static fn() => Field::of( 'x', 'x', ' ', 'text' ), 'label' );
		yield 'a type DataForm has not' => array( static fn() => Field::of( 'x', 'x', 'X', 'colour' ), 'type' );
		yield 'a control DataForm has not' => array( static fn() => Field::of( 'x', 'x', 'X', 'text' )->control( 'slider' ), 'control' );
		yield 'a minimum over the maximum' => array( static fn() => Field::of( 'x', 'x', 'X', 'integer' )->rules( min: 5, max: 4 ), 'min' );
		yield 'a card with no fields' => array( static fn() => Card::of( 'c', 'C', array() ), 'field' );
		yield 'a card naming a field the form has not' => array(
			static fn() => Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' ) ), array( Card::of( 'c', 'C', array( 'b' ) ) ) ),
			'b',
		);
		yield 'a closed card summed up by a field the form has not' => array(
			static fn() => Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' ) ), array( Card::of( 'c', 'C', array( 'a' ) )->closed( 'z' ) ) ),
			'z',
		);
		yield 'two fields with one id' => array(
			static fn() => Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' ), Field::of( 'a', 'b', 'B', 'text' ) ), array() ),
			'a',
		);
		yield 'a condition on a field the form has not' => array(
			static fn() => Form::of( 'f', array( Field::of( 'a', 'a', 'A', 'text' )->visibleWhen( 'z', array( '1' ) ) ), array() ),
			'z',
		);
	}

	/**
	 * A description that would draw a broken form is refused where it is written, not on a shop's screen.
	 *
	 * @param callable(): mixed $make     What makes it.
	 * @param string            $mentions What the refusal names.
	 */
	#[DataProvider( 'refused' )]
	public function test_a_description_that_cannot_be_drawn_is_refused( callable $make, string $mentions ): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessageMatches( '/' . preg_quote( $mentions, '/' ) . '/' );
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
		self::assertTrue( Errors::none()->isEmpty() );
		self::assertFalse( $errors->isEmpty() );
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

	public function test_a_list_of_rows_describes_its_columns_rows_limit_and_words(): void {
		$rows = Field::rows( 'guide', 'cbuild[guide]', 'Width guide', self::columns(), 12 )
			->help( 'Which board widths suit each shoe size.' )
			->words( 'Add a row', 'Edit the row', 'No rows yet. Add the first shoe size.', 'The guide holds 12 rows at most.' )
			->listed(
				array(
					array( 'size' => '8', 'from' => '8', 'to' => '8.25' ),
					array( 'size' => '10', 'from' => '8.25' ),
				)
			);
		$array = $rows->toArray();
		self::assertSame( 'rows', $array['type'] );
		self::assertSame( 'cbuild[guide]', $array['name'] );
		self::assertSame( 'Which board widths suit each shoe size.', $array['description'] );
		self::assertSame( array_map( static fn( Field $column ): array => $column->toArray(), self::columns() ), $array['columns'] );
		self::assertSame(
			array(
				array( 'size' => '8', 'from' => '8', 'to' => '8.25' ),
				array( 'size' => '10', 'from' => '8.25', 'to' => '' ),
			),
			$array['rows'],
			'every column in every row, in the columns\' order, a missing one empty'
		);
		self::assertSame( 12, $array['max'] );
		self::assertFalse( $array['ordered'] );
		self::assertSame(
			array(
				'add'   => 'Add a row',
				'edit'  => 'Edit the row',
				'empty' => 'No rows yet. Add the first shoe size.',
				'full'  => 'The guide holds 12 rows at most.',
			),
			$array['words']
		);
		self::assertTrue( $rows->ordered( '%1$s is now row %2$d of %3$d.' )->toArray()['ordered'], 'Move up and Move down, where order matters' );
		self::assertSame( '%1$s is now row %2$d of %3$d.', $rows->ordered( '%1$s is now row %2$d of %3$d.' )->toArray()['moved'] ?? null, 'and where a moved row now is, in the server\'s words (#203)' );
		self::assertArrayNotHasKey( 'moved', $rows->toArray(), 'a list in no order moves nothing, and says nothing' );
		self::assertFalse( $rows->toArray()['ordered'], 'the list it was called on is as it was' );
		self::assertSame( array(), Field::rows( 'g', 'g', 'G', self::columns(), 1 )->toArray()['rows'], 'none to start' );
	}

	/**
	 * Lists that can't be drawn.
	 *
	 * @return iterable<string, array{\Closure(): Field, string}>
	 */
	public static function broken_lists(): iterable {
		yield 'no columns' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', array(), 3 ), 'needs a column' );
		yield 'a limit under one' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 0 ), 'at least one row' );
		yield 'a limit over a hundred' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 101 ), 'at most 100 rows' );
		yield 'a column named twice' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', array( Field::of( 'a', '[a]', 'A', 'text' ), Field::of( 'a', '[b]', 'B', 'text' ) ), 3 ),
			'the column &quot;a&quot; twice',
		);
		yield 'a column posted outside its row' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', array( Field::of( 'a', 'a', 'A', 'text' ) ), 3 ),
			'posted inside its row',
		);
		yield 'a list in a list' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', array( Field::rows( 'h', '[h]', 'H', self::columns(), 2 ) ), 3 ),
			'a list inside a list',
		);
		yield 'a column shown by no other column' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', array( Field::of( 'a', '[a]', 'A', 'text' )->visibleWhen( 'b', array( 'x' ) ) ), 3 ),
			'shown by &quot;b&quot;, which is no other column',
		);
		yield 'a column shown by itself' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', array( Field::of( 'a', '[a]', 'A', 'text' )->visibleWhen( 'a', array( 'x' ) ) ), 3 ),
			'shown by &quot;a&quot;, which is no other column',
		);
		yield 'rows kept apart by a column the list has not' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->distinct( array( 'size', 'colour' ), 'Twice.' ),
			'no column &quot;colour&quot;',
		);
		yield 'rows kept apart by no column' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->distinct( array(), 'Twice.' ),
			'by one column at least',
		);
		yield 'rows kept apart on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->distinct( array( 'a' ), 'Twice.' ), 'not a list' );
		yield 'a fixed set on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->fixed( 'Moved.' ), 'not a list, so it takes no a fixed set' );
		yield 'a row with a column the list has not' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->listed( array( array( 'size' => '8', 'colour' => 'red' ) ) ),
			'no column &quot;colour&quot;',
		);
		yield 'rows on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->listed( array() ), 'not a list' );
		yield 'words on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->words( 'a', 'b', 'c', 'd' ), 'not a list' );
		yield 'order on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->ordered( 'Moved.' ), 'not a list' );
		yield 'columns carried on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->carries( array( 'a' ) ), 'not a list' );
		yield 'a column carried that the list has not' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->carries( array( 'colour' ) ),
			'no column &quot;colour&quot;',
		);
		yield 'a range on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->range( 'r', 'R', 'a', 'b', 'Reversed.', self::spans() ), 'not a list' );
		yield 'a range from a column the list has not' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'widths', 'Widths', 'colour', 'to', 'Reversed.', self::spans() ),
			'no column &quot;colour&quot;',
		);
		yield 'a range to a column the list has not' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'widths', 'Widths', 'from', 'colour', 'Reversed.', self::spans() ),
			'no column &quot;colour&quot;',
		);
		yield 'a range from a column to itself' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'widths', 'Widths', 'to', 'to', 'Reversed.', self::spans() ),
			'from one column to another',
		);
		yield 'a range named as a column' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'size', 'Widths', 'from', 'to', 'Reversed.', self::spans() ),
			'the id of a column',
		);
		yield 'a range with an id that is no slug' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'Deck range', 'Widths', 'from', 'to', 'Reversed.', self::spans() ),
			'is not',
		);
		yield 'a range of a column carried' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->carries( array( 'to' ) )->range( 'widths', 'Widths', 'from', 'to', 'Reversed.', self::spans() ),
			'carried',
		);
		yield 'a column carried that a range shows' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'widths', 'Widths', 'from', 'to', 'Reversed.', self::spans() )->carries( array( 'from' ) ),
			'carried',
		);
		yield 'a column carried that a range ends on' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'widths', 'Widths', 'from', 'to', 'Reversed.', self::spans() )->carries( array( 'to' ) ),
			'carried',
		);
		yield 'a range with words missing' => array(
			static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'widths', 'Widths', 'from', 'to', 'Reversed.', array( 'both' => '%1$s to %2$s' ) ),
			'both, from and to',
		);
		yield 'phone columns on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->narrow( 'a' ), 'not a list' );
		yield 'a phone column the list has not' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->narrow( 'colour' ), 'no column &quot;colour&quot;' );
		yield 'a phone column it carries' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->carries( array( 'to' ) )->narrow( 'size', array( 'to' ) ), 'no column &quot;to&quot;' );
		yield 'a phone column shown in a range' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() )->narrow( 'from' ), 'no column &quot;from&quot;' );
		yield 'a phone column at a range\'s other end' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() )->narrow( 'size', array( 'to' ) ), 'no column &quot;to&quot;' );
		yield 'a title on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->titled( 'a' ), 'not a list' );
		yield 'a title the list does not show' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->carries( array( 'to' ) )->titled( 'to' ), 'no column &quot;to&quot;' );
		yield 'headings on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->headed( array( 'a' => 'A' ) ), 'not a list' );
		yield 'a heading of a column the list has not' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->headed( array( 'colour' => 'C' ) ), 'no column &quot;colour&quot;' );
		yield 'a heading of no words' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->headed( array( 'size' => ' ' ) ), 'no words' );
		yield 'figures on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->figures( array( 'a' ) ), 'not a list' );
		yield 'figures in a column the list has not' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->figures( array( 'colour' ) ), 'no column &quot;colour&quot;' );
		yield 'links on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->linking( array( 'a' ) ), 'not a list' );
		yield 'links in a column the list has not' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->linking( array( 'colour' ) ), 'no column &quot;colour&quot;' );
		yield 'a density on a field that is no list' => array( static fn(): Field => Field::of( 'a', 'a', 'A', 'text' )->compact(), 'not a list' );
		yield 'a phone column named twice' => array( static fn(): Field => Field::rows( 'g', 'g', 'G', self::columns(), 3 )->narrow( 'size', array( 'size' ) ), 'twice' );
	}

	/**
	 * @param \Closure(): Field $make What makes it.
	 * @param string            $says What the refusal says.
	 */
	#[DataProvider( 'broken_lists' )]
	public function test_a_list_that_cannot_be_drawn_is_refused_where_it_is_written( \Closure $make, string $says ): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( $says );
		$make();
	}

	public function test_a_list_shows_a_column_by_another_keeps_its_rows_apart_and_can_be_a_fixed_set(): void {
		$unit = Field::of( 'unit', '[unit]', 'Unit', 'text' )->visibleWhen( 'spec', array( 'width', 'length' ) );
		$list = Field::rows( 'mapping', 'm', 'Mapping', array( Field::of( 'attribute', '[attribute]', 'Attribute', 'text' ), Field::of( 'spec', '[spec]', 'Spec', 'text' ), $unit ), 50 );
		self::assertSame( array( 'spec' => array( 'width', 'length' ) ), $list->toArray()['columns'][2]['visibleWhen'], 'Unit in the modal only for a length (#156)' );
		self::assertArrayNotHasKey( 'fixed', $list->toArray() );
		self::assertArrayNotHasKey( 'distinct', $list->toArray() );

		$apart = $list->distinct( array( 'attribute', 'spec' ), 'This attribute already feeds this spec.' );
		self::assertSame(
			array(
				'columns' => array( 'attribute', 'spec' ),
				'message' => 'This attribute already feeds this spec.',
			),
			$apart->toArray()['distinct'],
			'the modal refuses a row with the same values in these columns as another'
		);

		$set = Field::rows( 'order', 'o', 'Which source wins', array( Field::of( 'source', '[source]', 'Source', 'text' ) ), 3 )->fixed( '%1$s is now source %2$d of %3$d.' );
		self::assertTrue( $set->toArray()['fixed'], 'no Add, Edit or Remove: its rows are only moved' );
		self::assertSame( '%1$s is now source %2$d of %3$d.', $set->toArray()['moved'] ?? null, 'and each move is said (#203)' );
		self::assertTrue( $set->toArray()['ordered'], 'and so it is ordered' );
		self::assertArrayNotHasKey( 'fixed', $list->toArray(), 'the list it was called on is as it was' );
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
		$guide = Field::rows( 'guide', 'cbuild[guide]', 'Width guide', self::columns(), 12 )->visibleWhen( 'plugins', array( 'false' ) );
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

	public function test_a_lists_rows_are_kept_apart_by_a_list_of_columns_whatever_keys_it_was_given(): void {
		$list = Field::rows( 'guide', 'cbuild[guide]', 'Width guide', self::columns(), 12 );
		self::assertSame( array( 'size', 'to' ), $list->distinct( array( 1 => 'size', 4 => 'to' ), 'Twice.' )->toArray()['distinct']['columns'] );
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

	/**
	 * A range's words: both ends, the first alone, the second alone.
	 *
	 * @return array{both: string, from: string, to: string}
	 */
	private static function spans(): array {
		return array(
			'both' => '%1$s to %2$s',
			'from' => 'From %s',
			'to'   => 'Up to %s',
		);
	}

	public function test_a_list_holds_a_hundred_rows_carries_columns_it_does_not_show_and_shows_two_as_a_range(): void {
		self::assertSame( 100, Field::rows( 'sizes', 's', 'Sizes', self::columns(), 100 )->toArray()['max'], "a maker's chart holds 100 sizes (D-640)" );

		$list = Field::rows( 'guide', 'cbuild[guide]', 'Width guide', self::columns(), 12 );
		self::assertArrayNotHasKey( 'carried', $list->toArray() );
		self::assertArrayNotHasKey( 'range', $list->toArray() );

		$carried = $list->carries( array( 'size' ) );
		self::assertSame( array( 'size' ), $carried->toArray()['carried'], 'posted with its row, shown neither in the table nor the modal' );
		self::assertSame( array(), $list->carries( array() )->toArray()['carried'], 'none carried is none' );
		self::assertSame( array( 'size' ), $list->carries( array( 3 => 'size' ) )->toArray()['carried'], 'a list, whatever keys it was given, as the script reads it' );

		$range = $list->range( 'widths', 'Widths', 'from', 'to', 'The narrowest is over the widest.', self::spans(), ',' );
		self::assertSame(
			array(
				'id'        => 'widths',
				'label'     => 'Widths',
				'from'      => 'from',
				'to'        => 'to',
				'message'   => 'The narrowest is over the widest.',
				'words'     => self::spans(),
				'separator' => ',',
			),
			$range->toArray()['range'],
			'one column in the table, one field in the modal, refused there when the first is over the second'
		);
		self::assertSame( '.', $list->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() )->toArray()['range']['separator'], 'a point unless the shop says otherwise' );
		self::assertArrayNotHasKey( 'range', $list->toArray(), 'the list it was called on is as it was' );
		self::assertSame( array( 'size' ), $carried->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() )->toArray()['carried'], 'a range of columns not carried' );
	}

	// The M15 walkthrough's #3 (D-792): a chart's nine columns at 390 pixels.
	public function test_a_list_names_what_its_table_shows_at_a_phones_width(): void {
		$list = Field::rows( 'guide', 'cbuild[guide]', 'Width guide', self::columns(), 12 );
		self::assertArrayNotHasKey( 'narrow', $list->toArray(), 'every column, unless the screen says' );
		self::assertSame(
			array(
				'title'   => 'size',
				'columns' => array( 'widths' ),
			),
			$list->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() )->narrow( 'size', array( 3 => 'widths' ) )->toArray()['narrow'],
			'a range shown by its id, the columns as a list'
		);
		self::assertSame( array( 'title' => 'from', 'columns' => array() ), $list->carries( array( 'to' ) )->narrow( 'from' )->toArray()['narrow'] );
		self::assertArrayNotHasKey( 'narrow', $list->toArray(), 'the list it was called on is as it was' );
	}

	// Must 4 of docs/research/admin-styling-2026.md (D-1000): a chart's sizes as core's tables are.
	public function test_a_list_names_its_title_short_headings_figures_links_and_density(): void {
		$list = Field::rows( 'guide', 'cbuild[guide]', 'Width guide', self::columns(), 12 )
			->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() );
		foreach ( array( 'titled', 'headed', 'figures', 'linking', 'compact' ) as $key ) {
			self::assertArrayNotHasKey( $key, $list->toArray(), "no $key, unless the screen says" );
		}
		$shaped = $list->titled( 'size' )
			->headed(
				array(
					'size'   => 'Size',
					'widths' => 'Widths (in)',
				)
			)
			->figures( array( 3 => 'widths' ) )
			->linking( array( 5 => 'size' ) )
			->compact()
			->toArray();
		self::assertSame( 'size', $shaped['titled'] );
		self::assertSame(
			array(
				'size'   => 'Size',
				'widths' => 'Widths (in)',
			),
			$shaped['headed']
		);
		self::assertSame( array( 'widths' ), $shaped['figures'], 'a range by its id, the columns as a list' );
		self::assertSame( array( 'size' ), $shaped['linking'], 'the columns as a list' );
		self::assertTrue( $shaped['compact'] );
		self::assertSame( 'widths', $list->titled( 'widths' )->toArray()['titled'], 'a range as the title' );
		self::assertArrayNotHasKey( 'titled', $list->toArray(), 'the list it was called on is as it was' );
	}

	public function test_a_list_of_rows_is_a_field_of_its_form(): void {
		$form = Form::of( 'f', array( Field::rows( 'guide', 'cbuild[guide]', 'Width guide', self::columns(), 3 ) ), array( Card::of( 'c', 'C', array( 'guide' ) ) ) );
		self::assertSame( 'rows', $form->toArray()['fields'][0]['type'] );
		self::assertSame( 'Width guide', $form->failed( Errors::none()->with( 'guide', 'Sizes overlap.' ) )->refusals()[0]['label'] );
	}
}
