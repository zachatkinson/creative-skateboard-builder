<?php
/**
 * The specs import: the layer image column, read, checked and written.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Service\ImportPlan;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use CreativeBranding\SkateboardBuilder\Service\LayerColumn;
use CreativeBranding\SkateboardBuilder\Service\LayerNeeds;
use CreativeBranding\SkateboardBuilder\Service\SpecExport;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecSource;
use CreativeBranding\SkateboardBuilder\Tests\Support\SpecImportFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\SpecImports;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, Import and export: a row per part, keyed on the product or variation ID, or on the SKU. An import first shows what it would change and any rows it can't read, and writes nothing until confirmed. The layer image column is optional.
 */
final class SpecImportLayersTest extends TestCase {

	use SpecImportFixture;

	/**
	 * The import with the `layer_image` column read: part 7 a product with image 11 its own, 9 a variation with 12.
	 *
	 * @param bool $together Whether `withLayers()` is given `NamedLayers`, as this release's container gives it.
	 * @return array{0: SpecImport, 1: InMemoryPartLayers, 2: InMemoryLayerImages, 3: InMemoryKits}
	 */
	private function layered( bool $together = true ): array {
		$layers             = new InMemoryPartLayers();
		$layers->own        = array(
			7 => 11,
			9 => 12,
		);
		$layers->variations = array( 9 );
		$layers->files      = array(
			11 => 'katie.png',
			12 => 'stage.webp',
			13 => 'kelly.webp',
			14 => 'twin.png',
			15 => 'twin.png',
			16 => 'tiny.png',
			17 => 'photo.jpg',
		);
		$images             = new InMemoryLayerImages();
		foreach ( array( 11, 12, 13, 14, 15 ) as $id ) {
			$images->images[ $id ] = new ImageFacts( 'image/png', 4000, 16000, true );
		}
		$images->images[16] = new ImageFacts( 'image/png', 4, 16, true );
		$images->images[17] = new ImageFacts( 'image/jpeg', 4000, 16000, null );
		$kits               = new InMemoryKits();
		$kits->add( 5, KitDocuments::kit(), array() );
		$kits->slotsOf = array(
			7 => array( 'deck' ),
			9 => array( 'trucks' ),
		);
		$source        = new InMemorySpecSource(
			array(
				7 => array(
					Reading::of( SpecKey::DeckWidth, Parts::inches( '7.75' ), Origin::Field ),
					Reading::of( SpecKey::DeckLength, Parts::inches( '31.5' ), Origin::Field ),
				),
			)
		);
		$indexer       = new SpecIndexer( new InMemorySpecIndex(), new InMemoryShopSettings(), new FakeClock(), $source );
		$check         = new LayerCheck( $images, $indexer, $kits );
		$needs         = new LayerNeeds( $indexer, $kits );
		$this->import  = SpecImports::of( $this->parts, $this->tables, $this->store, $this->queue, $this->clock, $this->logger, $needs )->withLayers( $check, $layers, $together ? $layers : null );
		return array( $this->import, $layers, $images, $kits );
	}

	// The 1.6.0 audit's S2-4: a page's new images are looked up by name together, and the kits read once for the
	// page, not each once a row. A part's own image is neither looked up nor checked (P1).
	public function test_a_pages_new_images_are_looked_up_together_and_the_kits_read_once(): void {
		[ , $layers, , $kits ] = $this->layered();
		$this->parts->add( 8, 'GR-1', array(), 0, '', 'Grip' );
		$layers->own[8] = 0;
		self::assertSame( array(), $this->import->read( "id,layer_image\n7,kelly.webp\n9,stage.webp\n8,katie.png\n" ) );
		$kits->read = 0;
		$plan       = $this->plan();
		self::assertSame( array( array() ), array_unique( array_column( $plan, 'problems' ), SORT_REGULAR ) );
		self::assertSame( array( 13, SpecImport::KEEP_LAYER, 11 ), array_column( $plan, 'layer' ) );
		self::assertSame( array( array( 'kelly.webp', 'katie.png' ) ), $layers->lookedUp, 'the names once, together, and not the part\'s own' );
		self::assertSame( 1, $kits->read, 'the kits once for the page' );
	}

