<?php
/**
 * The build a customer saved last, in `cbuild_builds`.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Port\LastSavedBuild;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row's UUID by the customer's index, then that build through the store, which reads a row as a build in one
 * place (the release audit's ALL-D-4, D-3026): two reads of one row, where the list read up to a hundred.
 *
 * @since 1.10.0
 */
final class LastSavedBuildRepository implements LastSavedBuild {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param SavedBuildStore $store The customers' saved builds.
	 */
	public function __construct( private SavedBuildStore $store ) {}

	/**
	 * The customer's build saved last, or null where they have none.
	 *
	 * @since 1.10.0
	 *
	 * @param int $user The customer's user ID.
	 */
	public function last( int $user ): ?SavedBuild {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A repository: SQL lives here (docs/STANDARDS.md). The plugin's own table, read once a request for the deck step; a cache over it would be a second thing to keep current.
		$uuid = $wpdb->get_var( $wpdb->prepare( 'SELECT uuid FROM %i WHERE user_id = %d ORDER BY updated_at DESC, id DESC LIMIT 1', Tables::builds(), $user ) );
		if ( ! is_string( $uuid ) ) {
			return null;
		}
		return $this->store->find( $user, $uuid );
	}
}
