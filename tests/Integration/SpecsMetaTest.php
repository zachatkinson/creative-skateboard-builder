<?php
/**
 * A part's specs, as every writer puts them on it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\SpecsMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Product_Simple;

/**
 * D-1114: the specs import's adapter and the Part specs panel wrote a part's kept specs and its spec table with the
 * same twelve lines (D-1180). One writer puts them now, each deleted where the part keeps none.
 */
final class SpecsMetaTest extends IntegrationTestCase {

	public function test_a_parts_kept_specs_and_its_table_are_put_on_it_and_deleted_when_it_keeps_none(): void {
		$product = new WC_Product_Simple();
		$product->set_name( 'Deck' );
		SpecsMeta::put( $product, StoredSpecs::kept( array( 'width' => '8.25' ), 12, '8.25' ) );
		$product->save();
		$read = wc_get_product( $product->get_id() );
		self::assertNotFalse( $read );
		self::assertSame( array( 'width' => '8.25' ), $read->get_meta( Options::META_SPECS, true ) );
		self::assertSame(
			array(
				'table' => 12,
				'size'  => '8.25',
			),
			$read->get_meta( Options::META_SPEC_TABLE, true )
		);

		SpecsMeta::put( $read, StoredSpecs::kept( array(), 0, '' ) );
		$read->save();
		$gone = wc_get_product( $product->get_id() );
		self::assertNotFalse( $gone );
		self::assertSame( '', $gone->get_meta( Options::META_SPECS, true ) );
		self::assertSame( '', $gone->get_meta( Options::META_SPEC_TABLE, true ) );
	}
}
