<?php
/**
 * What the Part specs panel's tests share: the hooks with a panel of the test's own, the panel and a variation's fields
 * as drawn, the products they draw, the trucks' kit, and the controls a browser would send.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecsHooks;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use WC_Product;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * For an IntegrationTestCase. `hooks()` makes a new panel each call; a test whose panel must keep what it read for the
 * length of a request keeps the first, over `freshHooks()`.
 */
trait PartSpecsPanels {

	/**
	 * What `keptHooks()` keeps.
	 */
	private ?PartSpecsHooks $keptHooks = null;

	/**
	 * The hooks with a panel of this test's own.
	 *
	 * @param bool $packs Whether the panel draws a wheel product's mixed pack card too.
	 */
	private function freshHooks( bool $packs = false ): PartSpecsHooks {
		$panel = ( new PartSpecsPanel( $this->service( SpecWriter::class ), $this->service( SpecIndexer::class ), $this->service( SpecTables::class ), $this->service( Kits::class ) ) )->withImages( $this->service( LayerImages::class ) );
		if ( $packs ) {
			$panel = $panel->withPacks( $this->service( WheelPacks::class ) );
		}
		return new PartSpecsHooks( static fn(): PartSpecsPanel => $panel );
	}

	/**
	 * The hooks the panel is drawn and sent through.
	 */
	private function hooks(): PartSpecsHooks {
		return $this->freshHooks();
	}

	/**
	 * The hooks the panel is drawn and sent through, one set for the whole test: a panel keeps the charts it read for
	 * the length of a request, so a test that reads its panel as one request does overrides `hooks()` with this
	 * (TINT-18, where two tests each wrote it out).
	 */
	private function keptHooks(): PartSpecsHooks {
		$this->keptHooks ??= $this->freshHooks();
		return $this->keptHooks;
	}

	/**
	 * The tab's panel as drawn for this product.
	 *
	 * @param WC_Product $product The product on the screen.
	 */
	private function panel( WC_Product $product ): string {
		$GLOBALS['product_object'] = wc_get_product( $product->get_id() );
		ob_start();
		$this->hooks()->product();
		return (string) ob_get_clean();
	}

	/**
	 * A variation's fields as drawn.
	 *
	 * @param WC_Product $variation The variation.
	 * @param int        $loop      Its row number.
	 */
	private function fields( WC_Product $variation, int $loop = 0 ): string {
		ob_start();
		$this->hooks()->variation( $loop, array(), get_post( $variation->get_id() ) );
		return (string) ob_get_clean();
	}

	/**
	 * A simple product with these fields of its own.
	 *
	 * @param array<string, string> $fields The fields.
	 * @param string                $sku    Its SKU, or none.
	 * @param string                $name   Its name.
	 */
	private static function simple( array $fields = array(), string $sku = '', string $name = 'Part' ): WC_Product_Simple {
		$product = new WC_Product_Simple();
		$product->set_name( $name );
		if ( '' !== $sku ) {
			$product->set_sku( $sku );
		}
		$product->set_regular_price( '10' );
		if ( array() !== $fields ) {
			$product->update_meta_data( Options::META_SPECS, $fields );
		}
		$product->save();
		return $product;
	}

	/**
	 * A variable product and one variation of it.
	 *
	 * @param array<string, string> $fields The parent's own fields.
	 * @return array{0: WC_Product_Variable, 1: WC_Product_Variation}
	 */
	private static function variable( array $fields = array() ): array {
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Trucks' );
		if ( array() !== $fields ) {
			$parent->update_meta_data( Options::META_SPECS, $fields );
		}
		$parent->save();
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_regular_price( '30' );
		$variation->save();
		return array( $parent, $variation );
	}

	/**
	 * A product category named Trucks.
	 */
	private static function trucksCategory(): int {
		return self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Trucks',
			)
		);
	}

	/**
	 * A kit whose trucks slot takes the Trucks category, and the category.
	 */
	private static function trucks(): int {
		$trucks                       = self::trucksCategory();
		$slots                        = KitDocuments::slots();
		$slots['slots'][1]['sources'] = array( 'categories' => array( $trucks ) );
		KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) );
		return $trucks;
	}

	/**
	 * The names of the controls a browser would send: those not disabled, and no box that is not ticked (1.2.0, #116).
	 *
	 * @param string $html     The markup.
	 * @param string $controls The elements read, as a pattern's alternatives.
	 * @return list<string>
	 */
	private static function sent( string $html, string $controls = 'input|select|textarea' ): array {
		preg_match_all( '#<(?:' . $controls . ')\b[^>]*>#s', $html, $found );
		$names = array();
		foreach ( $found[0] as $control ) {
			$unticked = 1 === preg_match( '#\stype="checkbox"#', $control ) && 1 !== preg_match( '#\schecked=#', $control );
			if ( 1 === preg_match( '#\sname="([^"]+)"#', $control, $name ) && 1 !== preg_match( '#\sdisabled\b#', $control ) && ! $unticked ) {
				$names[] = $name[1];
			}
		}
		return $names;
	}
}
