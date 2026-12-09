<?php
/**
 * The admin kit's description of a list: its columns and rows, how the shop owner edits them, and how its table draws
 * them, as the script reads them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Card;
use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowsField;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowEdits;
use CreativeBranding\SkateboardBuilder\Admin\Form\Rows;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowsTable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A list is a field of its form whose `Rows` hold its columns and rows, whose `RowEdits` say how they change and whose
 * `RowsTable` says how they are drawn (D-1183). What the script reads is what it read when Field described all three.
 */
final class RowsTest extends TestCase {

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

	/**
	 * The guide's columns, three rows at most.
	 */
	private static function guide(): Rows {
		return Rows::of( 'g', self::columns(), 3 );
	}

	public function test_a_list_of_rows_describes_its_columns_rows_limit_and_words(): void {
		$rows  = Rows::of( 'guide', self::columns(), 12 )
			->editedBy( RowEdits::of()->words( 'Add a row', 'Edit the row', 'No rows yet. Add the first shoe size.', 'The guide holds 12 rows at most.' ) )
			->listed(
				array(
					array( 'size' => '8', 'from' => '8', 'to' => '8.25' ),
					array( 'size' => '10', 'from' => '8.25' ),
				)
			);
		$array = RowsField::of( $rows, 'cbuild[guide]', 'Width guide' )->help( 'Which board widths suit each shoe size.' )->toArray();
		self::assertSame( 'guide', $array['id'] );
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
		$edits = RowEdits::of();
		self::assertTrue( $edits->ordered( '%1$s is now row %2$d of %3$d.' )->toArray()['ordered'], 'Move up and Move down, where order matters' );
		self::assertSame( '%1$s is now row %2$d of %3$d.', $edits->ordered( '%1$s is now row %2$d of %3$d.' )->toArray()['moved'] ?? null, 'and where a moved row now is, in the server\'s words (#203)' );
		self::assertArrayNotHasKey( 'moved', $edits->toArray(), 'a list in no order moves nothing, and says nothing' );
		self::assertFalse( $edits->toArray()['ordered'], 'the edits it was called on are as they were' );
		self::assertSame( array(), Rows::of( 'g', self::columns(), 1 )->toArray()['rows'], 'none to start' );
	}

