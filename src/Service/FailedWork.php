<?php
/**
 * The plugin's background work, as it stands.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\ReindexStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the plugin's background work once for Site Health and the Catalogue check alike: the reindex's state, the
 * import's, and how many jobs failed since the last reindex finished, which read every part again (the cohesion
 * review's C-52, D-1235).
 *
 * @since 1.7.0
 */
final class FailedWork {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param ReindexStore $reindex Where the reindex is.
	 * @param Queue        $queue   The background queue.
	 * @param ImportStore  $import  The import in hand.
	 */
	public function __construct( private ReindexStore $reindex, private Queue $queue, private ImportStore $import ) {}

	/**
	 * The work as it stands.
	 *
	 * @since 1.7.0
	 *
	 * @return array{reindex: ReindexState|null, import: ImportState|null, failed: int}
	 */
	public function read(): array {
		$reindex = ReindexState::fromArray( $this->reindex->load() );
		return array(
			'reindex' => $reindex,
			'import'  => ImportState::fromArray( $this->import->load() ),
			'failed'  => $this->queue->failed( self::since( $reindex ) ),
		);
	}

	/**
	 * The moment failed jobs count from: when the last reindex finished, or the beginning when none has.
	 *
	 * @since 1.7.0 From `Health` (0.3.0).
	 *
	 * @param ReindexState|null $reindex The reindex's state.
	 * @return int A UTC timestamp, 0 for the beginning.
	 */
	public static function since( ?ReindexState $reindex ): int {
		return ReindexState::DONE === $reindex?->phase ? ( $reindex->finishedAt ?? 0 ) : 0;
	}
}
