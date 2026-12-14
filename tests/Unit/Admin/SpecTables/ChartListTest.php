<?php
/**
 * The Maker's charts screen's list.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartList;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): each chart with its sizes, the parts that name it, the last day a row was read in the site's
 * format, its two addresses and what deleting it would lose.
 */
final class ChartListTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_options'] );
	}

	public function test_each_chart_says_its_sizes_parts_last_reading_and_addresses(): void {
		$GLOBALS['cbuild_test_options']['date_format'] = 'j F Y';
		$table = SpecTable::read(
			array(
				array(
					'size'    => '8',
					'read_on' => '2026-01-02',
				),
				array(
					'size'    => '9',
					'read_on' => '2026-03-04',
				),
				array( 'size' => '10' ),
			)
		);
		$list  = new ChartList(
			array(
				4 => array(
					'name'  => 'Acme',
					'table' => $table,
				),
				7 => array(
					'name'  => 'Zed',
					'table' => SpecTable::read( array() ),
				),
			),
			array( 4 => 2 ),
			'admin.php?page=cbuild-charts'
		);
		self::assertSame(
			array(
				array(
					'id'       => 4,
					'name'     => 'Acme',
					'sizes'    => 3,
					'parts'    => 2,
					'read_on'  => '2026-03-04',
					'read'     => '4 March 2026',
					'url'      => 'admin.php?page=cbuild-charts&table=4',
					'delete'   => 'admin.php?page=cbuild-charts&table=4&delete=1',
					'question' => 'Delete the chart Acme?',
					'lose'     => '2 parts name this chart and will lose its figures.',
				),
				array(
					'id'       => 7,
					'name'     => 'Zed',
					'sizes'    => 0,
					'parts'    => 0,
					'read_on'  => '',
					'read'     => '',
					'url'      => 'admin.php?page=cbuild-charts&table=7',
					'delete'   => 'admin.php?page=cbuild-charts&table=7&delete=1',
					'question' => 'Delete the chart Zed?',
					'lose'     => 'No part names this chart.',
				),
			),
			$list->charts()
		);
	}

	public function test_with_the_parts_not_counted_nothing_is_said_of_losing_them(): void {
		$charts = ( new ChartList(
			array(
				4 => array(
					'name'  => 'Acme',
					'table' => SpecTable::read( array( array( 'size' => '8' ) ) ),
				),
			),
			null,
			'p'
		) )->charts();
		self::assertSame( array( 0, '' ), array( $charts[0]['parts'], $charts[0]['lose'] ) );
	}

	public function test_losing_counts_the_parts_in_words(): void {
		self::assertSame( 'No part names this chart.', ChartList::losing( 0 ) );
		self::assertSame( '1 part names this chart and will lose its figures.', ChartList::losing( 1 ) );
		self::assertSame( '1,200 parts name this chart and will lose its figures.', ChartList::losing( 1200 ) );
	}

	public function test_a_reading_day_that_is_no_calendar_day_is_not_said(): void {
		$charts = ( new ChartList(
			array(
				4 => array(
					'name'  => 'Acme',
					'table' => SpecTable::read(
						array(
							array(
								'size'    => '8',
								'read_on' => '2026-02-30',
							),
						)
					),
				),
			),
			null,
			'p'
		) )->charts();
		// From 1.10.0 the row itself reads such a day as not said (ALL-B-8, D-2984), so the field is empty too.
		self::assertSame( array( '', '' ), array( $charts[0]['read_on'], $charts[0]['read'] ) );
	}

	public function test_the_day_is_read_in_the_sites_zone_and_said_in_the_sites_format(): void {
		// West of UTC, so a day read at UTC's midnight is the day before here (the 1.11.0 release audit's ALL-K3-4).
		$GLOBALS['cbuild_test_timezone']               = 'Pacific/Pago_Pago';
		$GLOBALS['cbuild_test_options']['date_format'] = 'Y-m-d';
		try {
			$charts = ( new ChartList(
				array(
					4 => array(
						'name'  => 'Acme',
						'table' => SpecTable::read(
							array(
								array(
									'size'    => '8',
									'read_on' => '2026-03-04',
								),
							)
						),
					),
				),
				null,
				'p'
			) )->charts();
		} finally {
			unset( $GLOBALS['cbuild_test_timezone'] );
		}
		self::assertSame( '2026-03-04', $charts[0]['read'], 'the site\'s midnight, not UTC\'s' );
	}
}
