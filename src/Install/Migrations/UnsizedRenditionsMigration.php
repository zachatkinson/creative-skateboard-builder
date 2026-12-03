<?php
/**
 * The migration that queues the renditions 1.1.0 never made of a part that gives no size.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Port\RenditionBatches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Until 1.2.0 a part with no spec in the index got no resized copy of its layer image, and nothing counted it missing:
 * on the demo, every grip that gives no size (issue #129, D-371). 1.2.0 counts them, so this step, the 0.8.0 step run
 * again under a key of its own, queues each such part's index job, which makes its copies in the background (D-373).
 * The update's request reads each image's stored pixels and opens no file; on a shop with nothing missing it queues
 * nothing and says nothing.
 *
 * @since 1.2.0
 */
final class UnsizedRenditionsMigration implements Migration {

	/**
	 * Constructor.
	 *
	 * @since 1.2.0
	 *
	 * @param Closure(): Reindex                 $index  Queues the jobs of the parts whose layer images have no copies, built when the
	 *                                                   migration runs.
	 * @param Logger                             $logger Where how many were queued is written.
	 * @param (Closure(): RenditionBatches)|null $batches @since 1.7.0. Queues one batch's jobs; null only while a 1.6.0
	 *                                                container builds the step, as `RenditionsMigration` (D-1352).
	 */
	public function __construct( private Closure $index, private Logger $logger, private ?Closure $batches = null ) {}

	/**
	 * The key, recorded in `cbuild_migrations` once done.
	 *
	 * @since 1.2.0
	 */
	public function key(): string {
		return 'layer_renditions_2';
	}

	/**
	 * Queue one batch's jobs, as 0.8.0's step does, from where the run before stopped (S14-2).
	 *
	 * @since 1.2.0
	 * @since 1.7.0 In batches, by the cursor.
	 *
	 * @param Cursor $cursor The last part ID read, or the start.
	 */
	public function run( Cursor $cursor ): Cursor {
		return ( new RenditionsMigration( $this->index, $this->logger, $this->batches ) )->run( $cursor );
	}
}
