<?php
/**
 * The update that queues the layer images' missing renditions.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Spec\IndexedSpec;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\RenditionsMigration;
use CreativeBranding\SkateboardBuilder\Install\Migrations\RenditionsRunSize;
use CreativeBranding\SkateboardBuilder\Install\Migrations\UnsizedRenditionsMigration;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Service\PartRenditions;
use CreativeBranding\SkateboardBuilder\Service\RenditionBatch;
use CreativeBranding\SkateboardBuilder\Service\SavedSources;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCatalogue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryReindexStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecSource;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use PHPUnit\Framework\TestCase;

/**
 * Cowork's recheck of 0.7.0, N1: six layer images set under 0.7.0-rc.1 had no resized copies, and nothing made them but
 * saving each part. The update to 0.8.0 queues each such part's index job, with no step for the shop (D-214).
 */
final class RenditionsMigrationTest extends TestCase {

	public function test_the_update_queues_the_job_of_each_drawn_part_whose_layer_image_has_no_copies_and_nothing_twice(): void {
		$kits = new InMemoryKits();
		$deck = Builds::deck( '8.25', 101 );
		$bare = Builds::deck( '8.5', 102 );
		$made = Builds::deck( '8', 103 );
		$kits->add( 7, KitDocuments::kit(), array( 'deck' => array( $deck, $bare, $made ) ) );
		$kits->slotsOf = array(
			101 => array( 'deck' ),
			102 => array( 'deck' ),
			103 => array( 'deck' ),
		);
		$index = new InMemorySpecIndex();
		foreach ( array( 101 => '8.2500', 102 => '8.5000', 103 => '8.0000' ) as $id => $width ) {
			$index->replace( $id, array( new IndexedSpec( SpecKey::DeckWidth, $width, Origin::Field ) ), new \DateTimeImmutable( '2026-11-17' ) );
		}
		$layers              = new InMemoryLayerImages();
		$layers->attachments = array(
			101 => 11,
			103 => 13,
		);
		$layers->images      = array(
			11 => new ImageFacts( 'image/png', 420, 1626, true ),
			13 => new ImageFacts( 'image/png', 420, 1626, true ),
		);
		$renditions = new InMemoryLayerRenditions();
		$parts      = new PartRenditions( $kits, $index, $layers, $renditions );
		$parts->make( 103 );
		$queue  = new FakeQueue();
		$logger = new FakeLogger();

		$migration = new RenditionsMigration( static fn(): IndexJobs => self::jobs( $kits, $index, $queue )->withRenditions( $parts ), $logger, self::batches( $kits, $parts, $queue ) );
		self::assertSame( 'layer_renditions_1', $migration->key() );
		self::assertTrue( $migration->run( Cursor::start() )->done );
		self::assertSame( array( array( IndexJobs::JOB_PART, array( 'part' => 101 ), 1_800_000_000 + IndexJobs::AFTER_UPDATE ) ), $queue->scheduledDistinct, 'the 101 alone: the 102 has no layer image and the 103 its copies' );
		self::assertSame( Logger::INFO, $logger->lines[0]['level'] );
		self::assertSame( array( 'parts' => 1 ), $logger->lines[0]['context'] );

		$migration->run( Cursor::start() );
		self::assertCount( 1, $queue->scheduledDistinct, 'run again while the job waits, nothing is queued twice' );

		$bare  = new InMemoryKits();
		$quiet = new RenditionsMigration( static fn(): IndexJobs => self::jobs( $bare, $index, new FakeQueue() )->withRenditions( new PartRenditions( $bare, $index, $layers, $renditions ) ), $silent = new FakeLogger(), self::batches( $bare, new PartRenditions( $bare, $index, $layers, $renditions ), new FakeQueue() ) );
		$quiet->run( Cursor::start() );
		self::assertSame( array(), $silent->lines, 'a site from before 0.7.0, with no layer images, queues nothing and says nothing' );
		self::assertSame( 0, self::jobs( $bare, $index, new FakeQueue() )->requestRenditions(), 'jobs built without renditions (D-208) queue nothing' );
	}

