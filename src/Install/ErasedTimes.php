<?php
/**
 * The times each customer's saved builds were last erased, taken out at uninstall.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use CreativeBranding\SkateboardBuilder\Support\StoredNames;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A class of its own, not a method of `Uninstaller`, which 1.6.0 shipped: a release adds no static method to such a
 * class (docs/STANDARDS.md, D-1351, D-1612). `uninstall.php` loads it below the floors, so it stays PHP 7.4 syntax
 * (D-1478).
 *
 * @since 1.7.0
 */
final class ErasedTimes {

	/**
	 * Take out the time each customer's builds were last erased on this site, a user option (S9-1, D-1105).
	 *
	 * @since 1.7.0
	 */
	public static function delete(): void {
		global $wpdb;
		delete_metadata( 'user', 0, $wpdb->get_blog_prefix() . StoredNames::ERASED, '', true );
	}
}
