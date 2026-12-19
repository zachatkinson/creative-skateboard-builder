<?php
/**
 * The specs import: the import, its fakes and the files it is handed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryImportStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSpecs;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecTables;
use CreativeBranding\SkateboardBuilder\Tests\Support\SpecImports;

/**
 * The specs import: the import, its fakes and the files it is handed.
 */
trait SpecImportFixture {

	private InMemoryPartSpecs $parts;

	private InMemorySpecTables $tables;

	private InMemoryImportStore $store;

	private FakeQueue $queue;

	private FakeClock $clock;

	private FakeLogger $logger;

	private SpecImport $import;

	private int $chart;

	protected function setUp(): void {
		$this->parts  = new InMemoryPartSpecs();
		$this->tables = new InMemorySpecTables();
		$this->store  = new InMemoryImportStore();
		$this->queue  = new FakeQueue();
		$this->clock  = new FakeClock();
		$this->logger = new FakeLogger();
		$this->import = SpecImports::of( $this->parts, $this->tables, $this->store, $this->queue, $this->clock, $this->logger );
		$this->chart  = $this->tables->create(
			'Independent',
			SpecTable::read(
				array(
					array(
						'size'  => '149',
						'specs' => array( 'axle_width' => '8.5' ),
					),
				)
			)
		);
		$this->parts->add( 7, 'DK-7750', array( 'deck_width' => '7.7500' ), 0, '', 'Katie 7.75' );
		$this->parts->add( 9, 'TR-149', array(), 0, '', 'Stage 11' );
	}

	/**
	 * The waiting import's plan, whole.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function plan(): array {
		$state = $this->import->state();
		self::assertNotNull( $state );
		return $this->import->plan( $state, 0, $state->total );
	}

	/**
	 * Problems as column:code.
	 *
	 * @param array<mixed> $row A row of the plan.
	 * @return list<string>
	 */
	private static function codes( array $row ): array {
		return array_map( static fn( array $problem ): string => $problem['key'] . ':' . $problem['code'], $row['problems'] );
	}

	/**
	 * Confirm the waiting import and run its job until none is queued.
	 */
	private function confirmAndRun(): ImportState {
		$state = $this->import->state();
		self::assertNotNull( $state );
		self::assertTrue( $this->import->confirm( $state->token ) );
		do {
			$this->queue->plain = array();
			$this->import->run();
		} while ( array() !== $this->queue->plain );
		$after = $this->import->state();
		self::assertNotNull( $after );
		return $after;
	}
}
