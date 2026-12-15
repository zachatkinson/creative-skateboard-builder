<?php
/**
 * Where failed background jobs are listed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Action Scheduler's list of failed jobs, which Site Health's jobs test and the Catalogue check's background work both
 * lead to: each wrote the address (the 1.11.0 release audit's D-10, D-3561). A class of its own, as the previous
 * release ships both readers (docs/STANDARDS.md: Members across an update).
 *
 * @since 1.11.0
 */
final class FailedJobs {

	/**
	 * The list's address, from the admin's root.
	 *
	 * @since 1.11.0
	 */
	public const string ADDRESS = 'admin.php?page=wc-status&tab=action-scheduler&status=failed';
}
