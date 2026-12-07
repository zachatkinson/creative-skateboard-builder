<?php
/**
 * A deck's Part spec "Takes your own graphic".
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecsHooks;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * Spec: Your own graphic. A deck's Part spec "Takes your own graphic", off unless ticked (D-2111): drawn in the "In the
 * builder" card of a product a kit's deck slot takes, or one ticked; never on a variation, which takes its product's;
 * saved by who may edit the product, only `1` ticking it.
 */
final class TakesGraphicTest extends IntegrationTestCase {

	/**
	 * The deck slot's category.
	 */
	private int $decks = 0;

	public function set_up(): void {
		parent::set_up();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-meta-boxes.php';
		$this->decks                  = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
		$slots                        = KitDocuments::slots();
		$slots['slots'][0]['sources'] = array( 'categories' => array( $this->decks ) );
		KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
	}

	public function tear_down(): void {
		unset( $_POST['cbuild_takes_graphic'], $_POST['product-type'], $GLOBALS['product_object'] );
		parent::tear_down();
	}

	public function test_the_box_is_drawn_on_a_deck_and_on_a_part_that_holds_it_alone(): void {
		$deck = $this->product( array( $this->decks ) );
		self::assertMatchesRegularExpression( '#<p class="form-field cbuild-takes-graphic">\s*<label for="cbuild-spec-takes-graphic">Takes your own graphic</label>\s*<input\s+type="checkbox"\s+class="checkbox"\s+id="cbuild-spec-takes-graphic"\s+name="cbuild_takes_graphic"\s+value="1"\s+aria-describedby="cbuild-spec-takes-graphic-note"#', $this->drawn( $deck ), 'off unless ticked' );

		$other = $this->product( array() );
		self::assertStringNotContainsString( 'cbuild-spec-takes-graphic', $this->drawn( $other ), 'no deck slot takes it' );
		$product = wc_get_product( $other );
		$product->update_meta_data( GraphicKeys::DECK, TakesGraphic::YES );
		$product->save();
		self::assertMatchesRegularExpression( '#id="cbuild-spec-takes-graphic"\s+name="cbuild_takes_graphic"\s+value="1"\s+checked=\'checked\'#', $this->drawn( $other ), 'ticked, so it can be unticked' );
	}

	public function test_a_variation_has_no_box_and_takes_its_products(): void {
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Deck, in two colours' );
		$parent->set_status( 'publish' );
		$parent->set_category_ids( array( $this->decks ) );
		$parent->update_meta_data( GraphicKeys::DECK, TakesGraphic::YES );
		$parent->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->set_regular_price( '60' );
		$variation->save();
		$this->service( SpecIndexer::class )->index( $variation->get_id() );

		ob_start();
		$this->hooks()->variation( 2, array(), get_post( $variation->get_id() ) );
		self::assertStringNotContainsString( 'takes-graphic', (string) ob_get_clean() );
		self::assertTrue( TakesGraphic::of( wc_get_product( $variation->get_id() ) ), 'its product\'s box' );
		$_POST['cbuild_variation_takes_graphic'] = array( 2 => '1' );
		try {
			$this->hooks()->saveVariation( wc_get_product( $variation->get_id() ), 2 );
		} finally {
			unset( $_POST['cbuild_variation_takes_graphic'] );
		}
		self::assertSame( '', (string) get_post_meta( $variation->get_id(), GraphicKeys::DECK, true ), 'a variation stores none' );
	}

	public function test_the_box_is_saved_by_who_may_edit_the_product_and_only_1_ticks_it(): void {
		$deck = $this->product( array( $this->decks ) );
		foreach ( array( 'yes', 'on', '2', '' ) as $other ) {
			$this->send( $deck, $other );
			self::assertFalse( self::takes( $deck ), $other . ' is not a tick' );
		}
		$this->send( $deck, '1' );
		self::assertTrue( self::takes( $deck ) );
		self::assertSame( TakesGraphic::YES, (string) get_post_meta( $deck, GraphicKeys::DECK, true ) );
		$this->send( $deck, null, false );
		self::assertTrue( self::takes( $deck ), 'a save without the product data box, as another plugin\'s, changes nothing' );
		$this->send( $deck, null );
		self::assertFalse( self::takes( $deck ), 'the form sent with the box not ticked unticks it' );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->send( $deck, '1' );
		self::assertFalse( self::takes( $deck ), 'who may not edit the product changes nothing' );
	}

	/**
	 * A published product, indexed, in the given categories.
	 *
	 * @param list<int> $categories Its categories.
	 */
	private function product( array $categories ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( 'Part' );
		$product->set_status( 'publish' );
		$product->set_regular_price( '60' );
		$product->set_category_ids( $categories );
		$product->update_meta_data( Options::META_SPECS, array( 'deck_width' => '8.2500' ) );
		$product->save();
		$this->service( SpecIndexer::class )->index( $product->get_id() );
		return $product->get_id();
	}

	private function hooks(): PartSpecsHooks {
		$panel = ( new PartSpecsPanel( $this->service( SpecWriter::class ), $this->service( SpecIndexer::class ), $this->service( SpecTables::class ), $this->service( Kits::class ) ) )->withImages( $this->service( LayerImages::class ) );
		return new PartSpecsHooks( static fn(): PartSpecsPanel => $panel );
	}

	/**
	 * The product's panel as its tab draws it.
	 *
	 * @param int $id The product.
	 */
	private function drawn( int $id ): string {
		$GLOBALS['product_object'] = wc_get_product( $id );
		ob_start();
		$this->hooks()->product();
		return (string) ob_get_clean();
	}

	/**
	 * Send the box as the product's screen does, through the panel's save and the product's own.
	 *
	 * @param int         $id   The product.
	 * @param string|null $sent What the box sends, or null for nothing, as a box not ticked sends.
	 * @param bool        $form Whether the product data box was sent.
	 */
	private function send( int $id, ?string $sent, bool $form = true ): void {
		unset( $_POST['cbuild_takes_graphic'], $_POST['product-type'] );
		if ( null !== $sent ) {
			$_POST['cbuild_takes_graphic'] = $sent;
		}
		if ( $form ) {
			$_POST['product-type'] = 'simple';
		}
		$product = wc_get_product( $id );
		$this->hooks()->saveProduct( $product );
		$product->save();
	}

	private static function takes( int $id ): bool {
		clean_post_cache( $id );
		return TakesGraphic::of( wc_get_product( $id ) );
	}
}
