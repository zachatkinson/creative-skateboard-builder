<?php
/**
 * A mixed pack sold in sizes: the product's pack, taken by each size.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\PackOnSize;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

/**
 * #256 (the 1.8.0 review's F2, D-2171): a mixed pack sold in sizes keeps its pack on the product, and each size takes
 * it.
 */
final class WheelPackSizesTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\MakesWheelPacks;

	// #256 (the 1.8.0 review's F2, D-2171): a mixed pack sold in sizes keeps its pack on the product, as its card does
	// (D-1901), and each size takes it, as it takes the product's photo (D-2060). The check asks the sizes a kit offers,
	// as the 3D view draws them, and names the kit and slot that offer them; a sheet's pack_wheels on a size's row is
	// refused, so no pack is written on a size.
	public function test_a_pack_sold_in_sizes_is_the_products_and_each_size_takes_it(): void {
		$faced = array();
		foreach ( array( 'Red', 'Blue', 'Green', 'Gold' ) as $name ) {
			$faced[ $name ] = self::product( $name . ' wheel', strtoupper( $name ) );
			$faced[ $name ]->set_image_id( LayerFiles::wheel() );
			$faced[ $name ]->save();
		}
		$plain  = self::product( 'Wheel with no photo', 'PLAIN' );
		$sizes  = array();
		$packed = array();
		foreach ( array( 'Faced', 'Plain' ) as $kind ) {
			$product = new \WC_Product_Variable();
			$product->set_name( $kind . ' pack in sizes' );
			$product->set_sku( strtoupper( $kind ) . '-SIZES' );
			$product->set_image_id( LayerFiles::wheel() );
			$product->update_meta_data(
				PackMeta::KEY,
				array(
					'wheels' => 'Faced' === $kind ? array_map( static fn( \WC_Product $wheel ): int => $wheel->get_id(), array_values( $faced ) ) : array( $faced['Red']->get_id(), $plain->get_id() ),
					'mixed'  => false,
				)
			);
			$packed[ $kind ] = $product->save();
			foreach ( array( '52', '54' ) as $size ) {
				$variation = new \WC_Product_Variation();
				$variation->set_parent_id( $packed[ $kind ] );
				$variation->set_regular_price( '40' );
				$variation->set_sku( strtoupper( $kind ) . '-' . $size );
				$sizes[ $kind ][] = $variation->save();
			}
		}
		$kit = self::kit( array( ...array_map( static fn( \WC_Product $wheel ): int => $wheel->get_id(), array_values( $faced ) ), $plain->get_id(), ...$sizes['Faced'], ...$sizes['Plain'] ) );

		$faces = $this->service( WheelPackFaces::class );
		self::assertCount( 4, $faces->faces( $sizes['Faced'][1] ), 'the 54 mm size takes its product\'s pack' );
		self::assertSame( array(), $faces->faces( $sizes['Plain'][0] ), 'one wheel with no face: the list is passed over' );

		$found = array_values( array_filter( $this->service( CatalogueCheck::class )->run(), static fn( CheckFinding $finding ): bool => PackFaces::FALLS_BACK === $finding->code ) );
		self::assertSame(
			array( array( $packed['Plain'], $kit, 'wheels' ) ),
			array_map( static fn( CheckFinding $finding ): array => array( $finding->part, $finding->kit, $finding->slot ), $found ),
			'the product whose sizes the 3D view draws plain, named once with the kit and slot that offer them'
		);

		$import = $this->service( SpecImport::class );
		self::assertSame( array(), $import->read( "sku,pack_wheels\nFACED-52,\"RED, BLUE\"\nFACED-SIZES,\"RED, BLUE\"\n", 'sku', '.', get_current_user_id() ) );
		$state = $import->state();
		self::assertNotNull( $state );
		$plan = $import->plan( $state, 0, 2 );
		self::assertSame(
			array(
				array(
					'key'  => 'pack_wheels',
					'code' => PackOnSize::CODE,
					'text' => 'FACED-SIZES',
				),
			),
			$plan[0]['problems'],
			'a size\'s row names the product\'s row, where the pack goes'
		);
		self::assertSame( array(), $plan[1]['problems'], 'the product\'s row is read' );
		self::assertSame( 'A pack is listed on its product\'s row, not on a size\'s. Put these wheels on the row of FACED-SIZES.', Sentences::rowProblem( PackOnSize::CODE, 'FACED-SIZES' ) );
		self::assertTrue( $import->confirm( $state->token, get_current_user_id() ) );
		$import->run();
		clean_post_cache( $sizes['Faced'][0] );
		self::assertSame( '', wc_get_product( $sizes['Faced'][0] )->get_meta( PackMeta::KEY, true ), 'no pack is written on a size' );
	}
}