	// Issue #129 (D-373): 1.2.0 runs the same step again, under a key of its own, for the grips 1.1.0 never made copies of.
	public function test_the_update_to_1_2_0_queues_the_job_of_a_grip_with_no_spec_and_nothing_on_a_shop_with_none_missing(): void {
		$kits = new InMemoryKits();
		$grip = Builds::grip();
		$kits->add( 7, KitDocuments::kit(), array( 'grip' => array( $grip ) ) );
		$kits->slotsOf       = array( $grip->id => array( 'grip' ) );
		$index               = new InMemorySpecIndex();
		$layers              = new InMemoryLayerImages();
		$layers->attachments = array( $grip->id => 21 );
		$layers->images      = array( 21 => new ImageFacts( 'image/webp', 572, 2096, true ) );
		$renditions          = new InMemoryLayerRenditions();
		$parts               = new PartRenditions( $kits, $index, $layers, $renditions );
		$queue               = new FakeQueue();
		$logger              = new FakeLogger();

		$migration = new UnsizedRenditionsMigration( static fn(): IndexJobs => self::jobs( $kits, $index, $queue )->withRenditions( $parts ), $logger, self::batches( $kits, $parts, $queue ) );
		self::assertSame( 'layer_renditions_2', $migration->key() );
		self::assertTrue( $migration->run( Cursor::start() )->done );
		self::assertSame( array( array( IndexJobs::JOB_PART, array( 'part' => $grip->id ), 1_800_000_000 + IndexJobs::AFTER_UPDATE ) ), $queue->scheduledDistinct, 'the grip, which has no row in the index, its job due once a runner the earlier release started has stopped' );
		self::assertSame( array(), $queue->distinct, 'nothing due now, for that runner to claim (D-378)' );
		self::assertSame( array( 'parts' => 1 ), $logger->lines[0]['context'] ?? null );

		$parts->make( $grip->id );
		$after = new FakeQueue();
		$quiet = new UnsizedRenditionsMigration( static fn(): IndexJobs => self::jobs( $kits, $index, $after )->withRenditions( $parts ), $silent = new FakeLogger(), self::batches( $kits, $parts, $after ) );
		self::assertTrue( $quiet->run( Cursor::start() )->done );
		self::assertSame( array(), $after->scheduledDistinct, 'nothing missing, nothing queued' );
		self::assertSame( array(), $silent->lines );
	}

	// The 1.6.0 audit's S14-2 (O6): the step reads a batch a run and keeps its place, so a run cut short starts again
	// where the last one stopped, and each part's job is asked for once.
	public function test_the_update_queues_the_jobs_a_batch_at_a_time_from_where_the_last_run_stopped(): void {
		$kits  = new InMemoryKits();
		$decks = array();
		$index = new InMemorySpecIndex();
		$layers = new InMemoryLayerImages();
		foreach ( range( 101, 105 ) as $at => $id ) {
			$decks[]                    = Builds::deck( '8.25', $id );
			$kits->slotsOf[ $id ]       = array( 'deck' );
			$layers->attachments[ $id ] = 10 + $at;
			$layers->images[ 10 + $at ] = new ImageFacts( 'image/png', 420, 1626, true );
			$index->replace( $id, array( new IndexedSpec( SpecKey::DeckWidth, '8.2500', Origin::Field ) ), new \DateTimeImmutable( '2026-12-02' ) );
		}
		$kits->add( 7, KitDocuments::kit(), array( 'deck' => array_reverse( $decks ) ) );
		$parts     = new PartRenditions( $kits, $index, $layers, new InMemoryLayerRenditions() );
		$queue     = new FakeQueue();
		$logger    = new FakeLogger();
		$migration = new RenditionsMigration( static fn(): IndexJobs => self::jobs( $kits, $index, $queue )->withRenditions( $parts ), $logger, self::batches( $kits, $parts, $queue ), 2 );
		$queued    = static fn(): array => array_map( static fn( array $job ): int => $job[1]['part'], $queue->scheduledDistinct );

		$first = $migration->run( Cursor::start() );
		self::assertSame( 102, $first->position, 'the first batch, in ID order' );
		self::assertSame( array( 101, 102 ), $queued() );
		$second = $migration->run( $first );
		self::assertSame( array( 104, array( 101, 102, 103, 104 ) ), array( $second->position, $queued() ) );
		// The run that read the second batch is cut short before its place is kept: the next starts from the first's.
		self::assertSame( 104, $migration->run( $first )->position );
		self::assertSame( array( 101, 102, 103, 104 ), $queued(), 'nothing asked for twice' );
		self::assertTrue( $migration->run( $second )->done, 'the last batch, with nothing after it' );
		self::assertSame( array( 101, 102, 103, 104, 105 ), $queued() );
		self::assertSame( array( 2, 2, 2, 1 ), array_column( array_column( $logger->lines, 'context' ), 'parts' ), 'each run logs the batch it read, the one run again too' );
		self::assertSame( 200, RenditionsRunSize::PARTS );

		// D-1352: built as 1.6.0's container builds it, with no batches, one run asks for every job, as 1.6.0's step did.
		$all    = new FakeQueue();
		$before = new RenditionsMigration( static fn(): IndexJobs => self::jobs( $kits, $index, $all )->withRenditions( $parts ), new FakeLogger() );
		self::assertTrue( $before->run( Cursor::start() )->done );
		$every = array_map( static fn( array $job ): int => $job[1]['part'], $all->scheduledDistinct );
		sort( $every );
		self::assertSame( array( 101, 102, 103, 104, 105 ), $every );
		$unsized = new FakeQueue();
		self::assertTrue( ( new UnsizedRenditionsMigration( static fn(): IndexJobs => self::jobs( $kits, $index, $unsized )->withRenditions( $parts ), new FakeLogger() ) )->run( Cursor::start() )->done );
		self::assertCount( 5, $unsized->scheduledDistinct, 'and 1.2.0\'s step the same' );
	}

