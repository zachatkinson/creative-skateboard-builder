<?php
/**
 * The export, a row for every product and variation.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Service\Csv;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\ImportScreenFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Spec, Admin, Import and export: specs as CSV, a row per part, keyed on the ID or the SKU; an import first shows
 * what it would change and any rows it can't read, and writes nothing until confirmed. Audit, Security: a capability
 * and a nonce on every action. Held here: the export, a row for every product and variation.
 */
final class ImportScreenExportTest extends IntegrationTestCase {

	use ImportScreenFixture;

	public function test_the_export_is_a_row_for_every_product_and_variation_with_what_each_holds(): void {
		$chart = $this->chart();
		$deck  = self::part( 'DK-7750', array( 'deck_width' => '7.7500' ) );
		$evil  = self::part( '=1+1', array(), '@SUM(A1)' );
		$trucks = new \WC_Product_Variable();
		$trucks->set_name( 'Stage 11' );
		$trucks->update_meta_data(
			Options::META_SPEC_TABLE,
			array(
				'table' => $chart,
				'size'  => '',
			)
		);
		$trucks->save();
		$size = new \WC_Product_Variation();
		$size->set_parent_id( $trucks->get_id() );
		$size->set_sku( 'TR-149' );
		$size->update_meta_data(
			Options::META_SPEC_TABLE,
			array(
				'table' => 0,
				'size'  => '149',
			)
		);
		$size->save();

		$this->signedInAs( 'shop_manager' );
		self::post( array( 'cbuild_action' => 'export' ) );
		$file = $this->screen()->download();
		self::assertIsString( $file );
		self::assertStringStartsWith( "\xEF\xBB\xBFid,sku,name,spec_table,spec_size,layer_image,deck_width,", $file );
		$rows = array();
		foreach ( array_slice( Csv::parse( substr( $file, 3 ) ), 1 ) as $row ) {
			$rows[ (int) $row[0] ] = array_combine( SpecSheet::columns(), $row );
		}
		self::assertSame( array( $deck->get_id(), $evil->get_id(), $trucks->get_id(), $size->get_id() ), array_keys( $rows ) );
		self::assertSame( 'DK-7750', $rows[ $deck->get_id() ]['sku'] );
		self::assertSame( 'Katie 7.75', $rows[ $deck->get_id() ]['name'] );
		self::assertSame( '7.7500', $rows[ $deck->get_id() ]['deck_width'] );
		self::assertSame( 'Independent', $rows[ $trucks->get_id() ]['spec_table'] );
		self::assertSame( '', $rows[ $trucks->get_id() ]['spec_size'] );
		self::assertSame( '', $rows[ $size->get_id() ]['spec_table'] );
		self::assertSame( '149', $rows[ $size->get_id() ]['spec_size'] );
		self::assertSame( 'TR-149', $rows[ $size->get_id() ]['sku'] );
		// Spec, Security: a cell that starts with =, +, - or @ is neutralised, so a spreadsheet can't run it.
		self::assertStringContainsString( $evil->get_id() . ",'=1+1,'@SUM(A1),", $file );

		// Read back, it changes nothing.
		[ $screen ] = $this->read( $file );
		self::assertStringContainsString( '0 parts would change.', self::drawn( $screen ) );
		self::assertStringContainsString( '4 rows are the same as the shop has now.', self::drawn( $screen ) );
		self::assertStringContainsString( '0 rows cannot be read', self::drawn( $screen ) );
		self::assertStringNotContainsString( 'value="confirm"', self::drawn( $screen ) );
	}
}
