<?php
/**
 * The job that deletes shoppers' graphics on the retention.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A daily job in the upkeep group (`Upkeep`), queued once with the first upload, which deletes each graphic its
 * retention has run out for (spec: Your own graphic, Retention).
 *
 * @since 1.9.0
 */
final class GraphicJobs {

	/**
	 * The job's hook.
	 *
	 * @since 1.9.0
	 */
	public const PURGE = 'cbuild_purge_graphics';

	/**
	 * How often it runs, in seconds: a day. Not `Domain\Time\Day::SECONDS`: `uninstall.php` loads this file below the
	 * PHP floor, where a typed constant does not parse (gate 39), and a job's interval is its own choice that happens to
	 * be a day (D-3323, the 1.13.0 release audit's DOM-21).
	 *
	 * @since 1.9.0
	 */
	public const EVERY = 86400;

	/**
	 * How many graphics it reads at a time.
	 *
	 * @since 1.9.0
	 */
	public const BATCH = 200;

	/**
	 * How many batches one run reads at most; the run queues the next from where it stopped (audit #5, D-2223).
	 *
	 * @since 1.9.0
	 */
	public const PAGES = 10;
}
