<?php
/**
 * The migration that queues the layer images' missing renditions.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Reindex;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Queues the index job of every part the picture draws whose layer image has not one resized copy, so an update makes
 * them with nobody saving a part (Cowork's recheck of 0.7.0, N1; D-214). A site that ran 0.7.0-rc.1 lost some; a site
 * from before 0.7.0 has no layer images and queues nothing. Each job makes its part's copies in the background, as a
 * save's does. From 1.7.0 it reads BATCH parts a run and saves its place (S14-2). Run again, it queues only what is
 * still missing, and a job already waiting is not queued twice.
 *
 * @since 0.8.0
 */
final class RenditionsMigration implements Migration {

	/**
	 * Constructor.
	 *
	 * @since 0.8.0
	 * @since 1.7.0 $batch, BATCH unless a test sets fewer.
	 *
	 * @param Closure(): Reindex $index  Queues the jobs of the parts whose layer images have no copies, built when the
	 *                                   migration runs: the registry is built on any request that checks the version.
	 * @param Logger             $logger Where how many were queued is written.
	 * @param int                $batch  How many parts a run reads.
	 */
	public function __construct( private Closure $index, private Logger $logger, private int $batch = self::BATCH ) {}

	/**
	 * How many parts a run reads, so a shop with thousands of drawn parts updates in runs that each end well inside a
	 * request, and a run cut short starts again where the last one stopped (S14-2, O6).
	 *
	 * @since 1.7.0
	 */
	public const int BATCH = 200;

	/**
	 * The key, recorded in `cbuild_migrations` once done.
	 *
	 * @since 0.8.0
	 */
	public function key(): string {
		return 'layer_renditions_1';
	}

	/**
	 * Queue one batch's jobs, from where the run before stopped: it reads each image's stored pixels and opens no file.
	 *
	 * @since 0.8.0
	 * @since 1.7.0 In batches of BATCH parts, by the cursor (S14-2).
	 *
	 * @param Cursor $cursor The last part ID read, or the start.
	 */
	public function run( Cursor $cursor ): Cursor {
		$read = ( $this->index )()->requestRenditionsAfter( (int) $cursor->position, $this->batch );
		if ( $read['queued'] > 0 ) {
			$this->logger->log( Logger::INFO, 'Queued the index job of each part whose layer image has no resized copies.', array( 'parts' => $read['queued'] ) );
		}
		return null === $read['last'] ? Cursor::done() : Cursor::at( $read['last'] );
	}
}
