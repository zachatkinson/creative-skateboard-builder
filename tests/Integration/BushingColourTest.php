<?php
/**
 * The bushing colour spec, in the specs sheet and on Part specs.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecError;
use CreativeBranding\SkateboardBuilder\Service\SpecExport;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * M18's plan, the public API (D-2011): `bushing_colour` is a column of the specs sheet, after the specs the rules read
 * and before `pack_wheels`. The import reads a colour whatever its case and stores it as the spec's value, refuses one
 * it is not, and a blank cell removes it; the export writes what the import reads.
 */
final class BushingColourTest extends IntegrationTestCase {

	public function tear_down(): void {
		delete_option( Options::IMPORT );
		parent::tear_down();
	}

	/**
	 * A published truck with a SKU and these specs.
	 *
	 * @param string                $sku   Its SKU.
	 * @param array<string, string> $specs Its specs.
	 */
	private static function truck( string $sku, array $specs = array() ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Truck ' . $sku );
		$product->set_regular_price( '50' );
		$product->set_sku( $sku );
		$product->set_status( 'publish' );
		$product->update_meta_data( Options::META_SPECS, $specs );
		$product->save();
		return $product;
	}

	/**
	 * The specs a product holds, read fresh.
	 *
	 * @param int $id The product.
	 * @return array<string, string>
	 */
	private static function held( int $id ): array {
		clean_post_cache( $id );
		return (array) wc_get_product( $id )->get_meta( Options::META_SPECS, true );
	}

	public function test_the_sheets_bushing_colour_column_is_read_checked_and_written(): void {
		KitFactory::kit( 'Complete' );
		$red   = self::truck( 'RED', array( 'axle_width' => '8.0000' ) );
		$teal  = self::truck( 'TEAL', array( 'bushing_colour' => 'black' ) );
		$clear = self::truck( 'CLEAR', array( 'bushing_colour' => 'white' ) );
		self::assertContains( 'bushing_colour', SpecSheet::columns() );
		self::assertSame( array( 'wheel_width', 'bushing_colour', 'pack_wheels' ), array_slice( SpecSheet::columns(), -3 ), 'after the specs the rules read, before the pack' );

		$import = $this->service( SpecImport::class );
		self::assertSame( array(), $import->read( "sku,bushing_colour\nRED, Red \nTEAL,teal\nCLEAR,\n", 'sku', '.', get_current_user_id() ) );
		$state = $import->state();
		self::assertNotNull( $state );
		$plan = $import->plan( $state, 0, 3 );
		self::assertSame( array(), $plan[0]['problems'] );
		self::assertSame( array( 'axle_width' => '8.0000', 'bushing_colour' => 'red' ), $plan[0]['fields'], 'read whatever its case, stored as the spec\'s value' );
		self::assertSame(
			array(
				array(
					'key'  => 'bushing_colour',
					'code' => SpecError::UnknownChoice->value,
					'text' => 'teal',
				),
			),
			$plan[1]['problems'],
			'a colour it is not is refused'
		);
		self::assertSame( array(), $plan[2]['fields'], 'a blank cell removes it' );
		self::assertTrue( $import->confirm( $state->token, get_current_user_id() ) );
		$import->run();
		self::assertSame( 'red', self::held( $red->get_id() )['bushing_colour'] ?? null );
		self::assertSame( 'black', self::held( $teal->get_id() )['bushing_colour'] ?? null, 'the refused row left as it was' );
		self::assertArrayNotHasKey( 'bushing_colour', self::held( $clear->get_id() ) );

		$export = $this->service( SpecExport::class );
		$header = str_getcsv( trim( $export->header() ), ',', '"', '' );
		$at     = array_search( 'bushing_colour', $header, true );
		self::assertIsInt( $at );
		$rows = array();
		foreach ( array_slice( explode( "\n", trim( $export->text() ) ), 1 ) as $line ) {
			$cells             = str_getcsv( $line, ',', '"', '' );
			$rows[ $cells[0] ] = $cells;
		}
		self::assertSame( 'red', $rows[ (string) $red->get_id() ][ $at ], 'the export writes what the import reads' );
		self::assertSame( '', $rows[ (string) $clear->get_id() ][ $at ] );
	}
}
