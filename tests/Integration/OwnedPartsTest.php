<?php
/**
 * Parts with their owners, and the owned layer images read together.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\OwnedParts;
use CreativeBranding\SkateboardBuilder\Adapter\Products;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartLayers;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S4-10 (D-1828): the readers that take a part's own value, else its variable product's, start from
 * OwnedParts, and WooPartLayers reads its parts together through Products and the layer image through PartMeta.
 */
final class OwnedPartsTest extends IntegrationTestCase {

	/**
	 * A variable product with a layer image, one variation of it, and a simple product.
	 *
	 * @return array{0: int, 1: int, 2: int}
	 */
	private static function parts(): array {
		$variable = new \WC_Product_Variable();
		$variable->set_name( 'Wheels' );
		$variable->update_meta_data( Options::META_LAYER, '41' );
		$variable->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $variable->get_id() );
		$variation->save();
		$simple = new \WC_Product_Simple();
		$simple->set_name( 'Deck' );
		$simple->update_meta_data( Options::META_LAYER, '-3' );
		$simple->save();
		return array( $variable->get_id(), $variation->get_id(), $simple->get_id() );
	}

	public function test_a_variation_has_its_product_as_owner_and_a_product_none(): void {
		[ $variable, $variation, $simple ] = self::parts();
		$products                          = new Products();
		$owned                             = OwnedParts::of( $products, $products->load( $variation, $simple, $variable ) );
		$ids = array_keys( $owned );
		sort( $ids );
		$all = array( $variable, $variation, $simple );
		sort( $all );
		self::assertSame( $all, $ids );
		self::assertSame( $variation, $owned[ $variation ][0]->get_id() );
		self::assertSame( $variable, $owned[ $variation ][1]?->get_id() );
		self::assertNull( $owned[ $simple ][1], 'a product owns itself, so it has no owner' );
		self::assertNull( $owned[ $variable ][1] );
		self::assertSame( array(), OwnedParts::of( $products, array() ) );
	}

	public function test_the_parts_meta_and_their_owners_are_primed_together_where_asked(): void {
		[ $variable, $variation, $simple ] = self::parts();
		$primed                            = new class() implements ProductMeta {
			/**
			 * What each call primed.
			 *
			 * @var list<list<int>>
			 */
			public array $asked = array();

			public function prime( int ...$products ): void {
				$this->asked[] = $products;
			}

			public function primeWithParents( int ...$products ): void {
				$this->asked[] = $products;
			}
		};
		$products = new Products();
		OwnedParts::of( $products, $products->load( $variation, $simple ), $primed );
		self::assertCount( 1, $primed->asked );
		$asked = $primed->asked[0];
		sort( $asked );
		$all = array( $variable, $variation, $simple );
		sort( $all );
		self::assertSame( $all, $asked, 'the parts and the variation\'s product, in one call' );
	}

	public function test_each_parts_own_layer_image_is_read_together_by_the_one_rule(): void {
		[ $variable, $variation, $simple ] = self::parts();
		$owned                             = ( new WooPartLayers() )->owned( $simple, $variation, 999999, $variable );
		self::assertSame(
			array(
				$simple    => array(
					'own'       => 0,
					'variation' => false,
				),
				$variation => array(
					'own'       => 0,
					'variation' => true,
				),
				$variable  => array(
					'own'       => 41,
					'variation' => false,
				),
			),
			$owned,
			'a stored number below one is no image, a variation\'s own is not its product\'s, and an ID that is no product is left out, in the order asked'
		);
	}
}
