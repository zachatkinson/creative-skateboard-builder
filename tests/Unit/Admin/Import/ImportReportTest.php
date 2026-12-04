<?php
/**
 * The import in hand, counted and worded.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Import;

use CreativeBranding\SkateboardBuilder\Admin\Import\Cells;
use CreativeBranding\SkateboardBuilder\Admin\Import\ImportReport;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Service\ImportPlan;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryImportStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSpecs;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecTables;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-53: the rows that cannot be read are worded once, for the tab with no script and the kit's
 * table alike, and a row's part is named one way. The report's counts are the import screen's integration tests'.
 */
#[CoversMethod( ImportReport::class, 'worded' )]
#[CoversMethod( ImportPlan::class, 'part' )]
final class ImportReportTest extends TestCase {

	public function test_the_rows_that_cannot_be_read_are_worded_once(): void {
		$tables  = new InMemorySpecTables();
		$import  = new SpecImport( new InMemoryPartSpecs(), $tables, new SpecWriter( $tables ), new InMemoryImportStore(), new FakeQueue(), new FakeClock(), new FakeLogger(), new \CreativeBranding\SkateboardBuilder\Service\LayerNeeds( new \CreativeBranding\SkateboardBuilder\Service\SpecIndexer( new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex(), new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings(), new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock(), new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecSource( array() ) ), new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits() ) );
		$refused = array(
			array(
				'row'  => 4,
				'part' => 'Venture 5.6',
				'key'  => 'sku',
				'code' => SpecImport::SKU_MISMATCH,
				'text' => 'VEN-56',
			),
		);
		$state   = new ImportState( ImportState::DONE, 't', 'sku', '.', 1, array(), array(), 4, 4, refused: $refused );
		self::assertSame(
			array(
				array(
					'row'     => 4,
					'part'    => 'Venture 5.6',
					'column'  => Cells::column( 'sku' ),
					'problem' => Sentences::rowProblem( SpecImport::SKU_MISMATCH, 'VEN-56' ),
				),
			),
			ImportReport::of( $state, $import )->worded()
		);
	}

	public function test_a_rows_part_is_its_name_or_else_its_sku(): void {
		self::assertSame( 'Venture 5.6', ImportPlan::part( array( 'name' => 'Venture 5.6', 'sku' => 'VEN-56' ) ) );
		self::assertSame( 'VEN-56', ImportPlan::part( array( 'name' => '', 'sku' => 'VEN-56' ) ) );
	}
}
