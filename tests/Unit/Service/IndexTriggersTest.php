<?php
/**
 * What queues a job of the specs index, apart from what the job does.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Spec\AttributeMap;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Service\IndexTriggers;
use CreativeBranding\SkateboardBuilder\Service\PartRenditions;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Service\SavedSources;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCatalogue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryReindexStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's ALL-C-4 (D-2981): `IndexJobs` held what queues a job beside what a job does. The first is
 * `IndexTriggers`, asked here alone, with no indexer, index, kits or logger to build it. `IndexJobsTest`, unchanged,
 * asks the same of `IndexJobs`, which passes each on.
 */
final class IndexTriggersTest extends TestCase {

	private InMemoryPartCatalogue $catalogue;

	private FakeQueue $queue;

	private InMemoryReindexStore $store;

	private InMemoryShopSettings $settings;

	private FakeClock $clock;

	private SavedSources $saved;

	private InMemoryLayerRenditions $renditions;

	private IndexTriggers $triggers;

	protected function setUp(): void {
		$this->catalogue  = new InMemoryPartCatalogue();
		$this->queue      = new FakeQueue();
		$this->store      = new InMemoryReindexStore();
		$this->settings   = new InMemoryShopSettings();
		$this->clock      = new FakeClock();
		$this->saved      = new SavedSources( array( '_cbuild_specs' ) );
		$this->renditions = new InMemoryLayerRenditions();
		$this->triggers   = new IndexTriggers( $this->catalogue, $this->queue, $this->store, $this->settings, $this->clock, $this->saved );
	}

	private function state(): ?ReindexState {
		return ReindexState::fromArray( $this->store->load() );
	}

	/**
	 * The parts queued, in order.
	 *
	 * @return list<int>
	 */
	private function queued(): array {
		return array_map( static fn( array $queued ): int => $queued[1]['part'], $this->queue->distinct );
	}

	public function test_a_save_queues_the_parts_job_once_and_a_save_that_moved_no_source_queues_none(): void {
		$this->triggers->changed( 7 );
		$this->triggers->changed( 7 );
		self::assertSame( array( array( IndexJobs::JOB_PART, array( 'part' => 7 ) ) ), $this->queue->distinct );
		$this->saved->saving( 8, array( 'stock_status' ) );
		$this->triggers->updated( 8 );
		self::assertSame( array( 7 ), $this->queued(), 'stock alone (issue #21)' );
		$this->saved->saving( 8, array( 'attributes' ) );
		$this->triggers->updated( 8 );
		$this->triggers->updated( 9 );
		self::assertSame( array( 7, 8, 9 ), $this->queued(), 'a source, and a save nothing is known of' );
		self::assertSame( 0, $this->store->saves, 'a save tells no reindex (D-096)' );
	}

	public function test_a_delete_queues_a_parts_job_tells_a_running_reindex_once_and_an_image_takes_its_renditions(): void {
		$with = $this->triggers->withRenditions( new PartRenditions( new InMemoryKits(), new InMemorySpecIndex(), new InMemoryLayerImages(), $this->renditions ) );
		self::assertNotSame( $this->triggers, $with );
		$this->triggers->removed( 11, 'attachment' );
		self::assertSame( array(), $this->renditions->forgotten, 'triggers given no renditions forget none' );
		$with->removed( 11, 'attachment' );
		$with->removed( 9, 'post' );
		self::assertSame( array( 11 ), $this->renditions->forgotten );
		self::assertSame( array(), $this->queued(), 'neither is a part' );
		$with->removed( 7, 'product' );
		$with->removed( 8, 'product_variation' );
		self::assertSame( array( 7, 8 ), $this->queued() );
		self::assertSame( 0, $this->store->saves, 'no reindex is running, so none is told' );

		$this->triggers->requestReindex();
		$saves = $this->store->saves;
		$this->triggers->removed( 12, 'product' );
		self::assertTrue( $this->state()?->again, 'a page moved under it, so it passes once more' );
		self::assertSame( $saves + 1, $this->store->saves );
		$this->triggers->removed( 13, 'product' );
		self::assertSame( $saves + 1, $this->store->saves, 'told once' );
	}

	public function test_a_reindex_is_asked_for_with_the_unique_flag_and_each_request_is_a_run_of_its_own(): void {
		$this->triggers->requestReindex();
		$this->triggers->requestReindex();
		self::assertSame( 2, $this->queue->calls[ IndexJobs::JOB_REINDEX ] );
		self::assertArrayNotHasKey( IndexJobs::JOB_REINDEX, $this->queue->plain );
		self::assertEquals( ReindexState::begin( $this->clock->now()->getTimestamp(), 2 ), $this->state() );
		$this->triggers->begin();
		self::assertSame( 3, $this->state()?->run, 'begun for the command line' );
		self::assertSame( 2, $this->queue->calls[ IndexJobs::JOB_REINDEX ], 'with nothing queued' );
	}

	public function test_a_term_or_the_settings_ask_for_a_reindex_only_where_the_index_reads_them(): void {
		$this->triggers->termChanged( 'pa_width' );
		self::assertNull( $this->state(), 'nothing is mapped' );
		$this->settings->mapping = array_values(
			array_filter(
				array(
					AttributeMap::read(
						array(
							'attribute' => 'pa_width',
							'spec'      => 'deck_width',
						)
					),
					AttributeMap::read(
						array(
							'attribute' => 'pa_width',
							'spec'      => 'grip_width',
						)
					),
				)
			)
		);
		$this->triggers->termChanged( 'product_cat' );
		self::assertNull( $this->state() );
		$this->triggers->termChanged( 'pa_width' );
		self::assertSame( 1, $this->state()?->run );
		self::assertSame( 1, $this->queue->calls[ IndexJobs::JOB_REINDEX ], 'once, though two lines name the attribute' );

		$saved = array( 'source_order' => array( 'table', 'field', 'attribute' ) );
		$this->triggers->settingsChanged( $saved, $saved + array( 'rate_limit' => 60 ) );
		self::assertSame( 1, $this->state()?->run, 'a key the index does not read' );
		$this->triggers->settingsChanged( $saved, array( 'source_order' => array( 'field', 'table', 'attribute' ) ) );
		self::assertSame( 2, $this->state()?->run, 'the order' );
	}

	public function test_an_updates_step_queues_nothing_where_no_renditions_were_given(): void {
		self::assertSame( 0, $this->triggers->requestRenditions() );
		self::assertSame( array(), $this->queue->scheduledDistinct );
		self::assertSame( 0, $this->triggers->withRenditions( new PartRenditions( new InMemoryKits(), new InMemorySpecIndex(), new InMemoryLayerImages(), $this->renditions ) )->requestRenditions(), 'nor where no part is drawn' );
	}
}
