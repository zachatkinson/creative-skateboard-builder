<?php
/**
 * The Action Scheduler groups the plugin files its actions in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's own group and, from 1.7.0, the import's expiry's (D-1767), for the uninstall to delete. Plain PHP 7.4:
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
		return array( Options::QUEUE_GROUP, ImportExpiry::GROUP );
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
		do {
			$ids = $store->query_actions(
				array(
					'group'    => $group,
					'status'   => '',
					'per_page' => 500,
				)
			);
			$ids = is_array( $ids ) ? $ids : array();
			foreach ( $ids as $id ) {
				$store->delete_action( is_scalar( $id ) ? (string) $id : '' );
			}
			$more = count( $ids ) === 500;
		} while ( $more );
	}
}
