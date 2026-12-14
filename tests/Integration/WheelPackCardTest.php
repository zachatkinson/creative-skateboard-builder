<?php
/**
 * The Mixed pack card on a wheel's Part specs panel: drawn, saved and refused.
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
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * M18's L2-3: a wheel product sold as a mixed pack lists up to four wheel products, in order, and a "Mixed pack" tick,
 * in its Part specs panel, saved through `woocommerce_admin_process_product_object` to `_cbuild_pack` as
 * `array{ wheels: list<int>, mixed: bool }` (D-1901), by someone who may edit the product.
 */
final class WheelPackCardTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\MakesWheelPacks;

	private function hooks(): PartSpecsHooks {
		$panel = ( new PartSpecsPanel( $this->service( SpecWriter::class ), $this->service( SpecIndexer::class ), $this->service( SpecTables::class ), $this->service( Kits::class ) ) )->withImages( $this->service( LayerImages::class ) )->withPacks( $this->service( WheelPacks::class ) );
		return new PartSpecsHooks( static fn(): PartSpecsPanel => $panel );
	}

	/**
	 * The product's panel as drawn.
	 *
	 * @param \WC_Product $product The product.
	 */
	private function panel( \WC_Product $product ): string {
		$GLOBALS['product_object'] = wc_get_product( $product->get_id() );
		ob_start();
		$this->hooks()->product();
		return (string) ob_get_clean();
	}

	/**
	 * Send the card as the product's screen does, through the hook WooCommerce fires and the product's own save.
	 *
	 * @param \WC_Product      $pack   The pack.
	 * @param list<int>|null   $wheels The wheels chosen, or null where the card is not sent.
	 * @param bool             $mixed  Whether the tick is ticked.
	 * @return array<mixed>|string What `_cbuild_pack` holds after.
	 */
	private function send( \WC_Product $pack, ?array $wheels, bool $mixed = false ): array|string {
		unset( $_POST['cbuild_pack'], $_POST['cbuild_pack_wheels'], $_POST['cbuild_pack_mixed'] );
		$_POST['product-type'] = 'simple';
		if ( null !== $wheels ) {
			$_POST['cbuild_pack'] = '1';
			if ( array() !== $wheels ) {
				$_POST['cbuild_pack_wheels'] = array_map( 'strval', $wheels );
			}
			if ( $mixed ) {
				$_POST['cbuild_pack_mixed'] = '1';
			}
		}
		$this->hooks()->register();
		$loaded = wc_get_product( $pack->get_id() );
		do_action( 'woocommerce_admin_process_product_object', $loaded );
		$loaded->save();
		remove_all_actions( 'woocommerce_admin_process_product_object' );
		clean_post_cache( $pack->get_id() );
		$held = wc_get_product( $pack->get_id() )->get_meta( PackMeta::KEY, true );
		return is_array( $held ) ? $held : (string) $held;
	}

	/**
	 * A form's description as the admin kit reads it from its mount.
	 *
	 * @param string $page The page.
	 * @param string $id   The form's id.
	 * @return array<string, mixed>
	 */
	private static function form( string $page, string $id ): array {
		self::assertSame( 1, preg_match( '#data-cbuild-form="' . preg_quote( $id, '#' ) . '">.*?<script type="application/json" class="cbuild-form__description">(.*?)</script>#s', $page, $found ), 'the mount and its description' );
		$described = json_decode( $found[1], true );
		self::assertIsArray( $described );
		return $described;
	}

	public function test_a_wheels_panel_has_the_mixed_pack_card_with_its_wheels_in_order_and_a_deck_has_none(): void {
		$red  = self::product( 'Red 52', 'RED-52' );
		$blue = self::product( 'Blue 52', 'BLUE-52' );
		$pack = self::product( 'Party pack', 'PARTY' );
		$deck = self::product( 'Deck' );
		self::kit( array( $red->get_id(), $blue->get_id(), $pack->get_id() ), array( $deck->get_id() ) );
		$pack->update_meta_data(
			PackMeta::KEY,
			array(
				'wheels' => array( $blue->get_id(), $red->get_id() ),
				'mixed'  => true,
			)
		);
		$pack->save();

		$panel = $this->panel( $pack );
		self::assertStringContainsString( '<details class="cbuild-pack" open>', $panel, 'open where the product holds a pack' );
		self::assertStringContainsString( '<input type="hidden" name="cbuild_pack" value="1" />', $panel );
		self::assertMatchesRegularExpression( '#<label for="cbuild-spec-pack-wheels" id="cbuild-spec-pack-wheels-label">Wheels in this pack</label>#', $panel );
		self::assertMatchesRegularExpression( '#<select\s+class="wc-product-search cbuild-pack__wheels"\s+multiple="multiple"\s+data-width="100%"\s+id="cbuild-spec-pack-wheels"\s+name="cbuild_pack_wheels\[\]"\s+data-sortable="true"[^>]*data-action="woocommerce_json_search_products_and_variations"\s+data-exclude="' . $pack->get_id() . '"#', $panel, 'WooCommerce\'s own search, sorted by dragging, never offering the pack itself' );
		self::assertMatchesRegularExpression( '#<option value="' . $blue->get_id() . '" selected="selected">Blue 52 \(BLUE-52\)</option>\s*<option value="' . $red->get_id() . '" selected="selected">Red 52 \(RED-52\)</option>#', $panel, 'in the pack\'s order' );
		self::assertMatchesRegularExpression( '#<input\s+type="checkbox"\s+class="checkbox"\s+id="cbuild-spec-pack-mixed"\s+name="cbuild_pack_mixed"\s+value="1"\s+checked=\'checked\'#', $panel );
		self::assertStringContainsString( 'data-cbuild-form="cbuild-part-pack"', $panel, 'the admin kit\'s mount' );
		$described = self::form( $panel, 'cbuild-part-pack' );
		self::assertSame( array( 'pack_wheels', 'pack_mixed' ), array_column( $described['fields'], 'id' ) );
		self::assertSame( 'cbuild-spec-pack-wheels-field', $described['fields'][0]['drawn'] ?? null, 'the search shown as the server drew it' );
		self::assertSame( '1', $described['fields'][1]['value'] ?? null );

		self::assertStringNotContainsString( 'cbuild-pack', $this->panel( $deck ), 'a deck has no pack card' );
		$plain = $this->panel( $red );
		self::assertStringContainsString( '<details class="cbuild-pack">', $plain, 'a wheel with none has the card shut' );
	}

	public function test_the_wheels_are_saved_in_order_with_the_tick_and_what_cannot_be_listed_is_refused(): void {
		$wheels = array();
		foreach ( array( 'A', 'B', 'C', 'D', 'E' ) as $letter ) {
			$wheels[ $letter ] = self::product( 'Wheel ' . $letter )->get_id();
		}
		$draft = self::product( 'Draft wheel', '', 'draft' )->get_id();
		$deck  = self::product( 'A deck' )->get_id();
		$pack  = self::product( 'Mixed pack' );
		self::kit( array( ...array_values( $wheels ), $draft, $pack->get_id() ), array( $deck ) );

		self::assertSame(
			array(
				'wheels' => array( $wheels['C'], $wheels['A'] ),
				'mixed'  => true,
			),
			$this->send( $pack, array( $wheels['C'], $wheels['A'] ), true ),
			'the stored shape lane 3 reads'
		);

		$notices = \WC_Admin_Meta_Boxes::$meta_box_errors;
		$held    = $this->send( $pack, array( $deck, $wheels['A'], $pack->get_id(), $draft, $wheels['B'], $wheels['C'], $wheels['D'], $wheels['E'] ) );
		self::assertSame(
			array(
				'wheels' => array( $wheels['A'], $wheels['B'], $wheels['C'], $wheels['D'] ),
				'mixed'  => false,
			),
			$held,
			'four at most, each a published wheel part, never the pack; the rest kept'
		);
		$said = implode( "\n", array_slice( \WC_Admin_Meta_Boxes::$meta_box_errors, count( $notices ) ) );
		self::assertStringContainsString( 'A deck is not listed in the pack: it is not a published product that a kit&#039;s wheels slot takes.', $said );
		self::assertStringContainsString( 'Draft wheel is not listed in the pack: it is not a published product', $said, 'a wheel not published' );
		self::assertStringContainsString( 'Mixed pack is not listed in the pack: a pack cannot list itself.', $said );
		self::assertStringContainsString( 'Wheel E is not listed in the pack: a pack lists 4 wheels at most.', $said );
		self::assertStringContainsString( '<a href="#cbuild-spec-pack-wheels">', $said, 'each a link to the field' );

		self::assertSame( $held, $this->send( $pack, null ), 'another plugin\'s save, without the card, leaves the pack' );
		self::assertSame( '', $this->send( $pack, array() ), 'the card with nothing listed and no tick takes the pack off' );
	}

	// The 1.8.0 release audit's SEC-6: any code can fire the product's save hook, so the card's save checks who may edit
	// the product. A subscriber's post leaves no pack.
	public function test_a_subscriber_who_sends_the_card_saves_no_pack(): void {
		$red  = self::product( 'Red 52' )->get_id();
		$blue = self::product( 'Blue 52' )->get_id();
		$pack = self::product( 'Party pack' );
		self::kit( array( $red, $blue, $pack->get_id() ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		self::assertSame( '', $this->send( $pack, array( $red, $blue ), true ), 'no _cbuild_pack' );
		self::assertFalse( metadata_exists( 'post', $pack->get_id(), PackMeta::KEY ) );
	}

	// The auditor's M18 finding (D-2010): the card's save read every ID posted. It reads a pack's four and a few more,
	// so a form posted with a thousand asks no more queries than one posted with eight.
	public function test_a_card_posted_with_a_thousand_wheels_reads_only_the_first_few(): void {
		$wheels = array();
		foreach ( array( 'A', 'B', 'C', 'D' ) as $letter ) {
			$wheels[] = self::product( 'Wheel ' . $letter )->get_id();
		}
		$pack = self::product( 'Mixed pack' );
		self::kit( $wheels );
		$this->send( $pack, $wheels );
		$asked = function ( array $posted ) use ( $pack, $wheels ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			$held   = $this->send( $pack, $posted );
			$count  = $wpdb->num_queries - $before;
			self::assertSame( $wheels, is_array( $held ) ? $held['wheels'] : null, 'the four listed first are kept' );
			return $count;
		};
		$eight    = $asked( array( ...$wheels, 9999001, 9999002, 9999003, 9999004 ) );
		$thousand = $asked( array( ...$wheels, ...range( 9999001, 9999996 ) ) );
		self::assertLessThanOrEqual( $eight + 5, $thousand, "8 posted asked {$eight} queries, 1,000 asked {$thousand}" );
	}
}
