<?php
/**
 * A DataViews table's title column and phone view, in one shape.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\RowsTable;
use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use CreativeBranding\SkateboardBuilder\Admin\Form\TitleColumn;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-47 (D-1230): a screen's table and a list's table say their title and their phone view in
 * the one shape the script reads.
 */
#[CoversClass( TitleColumn::class )]
final class TitleColumnTest extends TestCase {

	public function test_a_title_and_a_phone_view_are_said_in_one_shape(): void {
		self::assertSame( array( 'title' => 'part' ), TitleColumn::titled( 'part' ) );
		self::assertSame( array( 'title' => 'part', 'description' => 'sku' ), TitleColumn::titled( 'part', 'sku' ) );
		self::assertSame( array( 'title' => 'part', 'columns' => array( 'a' ) ), TitleColumn::narrow( 'part', '', array( 3 => 'a' ) ), 'the columns as a list' );
		self::assertSame(
			array(
				'title'       => 'part',
				'description' => 'sku',
				'columns'     => array(),
			),
			TitleColumn::narrow( 'part', 'sku' )
		);
		self::assertSame( array( 'part', 'sku', 'a', 'b' ), TitleColumn::named( TitleColumn::narrow( 'part', 'sku', array( 'a', 'b' ) ) ) );
		self::assertSame( array( 'part' ), TitleColumn::named( TitleColumn::titled( 'part' ) ) );
	}

	public function test_a_screens_table_and_a_lists_table_say_their_title_alike(): void {
		$table = Table::of( 't', 'T', array( 'size' => 'Size' ) );
		self::assertSame( $table->titled( 'size' )->toArray()['titled'], RowsTable::of()->titled( 'size' )->toArray()['titled'] );
		self::assertSame( $table->narrow( 'size' )->toArray()['narrow'], RowsTable::of()->narrow( 'size' )->toArray()['narrow'] );
	}

	public function test_a_column_under_itself_is_refused(): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'A table shows its column &quot;a&quot; under itself.' );
		TitleColumn::titled( 'a', 'a' );
	}

	public function test_a_column_named_twice_for_a_phone_is_refused_by_name(): void {
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'A table names the column &quot;b&quot; twice for a phone.' );
		TitleColumn::narrow( 'a', 'b', array( 'c', 'b' ) );
	}
}
