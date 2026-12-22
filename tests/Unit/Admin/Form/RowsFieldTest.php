<?php
/**
 * A list made a field, as 1.6.0's list calls on Field made it.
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
 * This release's screens make a list's field with `RowsField::of()` (D-208, D-1614). `Field`'s thirteen list methods,
 * which 1.6.0's screens called, went in 1.14.0, once no previous release's code called them (ADM-12, D-3899); the field
 * they made is kept as 1.13.0's `Field` made it, in `tests/Fixtures/rows-field-list-calls.json`, and `RowsField` still
 * makes that field.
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

	/**
	 * The field 1.13.0's `Field` made through 1.6.0's list calls, by case, from the fixture.
	 *
	 * @param string $case The case: `listed` or `ordered`.
	 * @return array<mixed>
	 */
	private static function then( string $case ): array {
		$then = json_decode( (string) file_get_contents( __DIR__ . '/../../../Fixtures/rows-field-list-calls.json' ), true );
		self::assertIsArray( $then );
		self::assertIsArray( $then[ $case ] ?? null );
		return $then[ $case ];
	}

	public function test_a_list_made_from_its_rows_is_the_list_1_6_0s_calls_made(): void {
		$rows = Rows::of( 'sizes', self::columns(), 10 )
			->carries( array( 'note' ) )
			->range( 'span', 'Span', 'from', 'to', 'Ends before it starts.', FormFields::spans(), ',' )
			->editedBy( RowEdits::of()->words( 'Add', 'Edit', 'None yet.', 'Full.' )->distinct( array( 'size' ), 'Twice.' )->fixed( 'Moved.' ) )
			->drawnBy( RowsTable::of()->titled( 'size' )->headed( array( 'size' => 'Size' ) )->figures( array( 'span' ) )->linking( array( 'size' ) )->compact()->narrow( 'size', array( 'span' ) ) )
			->listed( self::listed() );
		$field = RowsField::of( $rows, 'cbuild_rows', 'Sizes' );
		self::assertSame( self::then( 'listed' ), $field->toArray() );
		self::assertSame( 'rows', $field->type );
	}

	public function test_an_ordered_list_with_no_rows_is_the_list_1_6_0s_calls_made(): void {
		$rows = Rows::of( 'guide', self::columns(), 3 )->editedBy( RowEdits::of()->ordered( 'Moved.' )->words( '', '', 'None.', '' ) );
		self::assertSame( self::then( 'ordered' ), RowsField::of( $rows, 'cbuild[guide]', 'Guide' )->toArray() );
		self::assertFalse( Field::rows( 'guide', 'g', 'Guide', self::columns(), 3 )->toArray()['ordered'], 'a list is in no set order until it says so' );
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
	 * The 1.13.0 release audit's ADM-12 (D-3899): `RowsField` hands `Field::rows()` the list whole and calls none of
	 * 1.6.0's thirteen list methods, which 1.14.0 removed. The cases above hold that the field it makes is the one
	 * those calls made.
	 */
	public function test_this_releases_rows_field_calls_none_of_the_list_methods(): void {
		$code = SourceCode::code( 'src/Admin/Form/RowsField.php' );
		foreach ( array( 'listed', 'words', 'ordered', 'distinct', 'fixed', 'carries', 'range', 'narrow', 'titled', 'headed', 'figures', 'linking', 'compact' ) as $method ) {
			self::assertStringNotContainsString( '$field->' . $method . '(', $code, $method );
		}
		self::assertStringContainsString( 'Field::rows( $rows->id, $name, $label, $rows->fields(), $rows->max(), $rows )', $code );
	}
}
