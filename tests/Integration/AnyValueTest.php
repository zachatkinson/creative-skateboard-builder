<?php
/**
 * A variation set to "Any" of an attribute.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Port\AnyValues;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Service\AnyValueFindings;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Product_Attribute;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * The 1.9.0 audit's ALL-E3 (D-2377): WooCommerce's cart refuses a variation set to "Any" of an attribute unless the
 * shopper's value is posted with it (includes/class-wc-cart.php:1306-1325 at 11.3.1), and the builder asks no such
 * question, so the shop's facts say it is no part and the Catalogue check names it.
 */
final class AnyValueTest extends IntegrationTestCase {

	/**
	 * A deck sold in sizes, with one variation of each size and one set to any size.
	 *
	 * @return array{int, int, int} The product's, the 8.25's and the "Any" variation's IDs.
	 */
	private static function sizes(): array {
		$size = new WC_Product_Attribute();
		$size->set_name( 'Size' );
		$size->set_options( array( '8.0', '8.25' ) );
		$size->set_visible( true );
		$size->set_variation( true );
		$product = new WC_Product_Variable();
		$product->set_name( 'Deck ' . wp_generate_password( 4, false ) );
		$product->set_attributes( array( $size ) );
		$parent = $product->save();
		$made   = array();
		foreach ( array( '8.25', '' ) as $value ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $parent );
			$variation->set_regular_price( '60' );
			$variation->set_attributes( array( 'size' => $value ) );
			$made[] = $variation->save();
		}
		return array( $parent, $made[0], $made[1] );
	}

	public function test_a_variation_set_to_any_is_no_part_and_the_check_names_its_attribute(): void {
		[ $parent, $sized, $any ] = self::sizes();

		$this->service( SpecIndexer::class )->index( $sized, $any );
		$slots                        = KitDocuments::slots();
		$slots['slots'][1]['sources'] = array( 'products' => array( $parent ) );
		$kit                          = KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) )->get_id();
		$offered                      = array_map( static fn( Part $part ): int => $part->id, $this->service( Kits::class )->candidates( $kit, $slots['slots'][1]['key'] ) );
		self::assertSame( array( $sized ), $offered, 'a size of its own, and not any size' );

		$kept = $this->service( PartsKeptOut::class );
		self::assertInstanceOf( AnyValues::class, $kept );
		self::assertSame( array( $any => array( 'Size' ) ), $kept->takingAny( $parent, $sized, $any ) );

		$found = array_values( array_filter( $this->service( CatalogueCheck::class )->run(), static fn( CheckFinding $finding ): bool => AnyValueFindings::CODE === $finding->code ) );
		self::assertEquals( array( new CheckFinding( AnyValueFindings::CODE, $any, values: array( 'attributes' => 'Size' ) ) ), $found );
	}

	// What the rule rests on: WooCommerce's own cart, asked for the "Any" variation with no value, adds nothing.
	public function test_woocommerces_cart_refuses_the_any_variation_without_a_value(): void {
		[ $parent, $sized, $any ] = self::sizes();
		wc_load_cart();
		WC()->cart->empty_cart();
		self::assertNotFalse( WC()->cart->add_to_cart( $parent, 1, $sized ), 'a size of its own' );
		self::assertFalse( WC()->cart->add_to_cart( $parent, 1, $any ), 'any size, with no value' );
		wc_clear_notices();
		WC()->cart->empty_cart();
	}
}