	// D-1352: given no NamedLayers, as `withLayers()` still allows where 1.6.0's container adds the layers (D-1956), the
	// import asks the layers a name at a time and plans the same page. `LayerNeeds` is required from 1.8.0, so the kits are read once either way.
	public function test_an_import_given_no_named_layers_asks_each_name_alone_and_plans_the_same(): void {
		[ $import, $layers, , $kits ] = $this->layered();
		$this->parts->add( 8, 'GR-1', array(), 0, '', 'Grip' );
		$layers->own[8]  = 0;
		$kits->slotsOf[8] = array( 'grip' );
		$sheet           = "id,layer_image\n7,kelly.webp\n9,stage.webp\n8,katie.png\n";
		self::assertSame( array(), $import->read( $sheet ) );
		$kits->read = 0;
		$together   = $this->plan();
		self::assertSame( 1, $kits->read, 'built with LayerNeeds: the kits once for the page' );
		[ , $layers, , $kits ] = $this->layered( false );
		$layers->own[8]  = 0;
		$kits->slotsOf[8] = array( 'grip' );
		self::assertSame( array(), $this->import->read( $sheet ) );
		$kits->read = 0;
		self::assertSame( $together, $this->plan(), 'the same plan' );
		self::assertSame( array(), $layers->lookedUp, 'without NamedLayers, each name is asked alone' );
		self::assertSame( 1, $kits->read, 'the kits once for the page, with LayerNeeds' );
	}

	// Cowork's 1.0.0 request (D-287): the column takes an attachment's ID or an image's file name, and the change
	// shows by file name.
	public function test_a_layer_image_is_set_by_its_id_or_its_file_name_and_shown_by_its_file_name(): void {
		[ , $layers ] = $this->layered();
		self::assertSame( array(), $this->import->read( "id,layer_image\n7,kelly.webp\n9,13\n" ) );
		$plan = $this->plan();
		self::assertSame(
			array(
				array(
					'key'  => 'layer_image',
					'from' => 'katie.png',
					'to'   => 'kelly.webp',
				),
			),
			$plan[0]['changes']
		);
		self::assertSame( array( 13, 13 ), array_column( $plan, 'layer' ) );
		self::assertSame( array( array(), array() ), array_column( $plan, 'problems' ) );
		self::assertSame( array( array( 7, 9 ) ), $layers->asked, 'the parts own images are read once a page' );
		self::assertSame( array(), $layers->assigned, 'reading writes nothing' );

		$after = $this->confirmAndRun();
		self::assertSame( 2, $after->changed );
		self::assertSame( array( array( 7, 13 ), array( 9, 13 ) ), $layers->assigned );
		self::assertSame( array( 7, 9 ), $this->parts->written, 'a row whose image alone changes is written' );
	}

	// Zach's call (D-287): an empty cell leaves a product's image as it is, and takes a variation's own away, so it
	// takes its parent's; the image a part already has is no change.
	public function test_an_empty_cell_leaves_a_products_image_and_gives_a_variation_its_parents(): void {
		[ , $layers ] = $this->layered();
		$layers->own[8] = 0;
		$layers->variations[] = 8;
		$this->parts->add( 8, 'TR-150', array(), 0, '', 'Stage 11 150' );
		self::assertSame( array(), $this->import->read( "id,layer_image\n7,\n9,\n8,\n" ) );
		$plan = $this->plan();
		self::assertSame( array( SpecImport::KEEP_LAYER, 0, SpecImport::KEEP_LAYER ), array_column( $plan, 'layer' ) );
		self::assertSame(
			array(
				array(),
				array(
					array(
						'key'  => 'layer_image',
						'from' => 'stage.webp',
						'to'   => '',
					),
				),
				array(),
			),
			array_column( $plan, 'changes' )
		);
		$this->confirmAndRun();
		self::assertSame( array( array( 9, 0 ) ), $layers->assigned );

		self::assertSame( array(), $this->import->read( "id,layer_image\n7,katie.png\n9,  \n" ) );
		self::assertSame( array( array(), array() ), array_column( $this->plan(), 'changes' ), 'the image it has, and a variation with none of its own' );
	}

