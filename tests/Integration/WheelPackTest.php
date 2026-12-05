<?php
/**
 * "Wheels in this pack" and the "Mixed pack" tick, in WordPress and WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingSentence;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsHooks;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecsPanel;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\PackWheels;
use CreativeBranding\SkateboardBuilder\Service\SpecExport;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Service\ThingsToFix;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;

/**
 * M18's L2-3: a wheel product sold as a mixed pack lists up to four wheel products, in order, and a "Mixed pack" tick,
 * in its Part specs panel, saved through `woocommerce_admin_process_product_object` to `_cbuild_pack` as
 * `array{ wheels: list<int>, mixed: bool }`; the specs sheet's `pack_wheels` column reads and writes the list; and the
 * Catalogue check lists a pack whose faces fall back (D-1901 to D-1903).
 */
final class WheelPackTest extends IntegrationTestCase {

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
	}

	public function tear_down(): void {
		unset( $_POST['cbuild_pack'], $_POST['cbuild_pack_wheels'], $_POST['cbuild_pack_mixed'], $_POST['product-type'], $GLOBALS['product_object'] );
		delete_option( Options::IMPORT );
		delete_option( Options::CHECK_RUN );
		parent::tear_down();
	}

	/**
	 * A part, published unless said.
	 *
	 * @param string $name   Its name.
	 * @param string $sku    Its SKU.
	 * @param string $status Its status.
	 */
	private static function product( string $name, string $sku = '', string $status = 'publish' ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_regular_price( '40' );
		$product->set_sku( $sku );
		$product->set_status( $status );
		$product->save();
		return $product;
	}

	/**
	 * A kit whose wheels slot names these products, and whose deck slot names those.
	 *
	 * @param list<int> $wheels The wheels slot's products.
	 * @param list<int> $decks  The deck slot's products.
	 */
	private static function kit( array $wheels, array $decks = array() ): void {
		$documents = KitDocuments::slots();
		foreach ( $documents['slots'] as $index => $row ) {
			if ( 'wheels' === $row['key'] ) {
				$documents['slots'][ $index ]['sources'] = array( 'products' => $wheels );
			}
			if ( 'deck' === $row['key'] && array() !== $decks ) {
				$documents['slots'][ $index ]['sources'] = array( 'products' => $decks );
			}
		}
		KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $documents ) );
	}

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
		self::assertMatchesRegularExpression( '#<select\s+class="wc-product-search"\s+multiple="multiple"[^>]*id="cbuild-spec-pack-wheels"\s+name="cbuild_pack_wheels\[\]"\s+data-sortable="true"[^>]*data-action="woocommerce_json_search_products_and_variations"\s+data-exclude="' . $pack->get_id() . '"#', $panel, 'WooCommerce\'s own search, sorted by dragging, never offering the pack itself' );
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

	public function test_the_sheets_pack_wheels_column_lists_wheels_by_sku_or_id_and_the_export_writes_it(): void {
		$red  = self::product( 'Red', 'RED' );
		$blue = self::product( 'Blue' );
		$deck = self::product( 'Deck', 'DECK' );
		$pack = self::product( 'Pack', 'PACK' );
		self::kit( array( $red->get_id(), $blue->get_id(), $pack->get_id() ), array( $deck->get_id() ) );
		$pack->update_meta_data(
			PackMeta::KEY,
			array(
				'wheels' => array(),
				'mixed'  => true,
			)
		);
		$pack->save();
		$import = $this->service( SpecImport::class );

		self::assertSame( array(), $import->read( "sku,pack_wheels\nPACK,\"id:{$blue->get_id()}, RED\"\n", 'sku', '.', get_current_user_id() ) );
		$state = $import->state();
		self::assertNotNull( $state );
		$plan = $import->plan( $state, 0, 1 );
		self::assertSame( array(), $plan[0]['problems'] );
		self::assertSame(
			array(
				array(
					'key'  => 'pack_wheels',
					'from' => '',
					'to'   => 'id:' . $blue->get_id() . ', RED',
				),
			),
			$plan[0]['changes']
		);
		self::assertTrue( $import->confirm( $state->token, get_current_user_id() ) );
		$import->run();
		clean_post_cache( $pack->get_id() );
		self::assertSame(
			array(
				'wheels' => array( $blue->get_id(), $red->get_id() ),
				'mixed'  => true,
			),
			wc_get_product( $pack->get_id() )->get_meta( PackMeta::KEY, true ),
			'listed in order, the tick kept'
		);

		$export = $this->service( SpecExport::class );
		self::assertStringEndsWith( ',pack_wheels', trim( $export->header() ) );
		$rows = array();
		foreach ( array_slice( explode( "\n", trim( $export->text() ) ), 1 ) as $line ) {
			$cells             = str_getcsv( $line, ',', '"', '' );
			$rows[ $cells[0] ] = $cells;
		}
		self::assertSame( 'id:' . $blue->get_id() . ', RED', end( $rows[ (string) $pack->get_id() ] ), 'the export writes what the import reads' );
		self::assertSame( '', end( $rows[ (string) $deck->get_id() ] ) );

		delete_option( Options::IMPORT );
		self::assertSame( array(), $import->read( "sku,pack_wheels\nPACK,\"DECK, NOPE, PACK\"\nRED,\n", 'sku' ) );
		$state = $import->state();
		self::assertNotNull( $state );
		$plan = $import->plan( $state, 0, 2 );
		self::assertSame(
			array(
				array(
					'key'  => 'pack_wheels',
					'code' => SpecImport::PART_MISSING,
					'text' => 'NOPE',
				),
				array(
					'key'  => 'pack_wheels',
					'code' => PackWheels::NOT_WHEEL,
					'text' => 'DECK',
				),
				array(
					'key'  => 'pack_wheels',
					'code' => PackWheels::ITSELF,
					'text' => 'PACK',
				),
			),
			$plan[0]['problems'],
			'a row the panel would refuse is refused whole'
		);
		self::assertSame( array(), $plan[1]['changes'], 'an empty cell leaves the pack as it is' );
		self::assertSame( 'DECK is not listed in the pack: it is not a published product that a kit\'s wheels slot takes. Choose a published wheel.', Sentences::rowProblem( PackWheels::NOT_WHEEL, 'DECK' ) );
	}

	public function test_the_catalogue_check_lists_a_pack_whose_faces_fall_back_apart_and_not_as_a_fix(): void {
		$wheel   = self::product( 'Wheel' );
		$gone    = self::product( 'Gone wheel', '', 'draft' );
		$listed  = self::product( 'Listed pack' );
		$ticked  = self::product( 'Ticked pack' );
		$photos  = self::product( 'Photo pack' );
		$fallsto = self::product( 'Plain pack' );
		self::kit( array( $wheel->get_id(), $listed->get_id(), $ticked->get_id(), $photos->get_id(), $fallsto->get_id() ) );
		$photo = self::factory()->attachment->create();
		$store = static function ( \WC_Product $pack, array $wheels, bool $mixed, array $gallery = array() ): void {
			$pack->update_meta_data(
				PackMeta::KEY,
				array(
					'wheels' => $wheels,
					'mixed'  => $mixed,
				)
			);
			$pack->set_gallery_image_ids( $gallery );
			$pack->save();
		};
		$store( $listed, array( $wheel->get_id() ), false );
		$store( $photos, array(), true, array( $photo ) );
		$store( $ticked, array(), true );
		$store( $fallsto, array( $gone->get_id() ), false );

		$found = array_values( array_filter( $this->service( CatalogueCheck::class )->run(), static fn( CheckFinding $finding ): bool => PackFaces::FALLS_BACK === $finding->code ) );
		self::assertSame( array( $ticked->get_id(), $fallsto->get_id() ), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found ), 'a tick with no gallery photo, and a list whose one wheel is no published wheel part' );
		self::assertSame( array(), ThingsToFix::among( $found ), 'not a thing to fix' );
		self::assertStringStartsWith( 'No wheel it lists is a published wheel part', FindingSentence::of( $found[0] ) );

		$screen = ( new CheckScreen( $this->service( CatalogueCheck::class ), $this->service( Kits::class ), $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) );
		$_POST['cbuild_action'] = 'check';
		$_REQUEST['_wpnonce']   = wp_create_nonce( CheckScreen::NONCE );
		$screen->handle();
		ob_start();
		$screen->render();
		$page = (string) ob_get_clean();
		unset( $_POST['cbuild_action'], $_REQUEST['_wpnonce'] );
		self::assertStringContainsString( '<h2 id="cbuild-packs">Packs with plain faces</h2>', $page );
		self::assertStringContainsString( 'post=' . $ticked->get_id() . '&#038;action=edit#cbuild-spec-pack-wheels">Ticked pack</a>', $page, 'a link to the pack\'s field' );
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
}
