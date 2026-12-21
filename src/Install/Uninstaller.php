<?php
/**
 * Uninstall.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use CreativeBranding\SkateboardBuilder\Support\LocalDisk;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PhotoReadingNames;
use CreativeBranding\SkateboardBuilder\Support\PhotoReadings;
use CreativeBranding\SkateboardBuilder\Support\ReviewLockKey;
use CreativeBranding\SkateboardBuilder\Support\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes everything the plugin made: the three tables (saved builds with them), the spec tables and from 1.9.0
 * shoppers' graphics' records, every option and transient, the scheduled actions, the object-cache group and the
 * network's cached update manifest. Per site on a network. Never touches products or orders: order item meta is part
 * of the shop's records (spec: Uninstall).
 */
final class Uninstaller {

	/**
	 * How many users' IDs one query reads when the saved views are taken out.
	 */
	private const USERS_PAGE = 200;

	/**
	 * How many attachments' IDs one query reads when the photo readings are taken out of a persistent object cache.
	 */
	private const PHOTOS_PAGE = 1000;

	/**
	 * Uninstall every site.
	 *
	 * @since 0.1.0
	 */
	public static function run(): void {
		NetworkFile::remove();
		foreach ( Options::siteTransients() as $transient ) {
			delete_site_transient( $transient );
		}
		if ( is_multisite() ) {
			Sites::each( array( self::class, 'site' ) );
			return;
		}
		self::site();
	}

	/**
	 * Uninstall the current site.
	 *
	 * @since 0.1.0
	 */
	public static function site(): void {
		global $wpdb;

		self::deletePosts();

		foreach ( array_reverse( Tables::all() ) as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', Tables::name( $table ) ) );
		}

		foreach ( Options::names() as $option ) {
			delete_option( $option );
		}
		// Each line's hold a request that stopped left behind, named by its order and line (D-2830).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( ReviewLockKey::PREFIX ) . '%' ) ) as $hold ) {
			delete_option( (string) $hold );
		}
		// Every transient the options table holds, by prefix, through delete_transient(). A persistent object cache
		// keeps them in its own transient group instead, which the flush below does not reach: the photo readings are
		// taken out of it by their photos' IDs (`deletePhotoReadings()`, D-2071); each other stays until its own expiry,
		// as docs/PRIVACY.md's table gives it, and holds nothing about a person (D-2019).
		$prefix = '_transient_' . Options::TRANSIENT_PREFIX;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$names = $wpdb->get_col( $wpdb->prepare( 'SELECT option_name FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( $prefix ) . '%' ) );
		foreach ( $names as $name ) {
			delete_transient( substr( (string) $name, strlen( '_transient_' ) ) );
		}
		// A timeout whose value row is already gone.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_timeout_' . Options::TRANSIENT_PREFIX ) . '%' ) );

		self::deletePhotoReadings();
		self::deleteMeta();

		ErasedTimes::delete();
		self::deletePreferences();
		// The folder before the queue: it holds shoppers' images and print files, and nothing would be left to delete
		// them if clearing the queue stopped the uninstall (the whole pass's ALL-G-1, D-2838).
		self::deleteUploads();
		self::deleteJobs();

		// Not every object cache can flush one group; where it cannot, the plugin's entries expire on their own.
		if ( wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( Options::CACHE_GROUP );
		}
	}

	/**
	 * Delete the plugin's posts: the spec tables, the shoppers' graphics and any type under its prefix.
	 */
	private static function deletePosts(): void {
		// The spec tables first, every one, whatever its state: deleting a post fires hooks, and nothing they write
		// may outlive the options and actions removed below. The type is not registered during uninstall, so the
		// statuses are named. With the plugin's own types, any under its prefix: a later release's, left by a rollback
		// to this one, goes too, as the meta does (UPD-8, D-2280). A post that is not deleted, refused by a plugin's
		// `pre_delete_post` or by the database, is passed over from then on, so each page deletes a post or sets one
		// aside and the walk ends (the 1.9.0 audit's ALL-A-1, D-2375).
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found   = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT post_type FROM %i WHERE post_type LIKE %s', $wpdb->posts, $wpdb->esc_like( 'cbuild_' ) . '%' ) );
		$types   = array_values( array_unique( array_merge( Options::postTypes(), array_map( 'strval', $found ) ) ) );
		$refused = array();
		do {
			$query  = new \WP_Query(
				array(
					'post_type'      => $types,
					'post_status'    => array_keys( get_post_stati() ),
					'posts_per_page' => 100,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'orderby'        => 'none',
					// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Uninstall's own walk: only the posts a plugin refused to delete, a handful at most.
					'post__not_in'   => $refused,
				)
			);
			$tables = is_array( $query->posts ) ? $query->posts : array();
			foreach ( $tables as $table ) {
				if ( is_int( $table ) && ! wp_delete_post( $table, true ) instanceof \WP_Post ) {
					$refused[] = $table;
				}
			}
		} while ( array() !== $tables );
	}

	/**
	 * Take the photo readings out of a persistent object cache, where the options table's delete above does not reach
	 * them: each is named by its photo's attachment ID (`PhotoReadings::all()`), so each attachment's six names are
	 * deleted, a page of IDs to a query and one call to the cache, however many photos the shop has (D-2071). A
	 * photo already deleted from the Media Library is not listed: its readings end at their own time, 30 days at most.
	 */
	private static function deletePhotoReadings(): void {
		global $wpdb;
		if ( ! wp_using_ext_object_cache() ) {
			return;
		}
		$after = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$photos = $wpdb->get_col( $wpdb->prepare( 'SELECT ID FROM %i WHERE post_type = %s AND ID > %d ORDER BY ID LIMIT %d', $wpdb->posts, 'attachment', $after, self::PHOTOS_PAGE ) );
			$names  = array();
			foreach ( $photos as $photo ) {
				$after = (int) $photo;
				foreach ( PhotoReadings::all() as $kind ) {
					$names[] = PhotoReadingNames::kept( $kind, $after );
					$names[] = PhotoReadingNames::seen( $kind, $after );
				}
			}
			if ( array() !== $names ) {
				wp_cache_delete_multiple( $names, 'transient' );
			}
			$read = count( $photos );
		} while ( self::PHOTOS_PAGE === $read );
	}