	public function test_a_batch_reads_as_many_parts_as_it_is_asked_for_and_at_least_one(): void {
		$kits   = new InMemoryKits();
		$index  = new InMemorySpecIndex();
		$layers = new InMemoryLayerImages();
		$decks  = array();
		foreach ( range( 101, 103 ) as $at => $id ) {
			$decks[]                    = Builds::deck( '8.25', $id );
			$kits->slotsOf[ $id ]       = array( 'deck' );
			$layers->attachments[ $id ] = 10 + $at;
			$layers->images[ 10 + $at ] = new ImageFacts( 'image/png', 420, 1626, true );
			$index->replace( $id, array( new IndexedSpec( SpecKey::DeckWidth, '8.2500', Origin::Field ) ), new \DateTimeImmutable( '2026-12-02' ) );
		}
		$kits->add( 7, KitDocuments::kit(), array( 'deck' => $decks ) );
		$batch = new RenditionBatch( $kits, new PartRenditions( $kits, $index, $layers, new InMemoryLayerRenditions() ), new FakeQueue(), new FakeClock() );

		self::assertSame( array( 'queued' => 1, 'last' => 101 ), $batch->after( 0, 1 ) );
		self::assertSame( array( 'queued' => 1, 'last' => 101 ), $batch->after( 0, 0 ), 'a batch of none reads one' );
		self::assertSame( array( 'queued' => 2, 'last' => 102 ), $batch->after( 0, 2 ) );
		self::assertSame( array( 'queued' => 1, 'last' => null ), $batch->after( 102, 2 ), 'the last part, with none after it' );
	}

	/**
	 * The update's batches, over these fakes.
	 *
	 * @param InMemoryKits   $kits  The kits.
	 * @param PartRenditions $parts The parts' renditions.
	 * @param FakeQueue      $queue The queue.
	 * @return \Closure(): RenditionBatch
	 */
	private static function batches( InMemoryKits $kits, PartRenditions $parts, FakeQueue $queue ): \Closure {
		return static fn(): RenditionBatch => new RenditionBatch( $kits, $parts, $queue, new FakeClock() );
	}

	/**
	 * The index's jobs, over these fakes.
	 *
	 * @param InMemoryKits      $kits  The kits.
	 * @param InMemorySpecIndex $index The index.
	 * @param FakeQueue         $queue The queue.
	 */
	private static function jobs( InMemoryKits $kits, InMemorySpecIndex $index, FakeQueue $queue ): IndexJobs {
		$settings = new InMemoryShopSettings();
		$clock    = new FakeClock();
		return new IndexJobs( new SpecIndexer( $index, $settings, $clock, new InMemorySpecSource() ), $index, new InMemoryPartCatalogue(), $queue, new InMemoryReindexStore(), $settings, $clock, new FakeLogger(), $kits, new SavedSources( array( '_cbuild_specs' ) ) );
	}
}
