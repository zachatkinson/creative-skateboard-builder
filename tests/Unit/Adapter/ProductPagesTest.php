<?php
/**
 * The one product query the catalogue and the specs sheet page the shop with.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\ProductPages;
use CreativeBranding\SkateboardBuilder\Adapter\Products;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartCatalogue;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartSpecs;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S4-10: `WooPartCatalogue::page()` and `WooPartSpecs::page()` each wrote the query, so a fix to one
 * (the statuses listed, say) missed the other. They ask one query, and differ only on the variable type (D-076,
 * D-1820): the catalogue leaves it out, the specs sheet keeps it.
 */
final class ProductPagesTest extends TestCase {

	protected function setUp(): void {
		// The shim notes every wc_get_products() call, so a test that ran earlier may have left its own (seed 1797250160).
		$GLOBALS['cbuild_test_product_queries'] = array();
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_product_queries'], $GLOBALS['cbuild_test_product_ids'] );
	}

	/**
	 * The arguments each page() asked WooCommerce with.
	 *
	 * @return array{catalogue: array<string, mixed>, specs: array<string, mixed>}
	 */
	private static function asked(): array {
		$GLOBALS['cbuild_test_product_ids'] = array( 3, '5' );
		self::assertSame( array( 3, 5 ), ( new WooPartCatalogue() )->page( 2, 40 ) );
		self::assertSame( array( 3, 5 ), ( new WooPartSpecs( new Products() ) )->page( 2, 40 ) );
		$queries = $GLOBALS['cbuild_test_product_queries'];
		self::assertCount( 2, $queries );
		return array(
			'catalogue' => $queries[0],
			'specs'     => $queries[1],
		);
	}

	public function test_the_catalogue_and_the_specs_sheet_ask_one_query_but_for_the_variable_type(): void {
		$asked = self::asked();
		self::assertSame( array( 'simple', 'grouped', 'external', 'variable', 'cbuild_kit', 'variation' ), $asked['specs']['type'] );
		self::assertSame( array( 'simple', 'grouped', 'external', 'cbuild_kit', 'variation' ), $asked['catalogue']['type'] );
		unset( $asked['specs']['type'], $asked['catalogue']['type'] );
		self::assertSame( $asked['specs'], $asked['catalogue'] );
		self::assertSame(
			array(
				'status'  => array( 'publish', 'draft', 'private', 'trash' ),
				'limit'   => 40,
				'page'    => 2,
				'orderby' => 'ID',
				'order'   => 'ASC',
				'return'  => 'ids',
			),
			$asked['specs']
		);
	}

	public function test_a_batch_loads_every_type_and_variations_with_the_variable_type_kept_or_not(): void {
		self::assertSame( array( 'simple', 'grouped', 'external', 'variable', 'cbuild_kit', 'variation' ), ProductPages::types( true ) );
		self::assertSame( array( 'simple', 'grouped', 'external', 'cbuild_kit', 'variation' ), ProductPages::types( false ), 'a list, numbered from 0' );
	}

	public function test_the_query_is_written_once(): void {
		// Every file of src/, read by SourceCode, where a hand list of three was (the 1.11.0 release audit's ALL-K2-26).
		self::assertSame( array( 'Adapter/ProductPages.php' ), SourceCode::matching( '/\bwc_get_product_types\s*\(/' ), 'a class lists the product types itself' );
	}
}
