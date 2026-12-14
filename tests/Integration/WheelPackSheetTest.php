<?php
/**
 * The specs sheet's pack_wheels column: exported, imported, and a page of packs' queries.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Service\PackColumn;
use CreativeBranding\SkateboardBuilder\Service\PackWheels;
use CreativeBranding\SkateboardBuilder\Service\SpecExport;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\ExportCsv;

/**
 * M18's L2-3: the specs sheet's `pack_wheels` column reads and writes a mixed pack's wheels (D-1902), leaves a size's
 * leftover pack off, and an import page of packs costs under two queries a row (D-2010).
 */
final class WheelPackSheetTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\MakesWheelPacks;

	public function test_the_sheets_pack_wheels_column_lists_wheels_by_sku_or_id_and_the_export_writes_it(): void {
		$red  = self::product( 'Red', 'RED' );
		$blue = self::product( 'Blue' );
		$deck = self::product( 'Deck', 'DECK' );
		$pack = self::product( 'Pack', 'PACK' );
		self::kit( array( $red->get_id(), $blue->get_id(), $pack->get_id() ), array( $deck->get_id() ) );
		$pack->update_meta_data(
			PackMeta::KEY,
			array(
				'wheels' => array(),
				'mixed'  => true,
			)
		);
		$pack->save();
		$import = $this->service( SpecImport::class );

		self::assertSame( array(), $import->read( "sku,pack_wheels\nPACK,\"id:{$blue->get_id()}, RED\"\n", 'sku', '.', get_current_user_id() ) );
		$state = $import->state();
		self::assertNotNull( $state );
		$plan = $import->plan( $state, 0, 1 );
		self::assertSame( array(), $plan[0]['problems'] );
		self::assertSame(
			array(
				array(
					'key'  => 'pack_wheels',
					'from' => '',
					'to'   => 'id:' . $blue->get_id() . ', RED',
				),
			),
			$plan[0]['changes']
		);
		self::assertTrue( $import->confirm( $state->token, get_current_user_id() ) );
		$import->run();
		clean_post_cache( $pack->get_id() );
		self::assertSame(
			array(
				'wheels' => array( $blue->get_id(), $red->get_id() ),
				'mixed'  => true,
			),
			wc_get_product( $pack->get_id() )->get_meta( PackMeta::KEY, true ),
			'listed in order, the tick kept'
		);

		$export = $this->service( SpecExport::class );
		self::assertStringEndsWith( ',pack_wheels', trim( $export->header() ) );
		$rows = ExportCsv::rows( $export->text() );
		self::assertSame( 'id:' . $blue->get_id() . ', RED', end( $rows[ (string) $pack->get_id() ] ), 'the export writes what the import reads' );
		self::assertSame( '', end( $rows[ (string) $deck->get_id() ] ) );

		delete_option( Options::IMPORT );
		self::assertSame( array(), $import->read( "sku,pack_wheels\nPACK,\"DECK, NOPE, PACK\"\nRED,\n", 'sku' ) );
		$state = $import->state();
		self::assertNotNull( $state );
		$plan = $import->plan( $state, 0, 2 );
		self::assertSame(
			array(
				array(
					'key'  => 'pack_wheels',
					'code' => SpecImport::PART_MISSING,
					'text' => 'NOPE',
				),
				array(
					'key'  => 'pack_wheels',
					'code' => PackWheels::NOT_WHEEL,
					'text' => 'DECK',
				),
				array(
					'key'  => 'pack_wheels',
					'code' => PackWheels::ITSELF,
					'text' => 'PACK',
				),
			),
			$plan[0]['problems'],
			'a row the panel would refuse is refused whole'
		);
		self::assertSame( array(), $plan[1]['changes'], 'an empty cell leaves the pack as it is' );
		self::assertSame( 'DECK is not listed in the pack: it is not a published product that a kit\'s wheels slot takes. Choose a published wheel.', Sentences::rowProblem( PackWheels::NOT_WHEEL, 'DECK' ) );
	}

	// The 1.9.0 audit's ALL-A2-1: a size kept 1.8.0's pack of its own, which nothing reads since D-2171, and the
	// export wrote it on the size's row, so importing the sheet the export wrote refused that row whole.
	public function test_the_export_leaves_a_sizes_leftover_pack_off_and_its_sheet_imports_with_no_problem(): void {
		$red     = self::product( 'Red', 'RED' );
		$blue    = self::product( 'Blue', 'BLUE' );
		$product = new \WC_Product_Variable();
		$product->set_name( 'Pack in sizes' );
		$product->set_sku( 'SIZES' );
		$product->update_meta_data(
			PackMeta::KEY,
			array(
				'wheels' => array( $red->get_id(), $blue->get_id() ),
				'mixed'  => false,
			)
		);
		$parent = $product->save();
		$size   = new \WC_Product_Variation();
		$size->set_parent_id( $parent );
		$size->set_regular_price( '40' );
		$size->set_sku( 'SIZES-52' );
		// As 1.8.0 left it: a pack saved on the size itself.
		$size->update_meta_data(
			PackMeta::KEY,
			array(
				'wheels' => array( $blue->get_id() ),
				'mixed'  => false,
			)
		);
		$id = $size->save();
		self::kit( array( $red->get_id(), $blue->get_id(), $id ) );

		$text = $this->service( SpecExport::class )->text();
		$rows = ExportCsv::rows( $text );
		self::assertSame( '', end( $rows[ (string) $id ] ), 'the size\'s leftover pack is not written' );
		self::assertSame( 'RED, BLUE', end( $rows[ (string) $parent ] ), 'the product\'s pack is' );

		$import = $this->service( SpecImport::class );
		self::assertSame( array(), $import->read( $text, 'id', '.', get_current_user_id() ) );
		$state = $import->state();
		self::assertNotNull( $state );
		foreach ( $import->plan( $state, 0, 100 ) as $row ) {
			self::assertSame( array(), $row['problems'], 'the sheet the export wrote imports whole' );
		}
	}

	// The auditor's M18 finding (D-2010): the import's page read each pack, each wheel and each wheel's slots in turn,
	// some eight queries a row. The products a page names are loaded together and their slots asked at once, so a
	// row's four wheels cost nothing more; what is left a row is WooCommerce's own read of the pack's meta and a share
	// of the SKUs' pages, under two queries.
	public function test_an_import_page_of_100_packs_of_four_wheels_costs_under_two_queries_a_row_more_than_10(): void {
		$wheels = array();
		$packs  = array();
		$cells  = array();
		for ( $row = 0; $row < 100; $row++ ) {
			$packs[ $row ] = self::product( 'Pack ' . $row, 'PACK-' . $row )->get_id();
			$four          = array();
			for ( $n = 0; $n < 4; $n++ ) {
				$four[]   = 'W-' . $row . '-' . $n;
				$wheels[] = self::product( 'Wheel ' . $row . '-' . $n, 'W-' . $row . '-' . $n )->get_id();
			}
			$cells[ $row ] = implode( ', ', $four );
		}
		self::kit( $wheels );
		$column = $this->service( PackColumn::class );
		$asked  = static function ( int $rows ) use ( $column, $packs, $cells ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			$page   = $column->page( array_slice( $packs, 0, $rows ), array_slice( $cells, 0, $rows ) );
			$count  = $wpdb->num_queries - $before;
			self::assertCount( 4, $page->asked( $cells[ $rows - 1 ], $packs[ $rows - 1 ] )[0] ?? array(), 'the last row lists its four' );
			return $count;
		};
		$ten     = $asked( 10 );
		$hundred = $asked( 100 );
		self::assertLessThanOrEqual( $ten + 2 * 90, $hundred, "10 rows asked {$ten} queries, 100 asked {$hundred}" );
	}
}
