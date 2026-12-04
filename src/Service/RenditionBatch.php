<?php
/**
 * One batch of the update's renditions step.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\RenditionBatches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One batch of the update's renditions step: of the drawn parts after an ID, in ID order, up to so many read, the
 * index job of each whose layer image has not one rendition, and the last ID read (S14-2, O6). A class of its own, as
 * 1.6.0's `Reindex` and `PartRenditions` have no batch, and a request that began on 1.6.0 can hold either (D-1352).
 *
 * @since 1.7.0
 */
final class RenditionBatch implements RenditionBatches {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Kits           $kits       The kits, for the parts they offer.
	 * @param PartRenditions $renditions Which parts have a layer image with no rendition.
	 * @param Queue          $queue      Where the jobs wait.
	 * @param Clock          $clock      The time, for when the jobs are due.
	 */
	public function __construct( private Kits $kits, private PartRenditions $renditions, private Queue $queue, private Clock $clock ) {}

	/**
	 * Queue one batch's jobs, each due once a runner the earlier release started has stopped, and none twice.
	 *
	 * @since 1.7.0
	 *
	 * @param int $after The last part ID the batch before read, or 0 for the first.
	 * @param int $most  How many parts a batch reads.
	 * @return array{queued: int, last: int|null} How many parts' jobs were asked for, and the last ID read, or null
	 *                                            when no part is left after the batch.
	 */
	public function after( int $after, int $most ): array {
		// The IDs alone, in order: only the batch's parts are loaded (PERF-7, D-1774).
		$offered = array_values( array_filter( DrawnParts::ids( $this->kits ), static fn( int $part ): bool => $part > $after ) );
		$batch   = array_slice( $offered, 0, max( 1, $most ) );
		return array(
			'queued' => self::queue( $this->queue, $this->clock, array() === $batch ? array() : $this->renditions->missing( ...$batch ) ),
			'last'   => count( $offered ) > count( $batch ) ? $batch[ count( $batch ) - 1 ] : null,
		);
	}

	/**
	 * Queue these parts' index jobs, each due AFTER_UPDATE seconds on, and none twice: the update's step and the whole
	 * shop's ask both queue them so (D-378).
	 *
	 * @since 1.7.0
	 *
	 * @param Queue     $queue Where the jobs wait.
	 * @param Clock     $clock The time.
	 * @param list<int> $parts The parts.
	 * @return int How many were asked for.
	 */
	public static function queue( Queue $queue, Clock $clock, array $parts ): int {
		$due = $clock->now()->getTimestamp() + IndexJobs::AFTER_UPDATE;
		foreach ( $parts as $part ) {
			$queue->scheduleDistinct( $due, IndexJobs::JOB_PART, array( 'part' => $part ) );
		}
		return count( $parts );
	}
}