	// Cowork's 1.0.0 request (D-287): each value is held to the Layer image field's rules, and a row with a refused
	// image is refused whole, its specs too.
	public function test_an_image_the_field_would_refuse_refuses_the_row_in_the_fields_terms(): void {
		[ , $layers ] = $this->layered();
		$rows = array(
			'twin.png'   => array( LayerCheck::AMBIGUOUS, "twin.png\t14, 15" ),
			'katy.png'   => array( LayerCheck::NOT_FOUND, 'katy.png' ),
			'99'         => array( LayerCheck::NOT_IMAGE, '99' ),
			'tiny.png'   => array( 'layer_too_small', "image/png\t" ),
			'photo.jpg'  => array( 'layer_wrong_type', "image/jpeg\t" ),
		);
		foreach ( $rows as $cell => [ $code, $text ] ) {
			$cell = (string) $cell;
			self::assertSame( array(), $this->import->read( "id,deck_width,layer_image\n7,8.5,{$cell}\n" ), $cell );
			$plan = $this->plan();
			self::assertSame( array( 'layer_image:' . $code ), self::codes( $plan[0] ), $cell );
			self::assertStringStartsWith( $text, $plan[0]['problems'][0]['text'], $cell );
			self::assertSame( SpecImport::KEEP_LAYER, $plan[0]['layer'], $cell );
			$after = $this->confirmAndRun();
			self::assertSame( 0, $after->changed, $cell );
			self::assertSame( array( 2 ), array_column( $after->refused, 'row' ), $cell );
		}
		self::assertSame( array(), $layers->assigned );
		self::assertSame( array(), $this->parts->written );
		self::assertNotNull( Sentences::rowProblem( LayerCheck::AMBIGUOUS, "twin.png\t14, 15" ) );
	}

	public function test_without_the_layer_images_the_column_is_passed_over(): void {
		self::assertSame( array(), $this->import->read( "id,layer_image\n7,kelly.webp\n" ) );
		$plan = $this->plan();
		self::assertSame( array( array() ), array_column( $plan, 'changes' ) );
		self::assertSame( array( array() ), array_column( $plan, 'problems' ) );
		self::assertSame( array( SpecImport::KEEP_LAYER ), array_column( $plan, 'layer' ) );
	}

	public function test_the_export_writes_each_parts_own_layer_image_by_its_file_name(): void {
		[ , $layers ] = $this->layered();
		$layers->own[9] = 0;
		$export = ( new SpecExport( $this->parts, $this->tables ) )->withLayers( $layers );
		$lines  = explode( "\n", trim( $export->text() ) );
		self::assertSame( 'id,sku,name,spec_table,spec_size,layer_image', implode( ',', array_slice( str_getcsv( $lines[0], ',', '"', '' ), 0, 6 ) ) );
		self::assertSame( 'katie.png', str_getcsv( $lines[1], ',', '"', '' )[5] );
		self::assertSame( '', str_getcsv( $lines[2], ',', '"', '' )[5] );
		self::assertSame( '', str_getcsv( explode( "\n", ( new SpecExport( $this->parts, $this->tables ) )->text() )[1], ',', '"', '' )[5], 'without the layer images' );
	}

	// D-287: matched by SKU, the parts' own images are asked by the parts' IDs alone, as a list.
	public function test_matched_by_sku_the_parts_own_images_are_asked_by_their_ids(): void {
		[ , $layers ] = $this->layered();
		self::assertSame( array(), $this->import->read( "sku,layer_image\nDK-7750,kelly.webp\n", 'sku' ) );
		$plan = $this->plan();
		self::assertSame( array( array( 7 ) ), $layers->asked );
		self::assertSame( array( 13 ), array_column( $plan, 'layer' ) );
	}

	// The auditor's 1.0.0 should-fix P1: the image a part already has is no change, by its ID or its file name, and
	// is not checked again, so an image the field would refuse now doesn't refuse the row it is already on.
	public function test_the_image_a_part_already_has_is_kept_unchecked_by_its_id_or_its_file_name(): void {
		[ , $layers ] = $this->layered();
		$layers->own[7] = 16;
		foreach ( array( '16', 'tiny.png' ) as $cell ) {
			self::assertSame( array(), $this->import->read( "id,deck_width,layer_image\n7,8.5,{$cell}\n" ), $cell );
			$plan = $this->plan();
			self::assertSame( array(), $plan[0]['problems'], $cell );
			self::assertSame( SpecImport::KEEP_LAYER, $plan[0]['layer'], $cell );
			self::assertSame( array( 'deck_width' ), array_column( $plan[0]['changes'], 'key' ), $cell );
		}
		$after = $this->confirmAndRun();
		self::assertSame( 1, $after->changed );
		self::assertSame( array( 7 ), $this->parts->written );
		self::assertSame( array(), $layers->assigned, 'a row whose specs alone change sets no image' );
	}

