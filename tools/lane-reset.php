<?php
/**
 * `bash tools/lane.sh <n> reset`'s work on one site, run there by `wp eval-file` (tools/lane-reset.sh, D-2601).
 *
 * A lane's sites live for days, and what the suites leave on them builds up: S1 found 264 shoppers' graphics on lane 1
 * against the site's 200 no order holds (`graphic_site_count`), so every upload was refused as full, and a lane that
 * ran several projects met the hour's upload cap (D-2260). The reset empties, between groups:
 *
 * - the shoppers' graphics no order holds, each deleted with its post, whose deletion takes its files (D-2272); an
 *   order's graphic is kept, as the order's lines read it;
 * - the rate counts: the upload, placement and minute counts, every one a `CacheTally` row (its transients, or its
 *   object cache group where the site has one);
 * - the other transients that hold back by time: a log line written once an hour, and the renditions' wait after a
 *   failure.
 *
 * Nothing else: a kit's draft, a part's refusals and the photo readings are no count.
 *
 * A transient is a row of the options table only where the site has no persistent object cache; with one it is an
 * entry of the cache's `transient` group and has no row (D-3070). So each transient the reset can name goes by
 * `delete_transient()`, which takes it off wherever it lives: the count rows, the renditions' wait, and the log keys
 * that are whole names (`cbuild_lane_reset_logged()`). A log key that ends in a kit's ID, a failure's hash or a
 * rendition's step is found by its row, so under a persistent cache it stays until its hour ends: WordPress's cache has
 * no list of its keys, and emptying the `transient` group would take the kit's draft and every other plugin's.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

use CreativeBranding\SkateboardBuilder\Adapter\CacheTally;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! function_exists( 'cbuild_lane_reset' ) ) {
	/**
	 * The once-an-hour log keys that are whole names, each a `cbuild_logged_<key>` transient. LogKeysDocsTest holds
	 * the list to the keys `src/` writes.
	 *
	 * @return list<string>
	 */
	function cbuild_lane_reset_logged(): array {
		return array(
			'graphic_file_not_deleted',
			'graphic_name_key_changed',
			'graphic_no_editor',
			'graphic_no_folder',
			'graphic_no_space',
			'graphic_not_deleted',
			'graphic_not_recorded',
			'graphic_not_saved',
			'graphic_site_full',
			'graphic_view_not_saved',
			'graphic_view_resize',
		);
	}

	/**
	 * Empties the site's graphics no order holds and its rate transients.
	 *
	 * @return array{graphics: int, counts: int, held: int}
	 */
	function cbuild_lane_reset(): array {
		global $wpdb;
		$graphics = get_posts(
			array(
				'post_type'      => GraphicKeys::POST_TYPE,
				'post_status'    => 'private',
				'post_parent'    => 0,
				'fields'         => 'ids',
				'posts_per_page' => -1,
			)
		);
		foreach ( $graphics as $id ) {
			wp_delete_post( (int) $id, true );
		}
		$counts = 0;
		for ( $bucket = 0; $bucket < CacheTally::BUCKETS; $bucket++ ) {
			$counts += delete_transient( Options::TRANSIENT_PREFIX . 'rate_' . $bucket ) ? 1 : 0;
		}
		if ( wp_using_ext_object_cache() && function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( Options::CACHE_GROUP );
		}
		$held   = 0;
		$logged = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_transient_' . Options::TRANSIENT_PREFIX . 'logged_' ) . '%' ) );
		foreach ( $logged as $name ) {
			$held += delete_transient( substr( (string) $name, strlen( '_transient_' ) ) ) ? 1 : 0;
		}
		// By name too: under a persistent object cache none of them has a row to be found by.
		foreach ( cbuild_lane_reset_logged() as $key ) {
			$held += delete_transient( Options::TRANSIENT_PREFIX . 'logged_' . $key ) ? 1 : 0;
		}
		$held += delete_transient( Options::RENDITIONS_FAILED ) ? 1 : 0;
		return array(
			'graphics' => count( $graphics ),
			'counts'   => $counts,
			'held'     => $held,
		);
	}
}

// Run by `wp eval-file`; a test only loads the function.
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	if ( ! class_exists( Options::class ) ) {
		WP_CLI::log( 'The plugin is not active here; nothing to reset.' );
		return;
	}
	$cbuild_said = cbuild_lane_reset();
	WP_CLI::log( sprintf( 'Deleted %d graphics no order holds, %d rate count rows and %d time-held transients.', $cbuild_said['graphics'], $cbuild_said['counts'], $cbuild_said['held'] ) );
}