	/**
	 * Lists that can't be drawn.
	 *
	 * @return iterable<string, array{\Closure(): mixed, string}>
	 */
	public static function broken_lists(): iterable {
		yield 'no columns' => array( static fn(): Rows => Rows::of( 'g', array(), 3 ), 'needs a column' );
		yield 'a limit under one' => array( static fn(): Rows => Rows::of( 'g', self::columns(), 0 ), 'at least one row' );
		yield 'a limit over a hundred' => array( static fn(): Rows => Rows::of( 'g', self::columns(), 101 ), 'at most 100 rows' );
		yield 'a column named twice' => array( static fn(): Rows => Rows::of( 'g', array( Field::of( 'a', '[a]', 'A', 'text' ), Field::of( 'a', '[b]', 'B', 'text' ) ), 3 ), 'the column &quot;a&quot; twice' );
		yield 'a column posted outside its row' => array( static fn(): Rows => Rows::of( 'g', array( Field::of( 'a', 'a', 'A', 'text' ) ), 3 ), 'posted inside its row' );
		yield 'a list in a list' => array( static fn(): Rows => Rows::of( 'g', array( RowsField::of( Rows::of( 'h', self::columns(), 2 ), '[h]', 'H' ) ), 3 ), 'a list inside a list' );
		yield 'a column shown by no other column' => array( static fn(): Rows => Rows::of( 'g', array( Field::of( 'a', '[a]', 'A', 'text' )->visibleWhen( 'b', array( 'x' ) ) ), 3 ), 'shown by &quot;b&quot;, which is no other column' );
		// COH-C-6 (D-2358): each condition, not the first alone.
		yield 'a column shown, second, by no other column' => array( static fn(): Rows => Rows::of( 'g', array( Field::of( 'b', '[b]', 'B', 'text' ), Field::of( 'a', '[a]', 'A', 'text' )->visibleWhen( 'b', array( 'x' ) )->visibleWhen( 'c', array( 'y' ) ) ), 3 ), 'shown by &quot;c&quot;, which is no other column' );
		yield 'a column shown, second, by itself' => array( static fn(): Rows => Rows::of( 'g', array( Field::of( 'b', '[b]', 'B', 'text' ), Field::of( 'a', '[a]', 'A', 'text' )->visibleWhen( 'b', array( 'x' ) )->visibleWhen( 'a', array( 'y' ) ) ), 3 ), 'shown by &quot;a&quot;, which is no other column' );
		yield 'a column shown by itself' => array( static fn(): Rows => Rows::of( 'g', array( Field::of( 'a', '[a]', 'A', 'text' )->visibleWhen( 'a', array( 'x' ) ) ), 3 ), 'shown by &quot;a&quot;, which is no other column' );
		yield 'a list whose id is no slug' => array( static fn(): Field => RowsField::of( Rows::of( 'Guide', self::columns(), 3 ), 'g', 'G' ), 'is not' );
		yield 'a list with no label' => array( static fn(): Field => RowsField::of( self::guide(), 'g', ' ' ), 'needs a label' );
		yield 'rows kept apart by a column the list has not' => array( static fn(): Rows => self::guide()->editedBy( RowEdits::of()->distinct( array( 'size', 'colour' ), 'Twice.' ) ), 'no column &quot;colour&quot;' );
		yield 'rows kept apart by no column' => array( static fn(): RowEdits => RowEdits::of()->distinct( array(), 'Twice.' ), 'by one column at least' );
		yield 'a row with a column the list has not' => array( static fn(): Rows => self::guide()->listed( array( array( 'size' => '8', 'colour' => 'red' ) ) ), 'no column &quot;colour&quot;' );
		yield 'a column carried that the list has not' => array( static fn(): Rows => self::guide()->carries( array( 'colour' ) ), 'no column &quot;colour&quot;' );
		yield 'a range from a column the list has not' => array( static fn(): Rows => self::guide()->range( 'widths', 'Widths', 'colour', 'to', 'Reversed.', self::spans() ), 'no column &quot;colour&quot;' );
		yield 'a range to a column the list has not' => array( static fn(): Rows => self::guide()->range( 'widths', 'Widths', 'from', 'colour', 'Reversed.', self::spans() ), 'no column &quot;colour&quot;' );
		yield 'a range from a column to itself' => array( static fn(): Rows => self::guide()->range( 'widths', 'Widths', 'to', 'to', 'Reversed.', self::spans() ), 'from one column to another' );
		yield 'a range named as a column' => array( static fn(): Rows => self::guide()->range( 'size', 'Widths', 'from', 'to', 'Reversed.', self::spans() ), 'the id of a column' );
		yield 'a range with an id that is no slug' => array( static fn(): Rows => self::guide()->range( 'Deck range', 'Widths', 'from', 'to', 'Reversed.', self::spans() ), 'is not' );
		yield 'a range with no label' => array( static fn(): Rows => self::guide()->range( 'widths', ' ', 'from', 'to', 'Reversed.', self::spans() ), 'with a label' );
		yield 'a range of a column carried' => array( static fn(): Rows => self::guide()->carries( array( 'to' ) )->range( 'widths', 'Widths', 'from', 'to', 'Reversed.', self::spans() ), 'carried' );
		yield 'a column carried that a range shows' => array( static fn(): Rows => self::guide()->range( 'widths', 'Widths', 'from', 'to', 'Reversed.', self::spans() )->carries( array( 'from' ) ), 'carried' );
		yield 'a column carried that a range ends on' => array( static fn(): Rows => self::guide()->range( 'widths', 'Widths', 'from', 'to', 'Reversed.', self::spans() )->carries( array( 'to' ) ), 'carried' );
		yield 'a range with words missing' => array( static fn(): Rows => self::guide()->range( 'widths', 'Widths', 'from', 'to', 'Reversed.', array( 'both' => '%1$s to %2$s' ) ), 'both, from and to' );
		yield 'a phone column the list has not' => array( static fn(): Rows => self::guide()->drawnBy( RowsTable::of()->narrow( 'colour' ) ), 'no column &quot;colour&quot;' );
		yield 'a phone column it carries' => array( static fn(): Rows => self::guide()->carries( array( 'to' ) )->drawnBy( RowsTable::of()->narrow( 'size', array( 'to' ) ) ), 'no column &quot;to&quot;' );
		yield 'a phone column shown in a range' => array( static fn(): Rows => self::guide()->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() )->drawnBy( RowsTable::of()->narrow( 'from' ) ), 'no column &quot;from&quot;' );
		yield 'a phone column at a range\'s other end' => array( static fn(): Rows => self::guide()->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() )->drawnBy( RowsTable::of()->narrow( 'size', array( 'to' ) ) ), 'no column &quot;to&quot;' );
		yield 'a title the list does not show' => array( static fn(): Rows => self::guide()->carries( array( 'to' ) )->drawnBy( RowsTable::of()->titled( 'to' ) ), 'no column &quot;to&quot;' );
		yield 'a heading of a column the list has not' => array( static fn(): Rows => self::guide()->drawnBy( RowsTable::of()->headed( array( 'colour' => 'C' ) ) ), 'no column &quot;colour&quot;' );
		yield 'a heading of no words' => array( static fn(): RowsTable => RowsTable::of()->headed( array( 'size' => ' ' ) ), 'no words' );
		yield 'figures in a column the list has not' => array( static fn(): Rows => self::guide()->drawnBy( RowsTable::of()->figures( array( 'colour' ) ) ), 'no column &quot;colour&quot;' );
		yield 'links in a column the list has not' => array( static fn(): Rows => self::guide()->drawnBy( RowsTable::of()->linking( array( 'colour' ) ) ), 'no column &quot;colour&quot;' );
		yield 'a phone column named twice' => array( static fn(): RowsTable => RowsTable::of()->narrow( 'size', array( 'size' ) ), 'twice' );
		// Before the split a column carried after the table named it went unchecked; now the order makes no difference.
		yield 'a column carried that its table already shows' => array( static fn(): Rows => self::guide()->drawnBy( RowsTable::of()->titled( 'to' ) )->carries( array( 'to' ) ), 'no column &quot;to&quot;' );
		yield 'a range over a column its table already shows' => array( static fn(): Rows => self::guide()->drawnBy( RowsTable::of()->figures( array( 'from' ) ) )->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() ), 'no column &quot;from&quot;' );
	}

	/**
	 * @param \Closure(): mixed $make What makes it.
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
		$list = Rows::of( 'mapping', array( Field::of( 'attribute', '[attribute]', 'Attribute', 'text' ), Field::of( 'spec', '[spec]', 'Spec', 'text' ), $unit ), 50 );
		self::assertSame( array( 'spec' => array( 'width', 'length' ) ), $list->toArray()['columns'][2]['visibleWhen'], 'Unit in the modal only for a length (#156)' );
		self::assertArrayNotHasKey( 'fixed', $list->toArray() );
		self::assertArrayNotHasKey( 'distinct', $list->toArray() );

		$apart = $list->editedBy( RowEdits::of()->distinct( array( 'attribute', 'spec' ), 'This attribute already feeds this spec.' ) );
		self::assertSame(
			array(
				'columns' => array( 'attribute', 'spec' ),
				'message' => 'This attribute already feeds this spec.',
			),
			$apart->toArray()['distinct'],
			'the modal refuses a row with the same values in these columns as another'
		);

		$set = Rows::of( 'order', array( Field::of( 'source', '[source]', 'Source', 'text' ) ), 3 )->editedBy( RowEdits::of()->fixed( '%1$s is now source %2$d of %3$d.' ) );
		self::assertTrue( $set->toArray()['fixed'], 'no Add, Edit or Remove: its rows are only moved' );
		self::assertSame( '%1$s is now source %2$d of %3$d.', $set->toArray()['moved'] ?? null, 'and each move is said (#203)' );
		self::assertTrue( $set->toArray()['ordered'], 'and so it is ordered' );
		self::assertArrayNotHasKey( 'fixed', $list->toArray(), 'the list it was called on is as it was' );
	}

	public function test_a_lists_rows_are_kept_apart_by_a_list_of_columns_whatever_keys_it_was_given(): void {
		$edits = RowEdits::of()->distinct( array( 1 => 'size', 4 => 'to' ), 'Twice.' );
		self::assertSame( array( 'size', 'to' ), $edits->toArray()['distinct']['columns'] );
		self::assertSame( array( 'size', 'to' ), $edits->apart() );
		self::assertSame( array(), RowEdits::of()->apart(), 'none unless the screen says' );
		self::assertSame( array( 'size', 'to' ), self::guide()->editedBy( $edits )->toArray()['distinct']['columns'] );
	}

	public function test_a_list_holds_a_hundred_rows_carries_columns_it_does_not_show_and_shows_two_as_a_range(): void {
		self::assertSame( 100, Rows::of( 'sizes', self::columns(), 100 )->toArray()['max'], "a maker's chart holds 100 sizes (D-640)" );

		$list = Rows::of( 'guide', self::columns(), 12 );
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
		$list = Rows::of( 'guide', self::columns(), 12 );
		self::assertArrayNotHasKey( 'narrow', $list->toArray(), 'every column, unless the screen says' );
		self::assertSame(
			array(
				'title'   => 'size',
				'columns' => array( 'widths' ),
			),
			$list->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() )->drawnBy( RowsTable::of()->narrow( 'size', array( 3 => 'widths' ) ) )->toArray()['narrow'],
			'a range shown by its id, the columns as a list'
		);
		self::assertSame( array( 'title' => 'from', 'columns' => array() ), $list->carries( array( 'to' ) )->drawnBy( RowsTable::of()->narrow( 'from' ) )->toArray()['narrow'] );
		self::assertArrayNotHasKey( 'narrow', $list->toArray(), 'the list it was called on is as it was' );
	}

	// Must 4 of docs/research/admin-styling-2026.md (D-1000): a chart's sizes as core's tables are.
	public function test_a_list_names_its_title_short_headings_figures_links_and_density(): void {
		$list = Rows::of( 'guide', self::columns(), 12 )->range( 'widths', 'Widths', 'from', 'to', 'Over.', self::spans() );
		foreach ( array( 'titled', 'headed', 'figures', 'linking', 'compact' ) as $key ) {
			self::assertArrayNotHasKey( $key, $list->toArray(), "no $key, unless the screen says" );
		}
		$table  = RowsTable::of()->titled( 'size' )
			->headed(
				array(
					'size'   => 'Size',
					'widths' => 'Widths (in)',
				)
			)
			->figures( array( 3 => 'widths' ) )
			->linking( array( 5 => 'size' ) )
			->compact();
		$shaped = $list->drawnBy( $table )->toArray();
		self::assertSame( array( 'title' => 'size' ), $shaped['titled'], 'the title in a table\'s shape (C-47)' );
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
		self::assertSame( array( 'size', 'widths' ), $table->named(), 'each column it names, once' );
		self::assertSame( array(), RowsTable::of()->compact()->named(), 'a density names none' );
		self::assertSame( array( 'title' => 'widths' ), $list->drawnBy( RowsTable::of()->titled( 'widths' ) )->toArray()['titled'], 'a range as the title' );
		self::assertArrayNotHasKey( 'titled', $list->toArray(), 'the list it was called on is as it was' );
	}

	public function test_a_list_of_rows_is_a_field_of_its_form(): void {
		$guide = RowsField::of( Rows::of( 'guide', self::columns(), 3 ), 'cbuild[guide]', 'Width guide' );
		$form  = Form::of( 'f', array( $guide ), array( Card::of( 'c', 'C', array( 'guide' ) ) ) );
		self::assertSame( 'rows', $form->toArray()['fields'][0]['type'] );
		self::assertSame( 'Width guide', $form->failed( Errors::none()->with( 'guide', 'Sizes overlap.' ) )->refusals()[0]['label'] );
		self::assertSame( array( 'plugins' => array( 'false' ) ), $guide->visibleWhen( 'plugins', array( 'false' ) )->toArray()['visibleWhen'], 'a list shown by another field' );
	}

	/**
	 * The 1.7.0 mutation run on #218: each method returns a new list and leaves the one it was called on as it was, so
	 * a screen that makes two lists from one keeps each as it made it.
	 */
	public function test_listing_carrying_and_editing_leave_the_list_they_were_called_on_as_it_was(): void {
		$list = self::guide();
		$list->listed( array( array( 'size' => '9' ) ) );
		$list->carries( array( 'to' ) );
		$list->editedBy( RowEdits::of()->ordered( 'Moved.' ) );
		self::assertSame( self::guide()->toArray(), $list->toArray() );
		self::assertSame( array(), $list->toArray()['rows'] );
		self::assertArrayNotHasKey( 'carried', $list->toArray() );
		self::assertFalse( $list->toArray()['ordered'] );
		$field = Field::rows( 'guide', 'cbuild[guide]', 'Guide', self::columns(), 3 );
		$field->listed( array( array( 'size' => '9' ) ) );
		self::assertSame( array(), $field->toArray()['rows'], 'a list\'s field, too' );
	}
}
