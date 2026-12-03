<?php
/**
 * How a list's table draws its rows.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\RowsTable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A list's table names its columns as their ids, and each method leaves the table it was called on as it was.
 */
#[CoversClass( RowsTable::class )]
final class RowsTableTest extends TestCase {

	public function test_a_heading_names_its_column_by_its_id_as_words(): void {
		self::assertSame( array( '7' ), RowsTable::of()->headed( array( '7' => 'Seven' ) )->named(), 'an id of digits stays a string, as Rows compares it' );
	}

	public function test_each_method_returns_a_new_table(): void {
		$table = RowsTable::of();
		$table->compact();
		$table->titled( 'size' );
		self::assertSame( array(), $table->toArray() );
		self::assertSame( array(), $table->named() );
	}
}