	// D-287: a part with no image of its own has no attachment 0 to keep; "0" names no image, and is refused.
	public function test_a_part_with_no_image_of_its_own_is_refused_attachment_0(): void {
		[ , $layers ] = $this->layered();
		$layers->own[7] = 0;
		self::assertSame( array(), $this->import->read( "id,layer_image\n7,0\n" ) );
		$plan = $this->plan();
		self::assertSame( array( 'layer_image:' . LayerCheck::NOT_IMAGE ), self::codes( $plan[0] ) );
		self::assertSame( '0', $plan[0]['problems'][0]['text'] );
	}

	// D-287: a part the layer images know nothing of keeps what it has, whatever its cell names.
	public function test_a_part_the_layer_images_know_nothing_of_is_left_as_it_is(): void {
		[ , $layers ] = $this->layered();
		$this->parts->add( 8, 'GR-1', array(), 0, '', 'Grip' );
		self::assertSame( array(), $this->import->read( "id,layer_image\n8,kelly.webp\n" ) );
		$plan = $this->plan();
		self::assertSame( array( SpecImport::KEEP_LAYER ), array_column( $plan, 'layer' ) );
		self::assertSame( array( array() ), array_column( $plan, 'changes' ) );
		self::assertSame( array( array() ), array_column( $plan, 'problems' ) );
		self::assertSame( array( array( 8 ) ), $layers->asked );
	}

	// D-287: a file without the column leaves every part's image as it is, and asks for none.
	public function test_a_file_without_the_layer_image_column_leaves_the_images_and_asks_for_none(): void {
		[ , $layers ] = $this->layered();
		self::assertSame( array(), $this->import->read( "id,deck_width\n7,8.5\n" ) );
		$plan = $this->plan();
		self::assertSame( array( SpecImport::KEEP_LAYER ), array_column( $plan, 'layer' ) );
		self::assertSame( array( 'deck_width' ), array_column( $plan[0]['changes'], 'key' ) );
		self::assertSame( array(), $layers->asked );
	}

	// D-287: a cell is read without its outer spaces, whatever the stored rows hold.
	public function test_a_layer_image_cell_is_read_without_its_outer_spaces(): void {
		$this->layered();
		$state = new ImportState( ImportState::WAITING, 't', 'id', '.', $this->clock->timestamp(), array( 'id' => 0, 'layer_image' => 1 ), array( array( '7', ' kelly.webp ' ), array( '9', ' ' ) ), 2 );
		$plan  = $this->import->plan( $state, 0, 2 );
		self::assertSame( array( 13, 0 ), array_column( $plan, 'layer' ), 'the name found, and a blank cell for a variation' );
		self::assertSame( array( array(), array() ), array_column( $plan, 'problems' ) );
	}

	// The auditor's 1.0.0 minor 9: withLayers() gives a copy, as every other with…() does, so what a 0.9.0 container
	// built is still 0.9.0's (D-208).
	public function test_with_layers_gives_a_copy_and_leaves_the_export_and_the_import_it_was_called_on_as_they_were(): void {
		[ $layered, $layers ] = $this->layered();
		$export               = new SpecExport( $this->parts, $this->tables );
		self::assertNotSame( $export, $export->withLayers( $layers ) );
		self::assertSame( '', str_getcsv( explode( "\n", $export->text() )[1], ',', '"', '' )[5] );
		$plan  = ( new \ReflectionProperty( SpecImport::class, 'planner' ) )->getValue( $layered );
		$read  = ( new \ReflectionProperty( ImportPlan::class, 'column' ) )->getValue( $plan );
		$check = ( new \ReflectionProperty( LayerColumn::class, 'check' ) )->getValue( $read );
		self::assertInstanceOf( LayerCheck::class, $check );
		$plain = SpecImports::of( $this->parts, $this->tables, $this->store, $this->queue, $this->clock, $this->logger );
		self::assertNotSame( $plain, $plain->withLayers( $check, $layers ) );
		self::assertNull( ( new \ReflectionProperty( SpecImport::class, 'layers' ) )->getValue( $plain ), 'the import it was called on reads no layer images' );
	}
}
