<?php
/**
 * Action Scheduler's three tables, by their names without the site's prefix.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one list of Action Scheduler's tables (the 1.13.0 whole read's W5-6, D-3912): `Sites::hasQueueTables()` asks
 * whether a site has each, and `Uninstaller::deleteJobsBySql()` deletes the plugin's rows from them. Both shipped and
 * gain no constant (D-1351), so it is a class of its own. `uninstall.php` loads this file on PHP 7.4 too, so its
 * constants are untyped (gate 39). Action Scheduler names the tables; the plugin only reads them.
 *
 * @since 1.13.0
 */
final class QueueTables {

	/**
	 * The actions.
	 *
	 * @since 1.13.0
	 */
	public const ACTIONS = 'actionscheduler_actions';

	/**
	 * The groups.
	 *
	 * @since 1.13.0
	 */
	public const GROUPS = 'actionscheduler_groups';

	/**
	 * The actions' logs.
	 *
	 * @since 1.13.0
	 */
	public const LOGS = 'actionscheduler_logs';

	/**
	 * All three.
	 *
	 * @since 1.13.0
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array( self::ACTIONS, self::GROUPS, self::LOGS );
	}
}
