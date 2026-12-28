<?php
/**
 * The Spec tables list as the admin kit's table.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartTable;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S6-1 (D-1826): the list of charts is described with `Table::of()`, as every other list in the
 * admin, and drawn by the kit; its Delete asks first and posts the page's own form, and an empty list offers to add one.
 */
final class ChartTableTest extends TestCase {

	/**
	 * A chart's row, as ChartList gives it.
	 *
	 * @return array<string, mixed>
	 */
	private static function independent(): array {
		return array(
			'id'       => 7,
			'name'     => 'Independent',
			'sizes'    => 2,
			'parts'    => 3,
			'read_on'  => '2026-11-12',
			'read'     => 'November 12, 2026',
			'url'      => '/wp-admin/admin.php?page=cbuild&table=7',
			'delete'   => '/wp-admin/admin.php?page=cbuild&table=7&delete=1',
			'question' => 'Delete the chart Independent?',
			'lose'     => '3 parts name this chart and will lose its figures.',
		);
	}

	public function test_each_chart_is_a_row_whose_maker_opens_it_with_its_counts_its_day_and_what_delete_asks(): void {
		$described = ChartTable::of( array( self::independent() ) )->toArray();
		self::assertSame( 'cbuild-charts', $described['id'] );
		self::assertSame( array( 'maker', 'sizes', 'parts', 'read' ), array_column( (array) $described['columns'], 'id' ) );
		self::assertSame(
			array(
				array(
					'id'       => '7',
					'maker'    => 'Independent',
					'sizes'    => '2',
					'parts'    => '3',
					'read'     => 'November 12, 2026',
					'url'      => '/wp-admin/admin.php?page=cbuild&table=7',
					'sort-read' => '2026-11-12',
					'question' => 'Delete the chart Independent?',
					'said'     => '3 parts name this chart and will lose its figures.',
				),
			),
			$described['rows']
		);
		$columns = array_column( (array) $described['columns'], null, 'id' );
		self::assertSame( 'url', $columns['maker']['link'] ?? null );
		self::assertSame( 'integer', $columns['sizes']['type'] ?? null );
		self::assertSame( 'integer', $columns['parts']['type'] ?? null );
		self::assertSame( 'Parts', $columns['parts']['short'] ?? null, 'Parts using it, headed short (D-1000)' );
		self::assertSame( 'sort-read', $columns['read']['sortBy'] ?? null, 'Read on sorts by the day as kept, not its words (D-1826)' );
		self::assertSame( array( 'title' => 'maker' ), $described['titled'] ?? null );
		self::assertSame( 'cbuild-chart-delete', $described['asks']['form'] ?? null );
		self::assertSame( 'cbuild_table', $described['asks']['field'] ?? null );
		self::assertSame(
			array(
				'label'   => 'Delete',
				'gone'    => 'A deleted chart cannot be brought back.',
				'confirm' => 'Delete the chart',
				'keep'    => 'Keep it',
			),
			$described['asks']['words'] ?? null
		);
		self::assertTrue( $columns['maker']['search'] ?? null, 'searched by maker' );
		self::assertSame( 'Search by maker', $described['search'] ?? null );
		self::assertSame(
			array(
				'title'   => 'maker',
				'columns' => array( 'parts' ),
			),
			$described['narrow'] ?? null,
			"a phone's width shows the maker and the parts"
		);
		self::assertSame( 'cbuild-charts', $described['kept'] ?? null );
	}

	public function test_an_empty_list_says_what_a_chart_is_for_and_offers_to_add_one_with_the_headers_link(): void {
		$described = ChartTable::of( array() )->toArray();
		self::assertSame( array(), $described['rows'] );
		self::assertSame( 'There are no charts yet. A chart gives trucks their axle width and deck range by size, so they are checked against each deck.', $described['empty'] ?? null );
		self::assertSame(
			array(
				'label' => 'Add a chart',
				'link'  => '#cbuild-add',
			),
			$described['offer'] ?? null
		);
	}

	// D-1611: a request that began on 1.6.0 gives the template its rows without the day the site writes.
	public function test_a_row_from_the_previous_release_shows_the_day_as_kept(): void {
		$row = self::independent();
		unset( $row['read'] );
		self::assertSame( '2026-11-12', ChartTable::of( array( $row ) )->toArray()['rows'][0]['read'] ?? null );
		$bare = ChartTable::of( array( array( 'id' => 8 ) ) )->toArray()['rows'][0] ?? array();
		self::assertSame( '', $bare['read'] ?? null );
		self::assertSame( '0', $bare['sizes'] ?? null, 'a row given no count counts none' );
		self::assertSame( '0', $bare['parts'] ?? null );
	}

	// The 1.14.0 rotation read's ROT-A-201: each chart's Edit button is named by its maker for a screen reader, as the
	// Catalogue check's Fix is by its part (D-792), so a list of them no longer reads "Edit" over and over. The kit's
	// `nameButtons()` fills the name in each row; the browser test reads it as drawn.
	public function test_each_charts_edit_button_is_named_by_its_maker(): void {
		self::assertSame(
			array(
				'column' => 'maker',
				'label'  => 'Edit',
				'named'  => 'Edit %s',
			),
			ChartTable::of( array( self::independent() ) )->toArray()['opens'] ?? null
		);
	}
}
