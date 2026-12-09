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
use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackColumn;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\PackOnSize;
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
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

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
	 * @return int The kit product's ID.
	 */
	private static function kit( array $wheels, array $decks = array() ): int {
		$documents = KitDocuments::slots();
		foreach ( $documents['slots'] as $index => $row ) {
			if ( 'wheels' === $row['key'] ) {
				$documents['slots'][ $index ]['sources'] = array( 'products' => $wheels );
			}
			if ( 'deck' === $row['key'] && array() !== $decks ) {
				$documents['slots'][ $index ]['sources'] = array( 'products' => $decks );
			}
		}
		return KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $documents ) )->get_id();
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

	// D-1903, and D-2010: the check asks the 3D view's own reading of each pack, so a list with one wheel drafted or
	// deleted, a listed wheel whose photo gives no face, and a tick with fewer than four gallery photos all fall back
	// as the view draws them; four listed wheels with faces, four gallery photos or a photo the split reads don't.
	public function test_the_catalogue_check_lists_a_pack_whose_faces_fall_back_apart_and_not_as_a_fix(): void {
		$faced = array();
		foreach ( array( 'Red', 'Blue', 'Green' ) as $name ) {
			$faced[ $name ] = self::product( $name . ' wheel' );
			$faced[ $name ]->set_image_id( LayerFiles::wheel() );
			$faced[ $name ]->save();
		}
		$plain   = self::product( 'Wheel with no photo' );
		$gone    = self::product( 'Gone wheel', '', 'draft' );
		$deleted = self::product( 'Deleted wheel' );
		$packs   = array();
		foreach ( array( 'Listed', 'One photo', 'Ticked', 'Plain', 'One drafted', 'One deleted', 'Two photos', 'Four photos', 'Faceless', 'Split' ) as $name ) {
			$packs[ $name ] = self::product( $name . ' pack' );
		}
		$wheels = array_map( static fn( \WC_Product $wheel ): int => $wheel->get_id(), $faced );
		// The ticked pack is a part of the kit's wheels slot too, so its finding names the kit and the slot (D-2066).
		$kit   = self::kit( array( ...array_values( $wheels ), $plain->get_id(), $gone->get_id(), $deleted->get_id(), $packs['Ticked']->get_id() ) );
		$store = static function ( \WC_Product $pack, array $wheels, bool $mixed, array $gallery = array(), int $photo = 0 ): void {
			$pack->update_meta_data(
				PackMeta::KEY,
				array(
					'wheels' => $wheels,
					'mixed'  => $mixed,
				)
			);
			$pack->set_gallery_image_ids( $gallery );
			$pack->set_image_id( $photo );
			$pack->save();
		};
		$store( $packs['Listed'], array( $wheels['Red'] ), false );
		$store( $packs['One photo'], array(), true, array( LayerFiles::wheel() ) );
		$store( $packs['Ticked'], array(), true );
		$store( $packs['Plain'], array( $gone->get_id() ), false );
		$store( $packs['One drafted'], array( ...array_values( $wheels ), $gone->get_id() ), false );
		$store( $packs['One deleted'], array( ...array_values( $wheels ), $deleted->get_id() ), false );
		$store( $packs['Two photos'], array(), true, array( LayerFiles::wheel(), LayerFiles::wheel() ) );
		$store( $packs['Four photos'], array(), true, array( LayerFiles::wheel(), LayerFiles::wheel(), LayerFiles::wheel(), LayerFiles::wheel() ) );
		$store( $packs['Faceless'], array( $wheels['Red'], $plain->get_id() ), false );
		$store( $packs['Split'], array(), true, array(), LayerFiles::wheels( array( array( 200, 30, 40 ), array( 30, 80, 200 ), array( 40, 160, 60 ), array( 230, 200, 30 ) ), 2, 2 ) );
		$deleted->delete( true );
		$listed = $packs['Listed'];
		$ticked = $packs['Ticked'];

		$found = array_values( array_filter( $this->service( CatalogueCheck::class )->run(), static fn( CheckFinding $finding ): bool => PackFaces::FALLS_BACK === $finding->code ) );
		$falls = array( 'One photo', 'Ticked', 'Plain', 'One drafted', 'One deleted', 'Two photos', 'Faceless' );
		self::assertSame( array_map( static fn( string $name ): int => $packs[ $name ]->get_id(), $falls ), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found ), 'each that the 3D view draws plain, and none it draws with faces' );
		self::assertNotContains( $listed->get_id(), array_map( static fn( CheckFinding $finding ): int => $finding->part, $found ) );
		$where = array_map( static fn( CheckFinding $finding ): array => array( $finding->kit, $finding->slot ), $found );
		self::assertSame( array( $kit, 'wheels' ), $where[ array_search( 'Ticked', $falls, true ) ], 'the kit and the slot that offer the pack, as its other findings name them' );
		self::assertSame( array( 0, '' ), $where[ array_search( 'Plain', $falls, true ) ], 'none where no kit offers it' );
		self::assertSame( array(), ThingsToFix::among( $found ), 'not a thing to fix' );
		self::assertStringStartsWith( 'The 3D view finds no face for each wheel in the wheels it lists, its gallery or its own photo', FindingSentence::of( $found[0] ) );

		$screen = ( new CheckScreen( $this->service( CatalogueCheck::class ), $this->service( Kits::class ), $this->service( Reindex::class ), $this->service( PartsKeptOut::class ), new FakeClock() ) )->withRuns( $this->service( CheckRuns::class ) );
		$_POST['cbuild_action'] = 'check';
		$_REQUEST['_wpnonce']   = wp_create_nonce( CheckScreen::NONCE );
		$screen->handle();
		ob_start();
		$screen->render();
		$page = (string) ob_get_clean();
		unset( $_POST['cbuild_action'], $_REQUEST['_wpnonce'] );
		self::assertStringContainsString( '<h2 id="cbuild-packs">Plain wheel faces in 3D</h2>', $page );
		self::assertStringContainsString( 'post=' . $ticked->get_id() . '&#038;action=edit#cbuild-spec-pack-wheels">Ticked pack</a>', $page, 'a link to the pack\'s field' );
	}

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

	// The 1.9.0 audit's ALL-A2-1: a size kept 1.8.0's pack of its own, which nothing reads since D-2171, and the
	// export wrote it on the size's row, so importing the sheet the export wrote refused that row whole.
	public function test_the_export_leaves_a_sizes_leftover_pack_off_and_its_sheet_imports_with_no_problem(): void {
		$red     = self::product( 'Red', 'RED' );
		$blue    = self::product( 'Blue', 'BLUE' );
		$product = new \WC_Product_Variable();
		$product->set_name( 'Pack in sizes' );
		$product->set_sku( 'SIZES' );
		$product->update_meta_data(
			PackMeta::KEY,
			array(
				'wheels' => array( $red->get_id(), $blue->get_id() ),
				'mixed'  => false,
			)
		);
		$parent = $product->save();
		$size   = new \WC_Product_Variation();
		$size->set_parent_id( $parent );
		$size->set_regular_price( '40' );
		$size->set_sku( 'SIZES-52' );
		// As 1.8.0 left it: a pack saved on the size itself.
		$size->update_meta_data(
			PackMeta::KEY,
			array(
				'wheels' => array( $blue->get_id() ),
				'mixed'  => false,
			)
		);
		$id = $size->save();
		self::kit( array( $red->get_id(), $blue->get_id(), $id ) );

		$text = $this->service( SpecExport::class )->text();
		$rows = array();
		foreach ( array_slice( explode( "\n", trim( $text ) ), 1 ) as $line ) {
			$cells             = str_getcsv( $line, ',', '"', '' );
			$rows[ $cells[0] ] = $cells;
		}
		self::assertSame( '', end( $rows[ (string) $id ] ), 'the size\'s leftover pack is not written' );
		self::assertSame( 'RED, BLUE', end( $rows[ (string) $parent ] ), 'the product\'s pack is' );

		$import = $this->service( SpecImport::class );
		self::assertSame( array(), $import->read( $text, 'id', '.', get_current_user_id() ) );
		$state = $import->state();
		self::assertNotNull( $state );
		foreach ( $import->plan( $state, 0, 100 ) as $row ) {
			self::assertSame( array(), $row['problems'], 'the sheet the export wrote imports whole' );
		}
	}

	// The auditor's M18 finding (D-2010): the import's page read each pack, each wheel and each wheel's slots in turn,
	// some eight queries a row. The products a page names are loaded together and their slots asked at once, so a
	// row's four wheels cost nothing more; what is left a row is WooCommerce's own read of the pack's meta and a share
	// of the SKUs' pages, under two queries.
	public function test_an_import_page_of_100_packs_of_four_wheels_costs_under_two_queries_a_row_more_than_10(): void {
		$wheels = array();
		$packs  = array();
		$cells  = array();
		for ( $row = 0; $row < 100; $row++ ) {
			$packs[ $row ] = self::product( 'Pack ' . $row, 'PACK-' . $row )->get_id();
			$four          = array();
			for ( $n = 0; $n < 4; $n++ ) {
				$four[]   = 'W-' . $row . '-' . $n;
				$wheels[] = self::product( 'Wheel ' . $row . '-' . $n, 'W-' . $row . '-' . $n )->get_id();
			}
			$cells[ $row ] = implode( ', ', $four );
		}
		self::kit( $wheels );
		$column = $this->service( PackColumn::class );
		$asked  = static function ( int $rows ) use ( $column, $packs, $cells ): int {
			global $wpdb;
			wp_cache_flush();
			$before = $wpdb->num_queries;
			$page   = $column->page( array_slice( $packs, 0, $rows ), array_slice( $cells, 0, $rows ) );
			$count  = $wpdb->num_queries - $before;
			self::assertCount( 4, $page->asked( $cells[ $rows - 1 ], $packs[ $rows - 1 ] )[0] ?? array(), 'the last row lists its four' );
			return $count;
		};
		$ten     = $asked( 10 );
		$hundred = $asked( 100 );
		self::assertLessThanOrEqual( $ten + 2 * 90, $hundred, "10 rows asked {$ten} queries, 100 asked {$hundred}" );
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
