<?php
/**
 * What a test on the multisite leg needs: the sites a test left removed, and the network's upload limit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;

/**
 * For IntegrationTestCase: the multisite leg's helpers, out of the base class (the 1.11.0 release audit's D-18, D-3581).
 */
trait OnTheNetwork {

	/**
	 * On the multisite leg: remove every site but the first, with its tables. A test that makes real tables commits
	 * the test's transaction (DDL does), so a site it created would otherwise outlive it as a row with no tables,
	 * and the next walk over the network would read tables that are not there.
	 */
	private static function dropLeftoverSites(): void {
		global $wpdb;
		if ( ! is_multisite() ) {
			return;
		}
		$ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs} WHERE blog_id > 1" ); // phpcs:ignore
		foreach ( $ids as $id ) {
			$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->base_prefix . (int) $id . '_' ) . '%' ) ); // phpcs:ignore
			foreach ( $tables as $table ) {
				$wpdb->query( 'DROP TABLE IF EXISTS `' . $table . '`' ); // phpcs:ignore
			}
			$wpdb->delete( $wpdb->blogs, array( 'blog_id' => (int) $id ) ); // phpcs:ignore
			clean_blog_cache( (int) $id );
		}
	}

	/**
	 * Sets the network's upload limit on the multisite leg: its Max upload file size, in KB, with no check of the
	 * site's space left. WordPress holds `wp_max_upload_size()` to it there (`upload_size_limit_filter()`, 1,500 KB by
	 * default), and so the plugin holds a shopper's graphic to it (D-2485). A test of the shop's own sizes first gives
	 * the network room for the largest the setting takes, 50 MB, so it holds on a single site and a network alike
	 * (D-2487). A single site has no network: nothing is set. The test's rollback takes the options back.
	 *
	 * @param int $kilobytes The network's Max upload file size, in KB.
	 */
	protected static function networkTakes( int $kilobytes = UploadLimits::MEGABYTES_MAX * 1024 ): void {
		if ( ! is_multisite() ) {
			return;
		}
		update_site_option( 'fileupload_maxk', $kilobytes );
		update_site_option( 'upload_space_check_disabled', 1 );
	}
}