	/**
	 * Take the plugin's post meta off every post: its own keys, and then any other key under its prefix, since a
	 * release rolled back to, then uninstalled, names only its own keys, and a later release's would stay (UPD-7,
	 * D-2036). A key kept on an order is left, with the order.
	 */
	private static function deleteMeta(): void {
		global $wpdb;
		$like = $wpdb->esc_like( '_cbuild_' ) . '%';
		// An order's own meta stays with the order, the shop's record, as docs/PRIVACY.md says: where orders are posts
		// (HPOS off, or its sync on), the prefix would take `_cbuild_graphic_waiting_sent` off them (the release audit's
		// UPD-7, D-2838). The keys found on an order, a refund or a checkout's draft are left on every post.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$kept = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT m.meta_key FROM %i m INNER JOIN %i p ON p.ID = m.post_id WHERE m.meta_key LIKE %s AND p.post_type IN ( %s, %s, %s )', $wpdb->postmeta, $wpdb->posts, $like, 'shop_order', 'shop_order_refund', 'shop_order_placehold' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$keys = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT meta_key FROM %i WHERE meta_key LIKE %s', $wpdb->postmeta, $like ) );
		foreach ( array_diff( array_unique( array_merge( Options::metaKeys(), array_map( 'strval', $keys ) ) ), array_map( 'strval', $kept ) ) as $key ) {
			delete_post_meta_by_key( $key );
		}
	}

	/**
	 * Take the plugin's saved views out of each user's preferences on this site: its own scopes, `<scope>/<screen>`,
	 * in core's `{prefix}persisted_preferences` (D-580). The editor's scopes stay, and the meta goes once nothing is
	 * left in it but the time it was last changed.
	 */
	private static function deletePreferences(): void {
		global $wpdb;
		$key  = $wpdb->get_blog_prefix() . 'persisted_preferences';
		$mine = Options::PREFERENCES_SCOPE . '/';
		// Every user's ID first, then the changes: a user whose meta goes drops out of the query, so changing the meta
		// between pages would move later users onto pages already read, and they would be skipped (M15's audit).
		$users = array();
		$page  = 1;
		do {
			$found = get_users(
				array(
					'blog_id'     => 0,
					'meta_key'    => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- once, at uninstall.
					'fields'      => 'ID',
					'number'      => self::USERS_PAGE,
					'paged'       => $page,
					'orderby'     => 'ID',
					'count_total' => false,
				)
			);
			array_push( $users, ...array_filter( array_map( 'intval', $found ), static fn( int $id ): bool => $id > 0 ) );
			++$page;
			$read = count( $found );
		} while ( self::USERS_PAGE === $read );
		foreach ( $users as $user ) {
			$saved = get_user_meta( $user, $key, true );
			if ( ! is_array( $saved ) ) {
				continue;
			}
			// No `mixed`: PHP 7.4 reads it as a class, and the uninstall runs there too (S13-1).
			$kept = array_filter( $saved, static fn( $scope ): bool => ! is_string( $scope ) || ! str_starts_with( $scope, $mine ), ARRAY_FILTER_USE_KEY );
			if ( count( $kept ) === count( $saved ) ) {
				continue;
			}
			if ( array() === array_diff_key( $kept, array( '_modified' => true ) ) ) {
				delete_user_meta( $user, $key );
			} else {
				update_user_meta( $user, $key, $kept );
			}
		}
	}

