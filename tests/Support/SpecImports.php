<?php
/**
 * The spec import, built for the unit tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\PartSpecs;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\LayerNeeds;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryImportStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecSource;

/**
 * `SpecImport` over the parts and charts given, its writer on the same charts, and fakes for the rest unless given
 * (the 1.11.0 release audit's ALL-K3-11: four tests wrote the eight arguments, the layer needs nested in full).
 */
final class SpecImports {

	/**
	 * The import.
	 *
	 * @param PartSpecs        $parts  The parts.
	 * @param SpecTables       $tables The charts, which the writer writes too.
	 * @param ImportStore|null $store  Where an import waits, or an empty one.
	 * @param Queue|null       $queue  The queue, or a fake.
	 * @param Clock|null       $clock  The clock, or a fake.
	 * @param Logger|null      $logger The log, or a fake.
	 * @param LayerNeeds|null  $needs  Which parts need a layer image, or none with no kits.
	 */
	public static function of( PartSpecs $parts, SpecTables $tables, ?ImportStore $store = null, ?Queue $queue = null, ?Clock $clock = null, ?Logger $logger = null, ?LayerNeeds $needs = null ): SpecImport {
		return new SpecImport( $parts, $tables, new SpecWriter( $tables ), $store ?? new InMemoryImportStore(), $queue ?? new FakeQueue(), $clock ?? new FakeClock(), $logger ?? new FakeLogger(), $needs ?? self::noNeeds() );
	}

	/**
	 * The layer needs of a shop with no kits and no specs.
	 */
	private static function noNeeds(): LayerNeeds {
		return new LayerNeeds( new SpecIndexer( new InMemorySpecIndex(), new InMemoryShopSettings(), new FakeClock(), new InMemorySpecSource( array() ) ), new InMemoryKits() );
	}
}
