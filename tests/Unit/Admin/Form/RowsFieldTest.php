<?php
/**
 * A list made a field through the calls 1.6.0's Field takes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowEdits;
use CreativeBranding\SkateboardBuilder\Admin\Form\Rows;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowsField;
use CreativeBranding\SkateboardBuilder\Admin\Form\RowsTable;
use CreativeBranding\SkateboardBuilder\Tests\Support\FormFields;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A request that began on 1.6.0 may hold that release's Field: this release's screens make a list's field with
 * `RowsField::of()`, which calls only what 1.6.0's Field has, and 1.6.0's screens call 1.6.0's list methods on this
 * release's Field, which keeps them (D-208, D-1614).
 */
#[CoversClass( RowsField::class )]
#[CoversClass( Field::class )]
final class RowsFieldTest extends TestCase {

	/**
	 * A list's columns.
	 *
	 * @return list<Field>
	 */
	private static function columns(): array {
		return array(
			Field::of( 'size', '[size]', 'Size', 'text' ),
			Field::of( 'from', '[from]', 'From', 'number' ),
			Field::of( 'to', '[to]', 'To', 'number' ),
			Field::of( 'note', '[note]', 'Note', 'text' ),
		);
	}

	/**
	 * Rows a list holds.
	 *
	 * @return list<array<string, string>>
	 */
	private static function listed(): array {
		return array(
			array( 'size' => '8', 'from' => '8', 'to' => '8.25', 'note' => 'Narrow' ),
			array( 'size' => '9' ),
		);
	}

	public function test_a_list_made_from_its_rows_is_the_list_1_6_0s_calls_make(): void {
		$rows = Rows::of( 'sizes', self::columns(), 10 )
			->carries( array( 'note' ) )
			->range( 'span', 'Span', 'from', 'to', 'Ends before it starts.', FormFields::spans(), ',' )
			->editedBy( RowEdits::of()->words( 'Add', 'Edit', 'None yet.', 'Full.' )->distinct( array( 'size' ), 'Twice.' )->fixed( 'Moved.' ) )
			->drawnBy( RowsTable::of()->titled( 'size' )->headed( array( 'size' => 'Size' ) )->figures( array( 'span' ) )->linking( array( 'size' ) )->compact()->narrow( 'size', array( 'span' ) ) )
			->listed( self::listed() );
		$then = Field::rows( 'sizes', 'cbuild_rows', 'Sizes', self::columns(), 10 )
			->carries( array( 'note' ) )
			->range( 'span', 'Span', 'from', 'to', 'Ends before it starts.', FormFields::spans(), ',' )
			->words( 'Add', 'Edit', 'None yet.', 'Full.' )
			->distinct( array( 'size' ), 'Twice.' )
			->fixed( 'Moved.' )
			->titled( 'size' )
			->headed( array( 'size' => 'Size' ) )
			->figures( array( 'span' ) )
			->linking( array( 'size' ) )
			->compact()
			->narrow( 'size', array( 'span' ) )
			->listed( self::listed() );
		self::assertSame( $then->toArray(), RowsField::of( $rows, 'cbuild_rows', 'Sizes' )->toArray() );
		self::assertSame( 'rows', $then->type );
	}

	public function test_an_ordered_list_with_no_rows_is_the_list_1_6_0s_calls_make(): void {
		$rows = Rows::of( 'guide', self::columns(), 3 )->editedBy( RowEdits::of()->ordered( 'Moved.' )->words( '', '', 'None.', '' ) );
		$then = Field::rows( 'guide', 'cbuild[guide]', 'Guide', self::columns(), 3 )->ordered( 'Moved.' )->words( '', '', 'None.', '' );
		self::assertSame( $then->toArray(), RowsField::of( $rows, 'cbuild[guide]', 'Guide' )->toArray() );
		self::assertFalse( Field::rows( 'guide', 'g', 'Guide', self::columns(), 3 )->toArray()['ordered'], 'a list is in no set order until it says so' );
	}

	public function test_1_6_0s_list_calls_refuse_a_field_that_is_no_list_as_1_6_0_did(): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'is not a list, so it takes no rows.' );
		Field::of( 'size', 'size', 'Size', 'text' )->listed( array() );
	}

	public function test_a_list_holds_the_lists_rows_at_most(): void {
		$this->expectException( InvalidArgumentException::class );
		Field::rows( 'guide', 'g', 'Guide', self::columns(), Rows::LIMIT + 1 );
	}

	/**
	 * The 1.7.0 mutation run on #218: a document read back from storage may hold a figure as a number, so a list's
	 * field holds each row's number, whole or not, and a range's, as its text, and anything else as nothing; its most
	 * rows are the list's.
	 */
	public function test_a_lists_field_holds_its_numbers_as_their_text_and_nothing_else_but_words(): void {
		$rows  = Rows::of( 'sizes', self::columns(), 7 )
			->range( 'span', 'Span', 'from', 'to', 'Ends before it starts.', array( 'both' => 2, 'from' => 1.5, 'to' => 'Up to %s' ) )
			->listed(
				array(
					array( 'size' => 8, 'from' => 8.25, 'to' => true, 'note' => null ),
				)
			);
		$field = RowsField::of( $rows, 'cbuild_rows', 'Sizes' )->toArray();
		self::assertSame( array( array( 'size' => '8', 'from' => '8.25', 'to' => '', 'note' => '' ) ), $field['rows'] );
		self::assertSame( array( 'both' => '2', 'from' => '1.5', 'to' => 'Up to %s' ), $field['range']['words'] ?? null );
		self::assertSame( 7, $field['max'] );
	}

	/**
	 * TEST-1 (D-2140): each of a list's steps changes a copy, so a field described once is drawn again as it was.
	 */
	public function test_a_lists_step_leaves_the_field_it_was_called_on_as_it_was(): void {
		$bare = Field::rows( 'sizes', 'cbuild_rows', 'Sizes', self::columns(), 10 );
		$was  = $bare->toArray();
		self::assertNotSame( $was, $bare->words( 'Add', 'Edit', 'None yet.', 'Full.' )->toArray(), 'the copy says its words' );
		self::assertSame( $was, $bare->toArray(), 'the field it was called on does not' );
	}

	/**
	 * The 1.13.0 release audit's ADM-12 (D-3899): this release's `RowsField` hands `Field::rows()` the list whole and
	 * calls none of 1.6.0's thirteen list methods, so 1.14.0, whose previous release is this one, can remove them.
	 * The cases above hold that the field it makes is the one those calls made.
	 */
	public function test_this_releases_rows_field_calls_none_of_the_list_methods(): void {
		$code = SourceCode::code( 'src/Admin/Form/RowsField.php' );
		foreach ( array( 'listed', 'words', 'ordered', 'distinct', 'fixed', 'carries', 'range', 'narrow', 'titled', 'headed', 'figures', 'linking', 'compact' ) as $method ) {
			self::assertStringNotContainsString( '$field->' . $method . '(', $code, $method );
		}
		self::assertStringContainsString( 'Field::rows( $rows->id, $name, $label, $rows->fields(), $rows->max(), $rows )', $code );
	}
}
