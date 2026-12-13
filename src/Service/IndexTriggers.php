<?php
/**
 * What queues a job of the specs index.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\PartCatalogue;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What asks for the index's work, and reads nothing of a part to do it: a product saved or deleted queues its own
 * job; a mapped attribute's term or the settings' mapping queues a reindex; an update's step queues the parts whose
 * layer image has no resized copy. `IndexJobs` is what those jobs then do. The two shared a class until 1.10.0 with
 * only the queue and the reindex's saved place between them (the release audit's ALL-C-4, D-2981). `IndexJobs`
 * builds this from its own arguments, its constructor being 1.9.0's (D-208), and passes each trigger on.
 *
 * @since 1.10.0
 */
final class IndexTriggers {

	/**
	 * Makes the parts' layer images, given by `withRenditions()`; none in a copy built without the picture's ports.
	 *
	 * @var PartRenditions|null
	 */
	private ?PartRenditions $renditions = null;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param PartCatalogue $catalogue The shop's parts.
	 * @param Queue         $queue     The background queue.
	 * @param ReindexStore  $store     The reindex's place.
	 * @param ShopSettings  $settings  The mapping.
	 * @param Clock         $clock     The time.
	 * @param SavedSources  $saved     What each save changed.
	 */
	public function __construct( private PartCatalogue $catalogue, private Queue $queue, private ReindexStore $store, private ShopSettings $settings, private Clock $clock, private SavedSources $saved ) {}

	/**
	 * The same triggers, knowing the parts' layer images.
	 *
	 * @since 1.10.0
	 *
	 * @param PartRenditions $renditions Makes the parts' layer images at the picture's sizes.
	 */
	public function withRenditions( PartRenditions $renditions ): self {
		$triggers             = clone $this;
		$triggers->renditions = $renditions;
		return $triggers;
	}

	/**
	 * Queue the index job of every drawn part whose layer image has no resized copy (D-214), each due
	 * `IndexJobs::AFTER_UPDATE` seconds on, and none twice (D-378).
	 *
	 * @since 1.10.0
	 *
	 * @return int How many parts' jobs were asked for.
	 */
	public function requestRenditions(): int {
		return RenditionBatch::queue( $this->queue, $this->clock, $this->renditions?->unrenderedParts() ?? array() );
	}

	/**
	 * A product or variation was saved over what was stored: queue its job, unless the save moved no source of the
	 * index. An order's stock change is such a save, one for every line (issue #21).
	 *
	 * @since 1.10.0
	 *
	 * @param int $id The product's or variation's ID.
	 */
	public function updated( int $id ): void {
		if ( $this->saved->moved( $id ) ) {
			$this->changed( $id );
		}
	}

	/**
	 * A product or variation was saved: queue its job. Nothing is read here, so a save costs one queue check. A
	 * running reindex is not told, as it is of a delete: a save moves no page under it, and this job indexes the
	 * part whichever of the two runs last (D-096).
	 *
	 * @since 1.10.0
	 *
	 * @param int $id The product's or variation's ID.
	 */
	public function changed( int $id ): void {
		$this->queue->enqueueDistinct( IndexJobs::JOB_PART, array( 'part' => $id ) );
	}

	/**
	 * A post was deleted: when it was a product or a variation, queue its job, which will find nothing and remove
	 * its rows. A reindex walking the shop's pages is told, since a page just moved under it. An image deleted from
	 * the Media Library takes its layer renditions with it (D-194, WordPress 7.1.4's `wp_delete_attachment()`
	 * fires `deleted_post`, wp-includes/post.php:6904).
	 *
	 * @since 1.10.0
	 *
	 * @param int    $id       The post's ID.
	 * @param string $postType Its type.
	 */
	public function removed( int $id, string $postType ): void {
		if ( 'attachment' === $postType ) {
			$this->renditions?->forget( $id );
		}
		// An attachment is not a part, so its renditions are all it takes.
		if ( ! $this->catalogue->holds( $postType ) ) {
			return;
		}
		$this->changed( $id );
		$state = $this->state();
		if ( null !== $state && $state->isRunning() && ! $state->again ) {
			$this->store->save( $state->disturbed()->toArray() );
		}
	}

	/**
	 * A term was edited or deleted: when its taxonomy is one the shop mapped, every part with it may read differently.
	 * The mapping may name the attribute as the shop does, `Width` for `pa_width`, so the catalogue says whether a
	 * name is read from the taxonomy.
	 *
	 * @since 1.10.0
	 *
	 * @param string $taxonomy The term's taxonomy.
	 */
	public function termChanged( string $taxonomy ): void {
		foreach ( $this->settings->attributeMapping() as $map ) {
			if ( $this->catalogue->reads( $map->attribute, $taxonomy ) ) {
				$this->requestReindex();
				return;
			}
		}
	}

	/**
	 * The settings were saved: ask for a reindex when what the index reads from them changed, which is the mapping
	 * and the order of the sources. The option's other keys change nothing a part's row holds. Each side is read as
	 * the settings are read, so a default left out and a default written are the same.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $before The option as it was, or anything else when it was not there.
	 * @param mixed $after  The option as it is.
	 */
	public function settingsChanged( mixed $before, mixed $after ): void {
		if ( $this->settings->indexedFrom( $before ) !== $this->settings->indexedFrom( $after ) ) {
			$this->requestReindex();
		}
	}

	/**
	 * Ask for everything to be indexed again, from the start. Asked twice, it starts once: a reindex that is running
	 * goes back to its beginning, and one job is queued.
	 *
	 * @since 1.10.0
	 */
	public function requestReindex(): void {
		$this->begin();
		$this->queue->enqueueUnique( IndexJobs::JOB_REINDEX );
	}

	/**
	 * Save a reindex that starts from the beginning, as a run of its own, with nothing queued: the command line runs
	 * its batches itself (`IndexJobs::reindexNow()`).
	 *
	 * @since 1.10.0
	 */
	public function begin(): void {
		$run = ( $this->state()->run ?? 0 ) + 1;
		$this->store->save( ReindexState::begin( $this->clock->now()->getTimestamp(), $run )->toArray() );
	}

	/**
	 * Where the reindex is, or null when none has been asked for.
	 */
	private function state(): ?ReindexState {
		return ReindexState::fromArray( $this->store->load() );
	}
}
