<?php
/**
 * The previous release's classes each kind of request has loaded, measured where the update can meet them (D-1352).
 *
 * A class the previous release has loaded stays its own for the rest of the request, even once the update has put this
 * release's files in place: so this release's code may call on it only what the previous release had. A class it has not
 * loaded by the moment the files are swapped comes from this release's files. `tools/upgrade.sh` puts this file in
 * `wp-content/mu-plugins` for the update's step alone, and takes it away as the run ends. It records the plugin's
 * declared classes:
 *   - `update`: in the update's own request, at `upgrader_pre_install` and at `upgrader_source_selection`, the last
 *     filter before the plugin's folder is emptied (wp-admin/includes/class-wp-upgrader.php:587, :632 and :681 in
 *     WordPress 7.1.5);
 *   - `queue`: after each job the queue runner runs (`action_scheduler_after_execute`, WooCommerce 11.3.1,
 *     packages/action-scheduler/classes/abstracts/ActionScheduler_Abstract_QueueRunner.php:110), as a cron request that
 *     runs the queue can also update the plugin;
 *   - `rest`: after a request to one of the plugin's routes is answered (`rest_post_dispatch`,
 *     wp-includes/rest-api/class-wp-rest-server.php:464);
 *   - `screens`, and joined to `admin`: at the foot of an admin screen tools/upgrade/screens.mjs opens, flagged with
 *     `cbuild_measure=1` (`admin_footer`, wp-admin/admin-footer.php), so the screens that build the admin's form, the
 *     Build tab, the Part specs panel, the Builder settings and the Builder page's tabs, are in the measure that holds
 *     never-loaded.json's exemptions (B11, D-1540).
 * Each kind is a list of class names in `tmp/upgrade/loaded-<kind>.json` of the checkout, joined with what it held. A
 * request is heard only while it runs the previous release, named in `tmp/upgrade/loaded-from.txt`, and that release's
 * files are still in place: a request that began on this release, or that hears a hook once the update has swapped
 * the files, would record this release's classes, which say nothing of the previous one's (CI's run 47152979296).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions -- the upgrade's run in wp-env, never the plugin.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Join the plugin's classes declared now to the kind's list.
 *
 * @param string $kind `update`, `queue`, `rest`, `screens` or `admin`.
 */
function cbuild_loaded_record( string $kind ): void {
	if ( ! cbuild_loaded_on_previous() ) {
		return;
	}
	$file = WP_PLUGIN_DIR . '/creative-skateboard-builder/tmp/upgrade/loaded-' . $kind . '.json';
	$now  = array_filter( get_declared_classes(), static fn( string $c ): bool => str_starts_with( $c, 'CreativeBranding\\SkateboardBuilder\\' ) );
	// Read, joined and written back under an exclusive lock: a queue runner a page request started records beside WP-CLI's,
	// and two writers at once used to lose one's classes, letting a never-loaded class pass unrecorded (F7, D-1527).
	$handle = fopen( $file, 'c+' );
	if ( false === $handle ) {
		return;
	}
	try {
		if ( ! flock( $handle, LOCK_EX ) ) {
			return;
		}
		$was = json_decode( (string) stream_get_contents( $handle ), true );
		$all = array_values( array_unique( array_merge( is_array( $was ) ? array_filter( $was, 'is_string' ) : array(), $now ) ) );
		sort( $all );
		ftruncate( $handle, 0 );
		rewind( $handle );
		fwrite( $handle, (string) wp_json_encode( $all, JSON_PRETTY_PRINT ) );
		fflush( $handle );
		flock( $handle, LOCK_UN );
	} finally {
		fclose( $handle );
	}
}

/**
 * Whether this request runs the previous release and its files are still in place: the release that loaded here is
 * the one named, and its main file on disk still says so.
 */
function cbuild_loaded_on_previous(): bool {
	$named = WP_PLUGIN_DIR . '/creative-skateboard-builder/tmp/upgrade/loaded-from.txt';
	$from  = is_readable( $named ) ? trim( (string) file_get_contents( $named ) ) : '';
	if ( '' === $from || ! defined( 'CBUILD_VERSION' ) || CBUILD_VERSION !== $from || ! defined( 'CBUILD_FILE' ) || ! is_readable( (string) CBUILD_FILE ) ) {
		return false;
	}
	return get_file_data( (string) CBUILD_FILE, array( 'version' => 'Version' ) )['version'] === $from;
}

add_filter(
	'upgrader_pre_install',
	static function ( mixed $response ): mixed {
		cbuild_loaded_record( 'update' );
		return $response;
	},
	PHP_INT_MAX
);
add_filter(
	'upgrader_source_selection',
	static function ( mixed $source ): mixed {
		cbuild_loaded_record( 'update' );
		return $source;
	},
	PHP_INT_MAX
);
add_action(
	'action_scheduler_after_execute',
	static function (): void {
		cbuild_loaded_record( 'queue' );
	},
	PHP_INT_MAX
);
add_action(
	'admin_footer',
	static function (): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the harness's flag, read for no action.
		if ( isset( $_GET['cbuild_measure'] ) ) {
			cbuild_loaded_record( 'screens' );
			cbuild_loaded_record( 'admin' );
		}
	},
	PHP_INT_MAX
);
add_filter(
	'rest_post_dispatch',
	static function ( mixed $response, mixed $server, mixed $request ): mixed {
		if ( $request instanceof WP_REST_Request && str_starts_with( $request->get_route(), '/cbuild/' ) ) {
			cbuild_loaded_record( 'rest' );
		}
		return $response;
	},
	PHP_INT_MAX,
	3
);
