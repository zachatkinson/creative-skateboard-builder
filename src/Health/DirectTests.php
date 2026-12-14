<?php
/**
 * A direct Site Health test, added to the list Site Health filters.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one place a direct test joins `site_status_tests`' list (wp-admin/includes/class-wp-site-health.php:3045 in
 * WordPress 7.1.5), which `SiteHealth`, `SpaceHealth`, `GraphicMemoryHealth` and `GraphicHealth` each wrote (#294's
 * lane audit, 3, D-2733). A class of its own, as `HealthResult`, a 1.9.0 class, gains no static method (D-1351).
 *
 * @since 1.10.0
 */
final class DirectTests {

	/**
	 * The tests, with this one after the direct ones; what is not a list of tests is left as it is.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed    $tests Site Health's tests.
	 * @param string   $id    The test's identifier.
	 * @param string   $label Its label, translated.
	 * @param callable $test  What runs it.
	 * @return ($tests is array ? array<mixed> : mixed)
	 */
	public static function add( mixed $tests, string $id, string $label, callable $test ): mixed {
		if ( ! is_array( $tests ) ) {
			return $tests;
		}
		$direct          = is_array( $tests['direct'] ?? null ) ? $tests['direct'] : array();
		$direct[ $id ]   = array(
			'label' => $label,
			'test'  => $test,
		);
		$tests['direct'] = $direct;
		return $tests;
	}
}
