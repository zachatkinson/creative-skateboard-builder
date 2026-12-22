<?php
/**
 * WooCommerce's global product attributes, for an integration test.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * A global attribute with its terms, registered for one test alone (the 1.13.0 audit's T4-1).
 */
trait GlobalAttributes {

	/**
	 * A global product attribute with these terms, its `pa_` taxonomy registered for this test alone through
	 * `registerTaxonomy()`: one helper where four tests each made their own and left the taxonomy registered for every
	 * later test (the whole-tests read's T4-1). The attribute's row and the terms go back with the test's transaction.
	 *
	 * @param string $slug     The attribute's slug, without `pa_`; its name is the slug, capitalised.
	 * @param string ...$names The terms' names.
	 * @return list<int> The terms' IDs, in the order named.
	 */
	protected function globalAttribute( string $slug, string ...$names ): array {
		$taxonomy = 'pa_' . $slug;
		// WooCommerce refuses a slug whose taxonomy is registered, so a taxonomy left without its row goes first.
		if ( 0 === wc_attribute_taxonomy_id_by_name( $taxonomy ) ) {
			unregister_taxonomy( $taxonomy );
			self::assertIsInt( wc_create_attribute( array( 'name' => ucfirst( $slug ), 'slug' => $slug ) ) );
		}
		if ( ! taxonomy_exists( $taxonomy ) ) {
			$this->registerTaxonomy( $taxonomy, array( 'product' ) );
		}
		$ids = array();
		foreach ( $names as $name ) {
			$term = term_exists( $name, $taxonomy ) ?: wp_insert_term( $name, $taxonomy );
			self::assertIsArray( $term, $taxonomy . ': ' . $name );
			$ids[] = (int) $term['term_id'];
		}
		return $ids;
	}

	/**
	 * A product's attribute on a global attribute's taxonomy, shown on the product.
	 *
	 * @param string    $taxonomy  The taxonomy, `pa_` and the slug.
	 * @param list<int> $terms     The terms.
	 * @param bool      $variation Whether the product varies by it.
	 */
	protected static function heldAttribute( string $taxonomy, array $terms, bool $variation ): \WC_Product_Attribute {
		$attribute = new \WC_Product_Attribute();
		$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
		$attribute->set_name( $taxonomy );
		$attribute->set_options( $terms );
		$attribute->set_visible( true );
		$attribute->set_variation( $variation );
		return $attribute;
	}
}
