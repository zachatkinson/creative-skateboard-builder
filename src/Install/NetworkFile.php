<?php
/**
 * The must-use file that keeps a network's deletions whole where the plugin is not loaded.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\StoredNames;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Support\LocalDisk;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Issue #8 (D-220). WordPress drops a deleted network site's tables only where a plugin loaded on the request that
 * deletes it names them for `wpmu_drop_tables` (wp-includes/ms-site.php:832). With the plugin active on that one site
 * alone, none of its code is loaded when the network's admin deletes it, and its tables, saved builds among them,
 * would stay. In the same way the network's admin deletes an account where only network-active plugins are loaded, and
 * the builds it saved on a site with the plugin active there alone would stay. So on a network the plugin writes a
 * small must-use file, which loads on every site and in the network's admin, that does those two things and nothing
 * else: it names the plugin's tables for `wpmu_drop_tables`, and on `wpmu_delete_user` (wp-admin/includes/ms.php:174)
 * deletes the account's rows from each site's builds table. That deletion also deletes every post the account wrote
 * on each site (wp-admin/includes/ms.php:183-186), shoppers' graphics' records among them, so on `before_delete_post`
 * it deletes a graphic's file with its post, by the post's name (audit SEC-3, D-2272). Uninstall removes it. One of the files uninstall.php loads itself below the floors, so it
 * must parse on PHP 7.4 and use nothing but WordPress (D-023, D-043).
 *
 * @since 0.8.0
 */
final class NetworkFile {

	/**
	 * The file's name in the must-use folder.
	 *
	 * @since 0.8.0
	 */
	public const NAME = 'creative-skateboard-builder-network.php';

	/**
	 * The file's path.
	 *
	 * @since 0.8.0
	 */
	public static function path(): string {
		return WPMU_PLUGIN_DIR . '/' . self::NAME;
	}

	/**
	 * What the file holds: the plugin's tables, without the site's prefix, which the file adds for the site deleted.
	 *
	 * @since 0.8.0
	 */
	public static function content(): string {
		$names = array();
		foreach ( Tables::all() as $table ) {
			$names[] = "'" . Tables::PREFIX . $table . "'";
		}
		return '<?php' . "\n"
			. '/**' . "\n"
			. ' * Plugin Name: Creative Skateboard Builder, network deletions' . "\n"
			. ' * Description: Written by Creative Skateboard Builder on a network, so that deleting a site drops the plugin\'s tables and its customers\' erasure times, and deleting an account deletes its saved builds, and the files of its uploaded graphics with their records, on every site, even where the plugin is not loaded. Removed when the plugin is deleted.' . "\n"
			. ' */' . "\n\n"
			. "defined( 'ABSPATH' ) || exit;\n\n"
			. "add_filter(\n"
			. "\t'wpmu_drop_tables',\n"
			. "\tstatic function ( \$tables, \$site_id = 0 ) {\n"
			. "\t\tglobal \$wpdb;\n"
			. "\t\tif ( ! is_array( \$tables ) ) {\n"
			. "\t\t\treturn \$tables;\n"
			. "\t\t}\n"
			. "\t\tforeach ( array( " . implode( ', ', $names ) . " ) as \$table ) {\n"
			. "\t\t\t\$tables[] = \$wpdb->get_blog_prefix( (int) \$site_id ) . \$table;\n"
			. "\t\t}\n"
			. "\t\treturn array_values( array_unique( \$tables ) );\n"
			. "\t},\n"
			. "\t10,\n"
			. "\t2\n"
			. ");\n\n"
			. "add_action(\n"
			. "\t'wpmu_delete_user',\n"
			. "\tstatic function ( \$user_id ) {\n"
			. "\t\tglobal \$wpdb;\n"
			. "\t\t// One query finds every site's builds table, however many sites there are; then one delete each.\n"
			. "\t\t\$tables = \$wpdb->get_col( \$wpdb->prepare( 'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE %s', \$wpdb->esc_like( \$wpdb->base_prefix ) . '%' . \$wpdb->esc_like( '" . Tables::PREFIX . Tables::BUILDS . "' ) ) );\n"
			. "\t\tforeach ( \$tables as \$table ) {\n"
			. "\t\t\tif ( 1 === preg_match( '/\\A' . preg_quote( \$wpdb->base_prefix, '/' ) . '(\\d+_)?" . Tables::PREFIX . Tables::BUILDS . "\\z/', (string) \$table ) ) {\n"
			. "\t\t\t\t\$wpdb->query( \$wpdb->prepare( 'DELETE FROM %i WHERE user_id = %d', \$table, (int) \$user_id ) );\n"
			. "\t\t\t}\n"
			. "\t\t}\n"
			. "\t}\n"
			. ");\n\n"
			. "add_action(\n"
			. "\t'wp_delete_site',\n"
			. "\tstatic function ( \$site ) {\n"
			. "\t\tglobal \$wpdb;\n"
			. "\t\t// Each customer's erasure time on the site deleted, kept under its prefix; nothing reads it once the site is gone.\n"
			. "\t\tif ( \$site instanceof WP_Site ) {\n"
			. "\t\t\tdelete_metadata( 'user', 0, \$wpdb->get_blog_prefix( (int) \$site->id ) . '" . StoredNames::ERASED . "', '', true );\n"
			. "\t\t}\n"
			. "\t}\n"
			. ");\n\n"
			. self::graphicFiles();
	}

