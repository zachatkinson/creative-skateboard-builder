<?php
/**
 * The specs import's reader and its plan, each on its own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\ImportPlan;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use CreativeBranding\SkateboardBuilder\Service\LayerNeeds;
use CreativeBranding\SkateboardBuilder\Service\SheetReader;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSpecs;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecSource;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecTables;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-45 (D-1224): SpecImport drives a confirmed import's lifecycle; SheetReader reads the file
 * into rows, and ImportPlan says what each row would do, and neither saves or queues anything.
 */
final class ImportPiecesTest extends TestCase {

	public function test_a_sheet_is_read_into_a_waiting_import_or_refused_with_why(): void {
		$parts = new InMemoryPartSpecs();
		$parts->add( 7, 'DK-7750', array(), 0, '', 'Katie 7.75' );
		$reader = new SheetReader( $parts, new FakeClock() );

		$state = $reader->read( "sku,deck_width\nDK-7750,8.25\n", SpecSheet::SKU, ',', 3 );
		self::assertInstanceOf( ImportState::class, $state );
		self::assertSame( array( ImportState::WAITING, 'sku', ',', 3, 1 ), array( $state->status, $state->key, $state->separator, $state->by, $state->total ) );
		self::assertSame( array( 'DK-7750' => 7 ), $state->found );

		self::assertSame( array( SpecImport::FILE_EMPTY ), $reader->read( "id,deck_width\n", SpecSheet::ID, '.', 3 ) );
		self::assertSame( array( SpecImport::KEY_COLUMN, SpecImport::NO_SPECS ), $reader->read( "name\nA\n", SpecSheet::SKU, '.', 3 ) );
	}

	public function test_a_plan_says_what_each_row_would_do_and_writes_nothing(): void {
		$parts = new InMemoryPartSpecs();
		$parts->add( 7, 'DK-7750', array( 'deck_width' => '7.7500' ), 0, '', 'Katie 7.75' );
		$tables = new InMemorySpecTables();
		$state  = ( new SheetReader( $parts, new FakeClock() ) )->read( "id,deck_width\n7,8.25\n8,8\n", SpecSheet::ID, '.', 3 );
		self::assertInstanceOf( ImportState::class, $state );

		$plan = ( new ImportPlan( $parts, $tables, new SpecWriter( $tables ) ) )->plan( $state, 0, $state->total );
		self::assertSame( array( array( 'key' => 'deck_width', 'from' => '7.7500', 'to' => '8.2500' ) ), $plan[0]['changes'] );
		self::assertSame( array( 'id:part_missing' ), array_map( static fn( array $problem ): string => $problem['key'] . ':' . $problem['code'], $plan[1]['problems'] ) );
		self::assertSame( array(), $parts->written );
		self::assertSame( 1, ImportPlan::summary( $plan )['rows'] );
	}

	public function test_a_plan_with_layers_is_a_copy_and_the_plan_it_came_from_passes_the_column_over(): void {
		$parts = new InMemoryPartSpecs();
		$parts->add( 7, 'DK-7750', array( 'deck_width' => '7.7500' ), 0, '', 'Katie 7.75' );
		$tables = new InMemorySpecTables();
		$layers = new InMemoryPartLayers();
		$index  = new SpecIndexer( new InMemorySpecIndex(), new InMemoryShopSettings(), new FakeClock(), new InMemorySpecSource( array() ) );
		$check  = new LayerCheck( new InMemoryLayerImages(), $index, new InMemoryKits() );
		$state  = ( new SheetReader( $parts, new FakeClock() ) )->read( "id,layer_image\n7,\n99,kelly.webp\n", SpecSheet::ID, '.', 3 );
		self::assertInstanceOf( ImportState::class, $state );

		$plain = new ImportPlan( $parts, $tables, new SpecWriter( $tables ) );
		$with  = $plain->withLayers( $check, $layers, new LayerNeeds( $index, new InMemoryKits() ), $layers );
		self::assertNotSame( $plain, $with );
		$plain->plan( $state, 0, $state->total );
		self::assertSame( array(), $layers->asked, 'the plan it was called on reads no layer images' );
		$with->plan( $state, 0, $state->total );
		self::assertSame( array( array( 7, 99 ) ), $layers->asked, "the rows' parts, asked together" );
		self::assertSame( array(), $layers->lookedUp, 'a row whose part is not found asks for no image by name' );

		// The 1.14.0 audit's SRV-8 (D-4160): given 1.13.0's arguments without the page's reads, the column is passed over.
		$layers->asked = array();
		$plain->withLayers( $check, $layers )->plan( $state, 0, $state->total );
		$plain->withLayers( $check, $layers, new LayerNeeds( $index, new InMemoryKits() ) )->plan( $state, 0, $state->total );
		$plain->withLayers( $check, $layers, null, $layers )->plan( $state, 0, $state->total );
		self::assertSame( array(), $layers->asked, 'without both, no layer image is read' );
	}
}
