<?php
/**
 * The Action Scheduler group of the plugin's upkeep jobs.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The jobs 1.7.0 adds that 1.6.0 has no callback for, and the group they are filed in: not the plugin's, whose failed
 * actions 1.6.0's Site Health counts, so a job left pending by a rollback does not show there as failed (UPD-3, D-1767,
 * D-1773). Plain PHP 7.4 in its constant: `uninstall.php` loads this file below the floors (D-1478).
 *
 * @since 1.7.0
 */
final class Upkeep {

	/**
	 * The group's slug.
	 *
	 * @since 1.7.0
	 */
	public const GROUP = 'creative-skateboard-builder-upkeep';

	/**
	 * The jobs filed in the group, which deactivation cancels with the plugin's own.
	 *
	 * @since 1.7.0
	 *
	 * @return list<string>
	 */
	public static function jobs(): array {
		return array( ImportExpiry::JOB, PartsUpkeep::REFILL, PartsUpkeep::PURGE, GraphicJobs::PURGE );
	}
}