	/**
	 * The file's last part: a shopper's graphic's post, deleted by any path, takes its file with it (SEC-3, D-2272).
	 */
	private static function graphicFiles(): string {
		return "add_action(\n"
			. "\t'before_delete_post',\n"
			. "\tstatic function ( \$post_id, \$post = null ) {\n"
			. "\t\t// A shopper's graphic's post, deleted by any path, the network's deletion of its author among them: its file goes too.\n"
			. "\t\tif ( ! \$post instanceof WP_Post || '" . GraphicKeys::POST_TYPE . "' !== \$post->post_type || 1 !== preg_match( '/\\A" . GraphicKeys::TOKEN . "\\z/', \$post->post_name ) ) {\n"
			. "\t\t\treturn;\n"
			. "\t\t}\n"
			. "\t\t\$uploads = wp_get_upload_dir();\n"
			. "\t\tif ( empty( \$uploads['basedir'] ) ) {\n"
			. "\t\t\treturn;\n"
			. "\t\t}\n"
			. "\t\t\$folder = \$uploads['basedir'] . '/" . Options::UPLOADS_FOLDER . '/' . GraphicKeys::FOLDER . "/';\n"
			. "\t\t// By its token, as before 1.10.0, by the stem its record keeps, and by its stem under the site's key (D-2715).\n"
			. "\t\t\$names  = array( \$post->post_name );\n"
			. "\t\t\$stored = get_post_meta( \$post->ID, '" . GraphicNameKey::STEM . "', true );\n"
			. "\t\tif ( is_string( \$stored ) && 1 === preg_match( '/\\A" . GraphicKeys::TOKEN . "\\z/', \$stored ) ) {\n"
			. "\t\t\t\$names[] = \$stored;\n"
			. "\t\t}\n"
			. "\t\t\$key   = get_option( '" . GraphicNameKey::OPTION . "' );\n"
			. "\t\tif ( is_string( \$key ) && 1 === preg_match( '/\\A" . GraphicNameKey::PATTERN . "\\z/', \$key ) ) {\n"
			. "\t\t\t\$names[] = substr( hash_hmac( '" . GraphicNameKey::ALGO . "', \$post->post_name, \$key ), 0, " . GraphicNameKey::DIGITS . " );\n"
			. "\t\t}\n"
			. "\t\t// The folder is listed, not matched by a pattern, which its own path could break.\n"
			. "\t\t\$listed = is_dir( \$folder ) ? (array) scandir( \$folder ) : array();\n"
			. "\t\tforeach ( \$names as \$name ) {\n"
			. "\t\t\tforeach ( array( '" . implode( "', '", GraphicKeys::ENDINGS ) . "' ) as \$ending ) {\n"
			. "\t\t\t\twp_delete_file( \$folder . \$name . \$ending );\n"
			. "\t\t\t}\n"
			. "\t\t\t// Each order line's print file, named by its line as well.\n"
			. "\t\t\tforeach ( \$listed as \$printed ) {\n"
			. "\t\t\t\tif ( is_string( \$printed ) && 0 === strpos( \$printed, \$name . '.print.' ) && 1 === preg_match( '/\\A" . GraphicKeys::TOKEN . GraphicLineKeys::PRINTED . "\\z/', \$printed ) ) {\n"
			. "\t\t\t\t\twp_delete_file( \$folder . \$printed );\n"
			. "\t\t\t\t}\n"
			. "\t\t\t}\n"
			. "\t\t}\n"
			. "\t},\n"
			. "\t10,\n"
			. "\t2\n"
			. ");\n";
	}

	/**
	 * Whether the file is in place, as this release writes it, whatever its line endings. Always true on a single site, which needs none.
	 *
	 * @since 0.8.0
	 */
	public static function inPlace(): bool {
		if ( ! is_multisite() ) {
			return true;
		}
		// Line endings aside: an SFTP deploy can turn them into Windows', and the file is the same (F5).
		return is_readable( self::path() ) && self::content() === str_replace( "\r\n", "\n", (string) LocalDisk::open()->get_contents( self::path() ) );
	}

	/**
	 * Write the file on a network, where it is missing or out of date. False where it could not be written, which Site
	 * Health says.
	 *
	 * @since 0.8.0
	 */
	public static function ensure(): bool {
		if ( self::inPlace() ) {
			return true;
		}
		if ( ! wp_mkdir_p( WPMU_PLUGIN_DIR ) || ! wp_is_writable( WPMU_PLUGIN_DIR ) ) {
			return false;
		}
		return LocalDisk::open()->put_contents( self::path(), self::content(), 0644 );
	}

	/**
	 * Write the file where a network admin is in wp-admin and it is missing or out of date, as after an update (#8,
	 * D-220): never on admin-ajax.php and for no one else, so no visitor's request writes a file that runs (Cowork's
	 * 0.8.0 review, F5; D-226). Nothing on a single site, and no read of the file for anyone else (S3-9, D-1130).
	 *
	 * @since 1.7.0
	 */
	public static function ensureForNetworkAdmin(): void {
		if ( is_multisite() && ! wp_doing_ajax() && current_user_can( 'manage_network_plugins' ) ) {
			self::ensure();
		}
	}

	/**
	 * Remove the file, if it is the plugin's.
	 *
	 * @since 0.8.0
	 */
	public static function remove(): void {
		$path = self::path();
		if ( is_file( $path ) && false !== strpos( (string) LocalDisk::open()->get_contents( $path ), 'Written by Creative Skateboard Builder' ) ) {
			LocalDisk::open()->delete( $path );
		}
	}
}
