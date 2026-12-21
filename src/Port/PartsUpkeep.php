<?php
/**
 * The background upkeep of the parts table.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The two jobs that look after the parts table (the 1.6.0 audit's S12-3 and S12-10; PERF-1, PERF-11, D-1773), and
 * what they go by. Their names are here, beside the queue's port, because the rows that ask for them, the hooks that
 * run them and the deactivation that cancels them are in three layers that share only the ports. A class of its own:
 * `Support\Options` shipped in 1.6.0 and takes no new constant (D-1351).
 *
 * @since 1.7.0
 */
final class PartsUpkeep {

	/**
	 * The job that reads again, in the background, the rows a brand's or an attribute's term edit aged. Its one
	 * argument is the last part it read, so each run takes the next batch.
	 *
	 * @since 1.7.0
	 */
	public const REFILL = 'cbuild_refill_parts';

	/**
	 * The daily job that deletes the rows no request has read for a day.
	 *
	 * @since 1.7.0
	 */
	public const PURGE = 'cbuild_purge_parts';

	/**
	 * How far back a term edit sets each row's read time, in seconds: two hours, past the most any row is believed
	 * for (an hour, and up to 59 minutes more by its ID, D-116), so every row is read again before it is used.
	 *
	 * @since 1.7.0
	 */
	public const AGED = 7200;

	/**
	 * How long a row is kept unread before the daily job deletes it, in seconds: a day. Not `Domain\Time\Day::SECONDS`:
	 * `uninstall.php` loads this file below the PHP floor, where a typed constant does not parse (gate 39), and a row's
	 * lifetime is its own choice that happens to be a day (D-3323, the 1.13.0 release audit's DOM-21).
	 *
	 * @since 1.7.0
	 */
	public const UNREAD = 86400;

	/**
	 * How many parts a run reads again, or rows it deletes at a time.
	 *
	 * @since 1.7.0
	 */
	public const BATCH = 200;
}