	/**
	 * Delete the plugin's folder in this site's uploads folder: the layers' renditions, the composed pictures and from
	 * 1.9.0 shoppers' graphics in its `graphics/` folder (spec: Uninstall). Nothing in it is in the Media Library, and nothing else is in it. WordPress's direct
	 * filesystem is used whatever the site's filesystem method: the folder is the web server's own uploads.
	 */
	private static function deleteUploads(): void {
		$uploads = wp_get_upload_dir();
		$base    = $uploads['basedir'] ?? '';
		if ( ! is_string( $base ) || '' === $base || ! is_dir( $base . '/' . Options::UPLOADS_FOLDER ) ) {
			return;
		}
		LocalDisk::open()->rmdir( $base . '/' . Options::UPLOADS_FOLDER, true );
	}

	/**
	 * Delete every Action Scheduler action in the plugin's group, whatever its status, through Action Scheduler when
	 * it is loaded, then straight from its tables for what the store leaves or when it is not loaded (D-024): a shop removing WooCommerce too deactivates the
	 * builder first, then WooCommerce, then deletes both, so this often runs with no Action Scheduler loaded.
	 * Unscheduling alone would only mark pending actions cancelled and leave their rows and logs.
	 *
	 * @since 0.1.0
	 */
	public static function deleteJobs(): void {
		if ( ! Sites::hasQueueTables() ) {
			// A site of a network that was never loaded has no Action Scheduler tables, and so no action of the plugin's.
			return;
		}
		if ( class_exists( 'ActionScheduler' ) && \ActionScheduler::is_initialized() ) {
			$store = \ActionScheduler::store();
			// The plugin's group and the import's expiry's, which has one of its own (D-1767).
			foreach ( QueueGroups::all() as $group ) {
				QueueGroups::clear( $store, $group );
			}
		}
		// The store deletes actions and their logs, never a group's own row, so the SQL always finishes the job; with
		// no Action Scheduler loaded it does all of it.
		self::deleteJobsBySql();
	}

	/**
	 * Delete each of the plugin's groups' actions, their logs and the group row from Action Scheduler's tables, when
	 * the tables exist: its own group and, from 1.7.0, the import's expiry's (D-1767). The one place the plugin writes
	 * another plugin's tables (D-024).
	 *
	 * @since 0.1.0
	 */
	public static function deleteJobsBySql(): void {
		global $wpdb;
		$actions = $wpdb->prefix . 'actionscheduler_actions';
		$groups  = $wpdb->prefix . 'actionscheduler_groups';
		$logs    = $wpdb->prefix . 'actionscheduler_logs';
		if ( ! Sites::hasQueueTables() ) {
			return;
		}
		foreach ( QueueGroups::all() as $group ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall; nothing to cache.
			$groupId = $wpdb->get_var( $wpdb->prepare( 'SELECT group_id FROM %i WHERE slug = %s', $groups, $group ) );
			if ( ! is_numeric( $groupId ) ) {
				continue;
			}
			$wpdb->query( $wpdb->prepare( 'DELETE l FROM %i l INNER JOIN %i a ON a.action_id = l.action_id WHERE a.group_id = %d', $logs, $actions, (int) $groupId ) );
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE group_id = %d', $actions, (int) $groupId ) );
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE group_id = %d', $groups, (int) $groupId ) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			// Action Scheduler keeps a group's ID in the object cache for ten minutes (4.1.0 in WooCommerce 11.2.2,
			// classes/data-stores/ActionScheduler_DBStore.php:15, :344). On a persistent cache a reinstall inside that
			// time would file its actions under the row just deleted, where nothing finds them by group.
			wp_cache_delete( $group, 'action_scheduler_groups' );
		}
	}

	/**
	 * The plugin's tables, for `wpmu_drop_tables` when a network site is deleted (D-025).
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $tables Tables WordPress will drop.
	 * @return mixed
	 */
	public static function siteTables( $tables ) {
		if ( ! is_array( $tables ) ) {
			return $tables;
		}
		foreach ( Tables::all() as $table ) {
			$tables[] = Tables::name( $table );
		}
		return $tables;
	}
}
