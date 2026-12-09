<?php
/**
 * The specs sheet's pack_wheels column.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\PackColumn;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSpecs;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryWheelPacks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\PackHoldersless;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Spec, L2-3 (D-1902): a pack's wheels named in the sheet by SKU, or `id:` and the ID, read for a page of rows at once.
 */
#[CoversClass( PackColumn::class )]
final class PackColumnTest extends TestCase {

	private InMemoryPartSpecs $parts;

	private InMemoryWheelPacks $packs;

	private PackColumn $column;

	protected function setUp(): void {
		$this->parts = new InMemoryPartSpecs();
		$this->parts->add( 21, 'WH-A' );
		$this->parts->add( 22, 'WH-B' );
		$this->parts->add( 23, '' );
		$this->parts->add( 24, 'WH-D' );
		$this->parts->add( 7, 'DK-7' );
		$this->parts->add( 30, 'PK-1' );
		$this->parts->add( 31, 'PK-2' );
		$this->packs         = new InMemoryWheelPacks();
		$this->packs->wheels = array( 21, 22, 23, 24, 30 );
		// 24 is a product the packs can't name: a sheet falls back to its ID.
		$this->packs->skus  = array(
			21 => 'WH-A',
			22 => 'WH-B',
			23 => '',
			7  => 'DK-7',
			30 => 'PK-1',
			31 => 'PK-2',
		);
		$this->packs->packs = array(
			30 => array(
				'wheels' => array( 22, 24 ),
				'mixed'  => false,
			),
			31 => array(
				'wheels' => array( 21 ),
				'mixed'  => true,
			),
		);
		$this->column = new PackColumn( $this->packs, $this->parts );
	}

	public function test_a_page_reads_its_packs_names_and_wheels_once_each_for_the_rows_that_ask(): void {
		$page = $this->column->page(
			array(
				0 => 30,
				1 => 31,
				2 => 0,
				3 => 7,
				5 => 31,
			),
			array(
				0 => ' WH-A, ID:23 , WH-A ',
				1 => 'WH-A,,id:23',
				2 => 'WH-B',
				3 => '  ',
				5 => 'id:0, id:x, id:23',
			)
		);
		self::assertSame(
			array(
				array( 'held', array( 30, 31, 31 ) ),
				array( 'holders', array( 30, 31, 31 ) ),
				array( 'skus', array( 23 ) ),
				array( 'wheelParts', array( 23, 21 ) ),
				array( 'skus', array( 23, 21, 22, 24 ) ),
			),
			$this->packs->calls,
			'the packs of the rows with a part and a cell; the names given by ID once, those that are no ID left out; the wheels found; the names of the wheels found and listed now'
		);
		self::assertSame( array( array( 'WH-A' ) ), $this->parts->asked, 'the SKUs once' );

		self::assertSame(
			array(
				array( 21, 23 ),
				array(),
				array(
					'key'  => 'pack_wheels',
					'from' => 'WH-B, id:24',
					'to'   => 'WH-A, id:23',
				),
			),
			$page->asked( ' WH-A, ID:23 , WH-A ', 30 )
		);
		self::assertSame( array( null, array(), null ), $page->asked( 'WH-A', 31 ), 'what it lists now is no change' );
		self::assertSame( array( null, array(), null ), $page->asked( ' , ', 30 ), 'an empty cell leaves the pack' );
		self::assertSame(
			array(
				null,
				array(
					array(
						'key'  => 'pack_wheels',
						'code' => 'part_missing',
						'text' => 'id:0',
					),
					array(
						'key'  => 'pack_wheels',
						'code' => 'part_missing',
						'text' => 'id:x',
					),
				),
				null,
			),
			$page->asked( 'id:0, id:x, id:23', 31 )
		);
	}

