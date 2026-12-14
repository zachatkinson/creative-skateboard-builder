<?php
/**
 * WP-CLI's memory, on the wp-env sites (tools/wp-cli/wp-cli.yml, #270, D-2602).
 *
 * WP-CLI runs at PHP's own 128M until WordPress reads WP_MEMORY_LIMIT from wp-config.php. wp-env's start loads
 * WordPress (`wp rewrite structure --hard`) before it writes that constant, and with WooCommerce active from the
 * site's last run, WooCommerce's REST schemas alone take some 122 MB, so a restart on a new WordPress ran out. WP-CLI
 * loads this file before WordPress, and it raises the limit to the site's, the WP_MEMORY_LIMIT .wp-env.json sets (both
 * sites set one, which tools/wp-env-retry-selftest.sh holds). A limit already higher, or none, is kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

( static function (): void {
	$config = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/.wp-env.json' ), true );
	$want   = is_array( $config ) && is_array( $config['config'] ?? null ) && is_string( $config['config']['WP_MEMORY_LIMIT'] ?? null ) ? $config['config']['WP_MEMORY_LIMIT'] : '';
	$bytes  = static function ( string $limit ): int {
		$limit = trim( $limit );
		if ( '-1' === $limit ) {
			return PHP_INT_MAX;
		}
		$units = array(
			'k' => 1024,
			'm' => 1048576,
			'g' => 1073741824,
		);
		return (int) $limit * ( $units[ strtolower( substr( $limit, -1 ) ) ] ?? 1 );
	};
	if ( '' !== $want && $bytes( $want ) > $bytes( (string) ini_get( 'memory_limit' ) ) ) {
		ini_set( 'memory_limit', $want ); // phpcs:ignore WordPress.PHP.IniSet.memory_limit_Disallowed -- WP-CLI's own process, before WordPress.
	}
} )();
