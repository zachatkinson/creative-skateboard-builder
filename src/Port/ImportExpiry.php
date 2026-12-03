<?php
/**
 * The job that forgets a waiting import at its hour.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The queue's job that forgets a waiting import, and the ID of the user who sent its file, once its hour has passed
 * with nothing reading it (the 1.6.0 audit's S9-4, D-1584). Its name is here, beside the queue's port, because the
 * import that queues it, the hook that runs it and the deactivation that cancels it are in three layers that share
 * only the ports. A class of its own: `Support\Options` and `Service\SpecImport` shipped in 1.6.0 and take no new
 * constant (D-1351).
 *
 * @since 1.7.0
 */
final class ImportExpiry {

	/**
	 * The job's name. Not `cbuild_import`: a pending action on that hook tells `SpecImport::resume()` and Site Health
	 * that a batch is queued (D-1322).
	 *
	 * @since 1.7.0
	 */
	public const JOB = 'cbuild_import_expiry';

	/**
	 * The Action Scheduler group the job is filed in: not the plugin's, which 1.6.0's Site Health counts the failed
	 * actions of, and where 1.6.0 has no callback for it after a rollback (UPD-3, D-1767).
	 *
	 * @since 1.7.0
	 */
	public const GROUP = 'creative-skateboard-builder-expiry';

	/**
	 * How long a waiting import is kept, in seconds: an hour. The job runs a second after (D-1584).
	 *
	 * @since 1.7.0
	 */
	public const KEEP = 3600;
}