	// #256 (D-2171): a pack is kept on its product, so a cell on a size's row is refused, naming the product's row by
	// its SKU, or by `id:` where it has none, and nothing on that row changes.
	public function test_a_cell_on_a_sizes_row_is_refused_and_names_its_products_row(): void {
		$this->packs->parents = array(
			32 => 31,
			33 => 34,
		);
		$page                 = $this->column->page( array( 32, 33, 30 ), array( 'WH-A', 'WH-A', 'WH-A' ) );
		self::assertContains( array( 'skus', array( 21, 31, 34, 22, 24 ) ), $this->packs->calls, 'the sizes\' products named with the wheels' );
		self::assertSame(
			array(
				null,
				array(
					array(
						'key'  => 'pack_wheels',
						'code' => 'pack_on_size',
						'text' => 'PK-2',
					),
				),
				null,
			),
			$page->asked( 'WH-A', 32 )
		);
		self::assertSame( 'id:34', $page->asked( 'WH-A', 33 )[1][0]['text'], 'a product with no SKU' );
		self::assertSame( array( null, array(), null ), $page->asked( '', 32 ), 'an empty cell on a size\'s row is no problem' );
		self::assertSame( array( 21 ), $page->asked( 'WH-A', 30 )[0], 'a product\'s own row is read' );
		$this->packs->calls = array();
		$plain              = ( new PackColumn( new PackHoldersless( $this->packs ), $this->parts ) )->page( array( 32 ), array( 'WH-A' ) );
		self::assertNotContains( 'holders', array_column( $this->packs->calls, 0 ), 'packs that tell no holders, as 1.8.0\'s' );
		self::assertSame( array( 21 ), $plain->asked( 'WH-A', 32 )[0], 'a size\'s row is read as its own' );
	}

	// The 1.8.0 release audit's COH-5: `id:` and digits PostId reads; a leading zero or twenty digits names no wheel.
	public function test_an_id_with_a_leading_zero_or_past_eighteen_digits_names_no_wheel(): void {
		$page = $this->column->page( array( 31 ), array( 'id:023, id:99999999999999999999' ) );
		self::assertSame(
			array(
				array( 'held', array( 31 ) ),
				array( 'holders', array( 31 ) ),
				array( 'skus', array( 21 ) ),
			),
			$this->packs->calls,
			'no ID to look up; the name of the wheel it lists now'
		);
		self::assertSame( array( 'part_missing', 'part_missing' ), array_column( $page->asked( 'id:023, id:99999999999999999999', 31 )[1], 'code' ) );
	}

	public function test_a_wheel_refused_is_named_as_the_sheet_names_it_or_by_its_id(): void {
		$this->parts->add( 25, 'WH-E' );
		$page = $this->column->page( array( 30 ), array( 'PK-1, WH-E' ) );
		self::assertSame(
			array(
				array(
					'key'  => 'pack_wheels',
					'code' => 'pack_itself',
					'text' => 'PK-1',
				),
				array(
					'key'  => 'pack_wheels',
					'code' => 'pack_not_wheel',
					'text' => 'id:25',
				),
			),
			$page->asked( 'PK-1, WH-E', 30 )[1]
		);
	}

	public function test_the_column_a_page_was_read_from_reads_nothing_itself(): void {
		$this->column->page( array( 30 ), array( 'WH-A' ) );
		self::assertSame( 'part_missing', $this->column->asked( 'WH-A', 30 )[1][0]['code'] );
	}

	public function test_the_export_names_each_packs_wheels_in_order_and_once_each_asked(): void {
		$this->packs->packs[32] = array(
			'wheels' => array( 24, 22 ),
			'mixed'  => false,
		);
		$this->packs->packs[33] = array(
			'wheels' => array(),
			'mixed'  => true,
		);
		self::assertSame(
			array(
				30 => 'WH-B, id:24',
				31 => 'WH-A',
				32 => 'id:24, WH-B',
			),
			$this->column->cells( 30, 31, 32, 33, 7 )
		);
		self::assertSame( array( 'holders', 'held', 'skus' ), array_column( $this->packs->calls, 0 ), 'each asked once' );
		self::assertSame( array( 'skus', array( 22, 24, 21 ) ), $this->packs->calls[2] );
	}

	// The 1.9.0 audit's ALL-A2-1: a size kept 1.8.0's pack of its own, which nothing reads since D-2171, and the
	// export wrote it on the size's row, so the sheet's round trip refused that row whole (`pack_on_size`).
	public function test_the_export_writes_a_pack_on_its_products_row_alone_and_not_a_sizes_leftover(): void {
		$this->packs->parents   = array( 32 => 31 );
		$this->packs->packs[32] = array(
			'wheels' => array( 24 ),
			'mixed'  => false,
		);
		self::assertSame(
			array(
				30 => 'WH-B, id:24',
				31 => 'WH-A',
			),
			$this->column->cells( 30, 31, 32 ),
			'the size takes its product\'s pack, which is on the product\'s row'
		);
		self::assertSame( array( array( 'holders', array( 30, 31, 32 ) ), array( 'held', array( 30, 31 ) ) ), array_slice( $this->packs->calls, 0, 2 ), 'the size\'s own pack is not read' );
		$this->packs->calls = array();
		$plain              = new PackColumn( new PackHoldersless( $this->packs ), $this->parts );
		self::assertSame( 'id:24', $plain->cells( 32 )[32], 'packs that tell no holders, as 1.8.0\'s: a size\'s row is its own' );
	}
}
