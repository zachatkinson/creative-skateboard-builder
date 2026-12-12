<?php
/**
 * The Action Scheduler groups the plugin files its actions in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's own group and, from 1.7.0, the upkeep jobs' (D-1767, D-1773), for the uninstall to delete. Plain PHP 7.4:
 * `uninstall.php` requires it below the floors with the rest it loads (D-1478).
 *
 * @since 1.7.0
 */
final class QueueGroups {

	/**
	 * The groups' slugs.
	 *
	 * @since 1.7.0
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		// From 1.10.0 the print file's too (UPD-6, D-2835).
		return array( Options::QUEUE_GROUP, Upkeep::GROUP, GraphicLineKeys::PRINT_GROUP );
	}

	/**
	 * Delete every action of one group, whatever its status, through Action Scheduler's store, 500 at a time.
	 *
	 * @since 1.7.0
	 *
	 * @param \ActionScheduler_Store $store The store.
	 * @param string                 $group The group's slug.
	 */
	public static function clear( \ActionScheduler_Store $store, string $group ): void {
		QueuePages::drain(
			static fn() => $store->query_actions(
				array(
					'group'    => $group,
					'status'   => '',
					'per_page' => QueuePages::PAGE,
				)
			),
			static fn( string $id ) => $store->delete_action( $id )
		);
	}
}
