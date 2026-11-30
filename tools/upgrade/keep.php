<?php
/**
 * The plugin's data on the browser site, kept across tools/upgrade.sh (D-1022). Step 1 uninstalls the plugin, which
 * deletes every kit's documents, every part's specs and the plugin's options, the browser tests' among them; the
 * browser fixture (tools/e2e-site.sh) makes its own again, but not what a browser test wrote, such as the documents
 * the Build tab saves on its test kit. Run with wp eval-file; never shipped.
 *
 * - `save <file>`: every `_cbuild` post meta of every post, and every `cbuild_` option, before step 1; prints the
 *   number of kits that read.
 * - `put <file>`: each of them back where the post is still there and holds none of it, and each option the site no
 *   longer has, after the fixture: what the fixture made again is the fixture's.
 * - `check <file>`: what was saved and is missing, one line each, and the kits that read: "<missing> <kits>".
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test tool outside the plugin, run by WP-CLI.

$cbuild_args = $args ?? array();
$cbuild_mode = (string) ( $cbuild_args[0] ?? '' );
$cbuild_file = (string) ( $cbuild_args[1] ?? '' );
if ( '' === $cbuild_file ) {
	echo "keep: no file\n";
	return;
}

if ( 'save' === $cbuild_mode ) {
	global $wpdb;
	$cbuild_kept = array(
		'meta'    => array(),
		'options' => array(),
	);
	$cbuild_rows = $wpdb->get_results( "SELECT post_id, meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_cbuild%' ORDER BY meta_id", ARRAY_A );
	foreach ( $cbuild_rows as $cbuild_row ) {
		$cbuild_post = (int) $cbuild_row['post_id'];
		$cbuild_key  = (string) $cbuild_row['meta_key'];
		$cbuild_kept['meta'][ $cbuild_post ][ $cbuild_key ] = get_post_meta( $cbuild_post, $cbuild_key, false );
	}
	foreach ( $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'cbuild\\_%'" ) as $cbuild_name ) {
		$cbuild_kept['options'][ (string) $cbuild_name ] = get_option( (string) $cbuild_name );
	}
	file_put_contents( $cbuild_file, serialize( $cbuild_kept ) );
	printf( "%d\n", count( CreativeBranding\SkateboardBuilder\Plugin::container()->get( CreativeBranding\SkateboardBuilder\Port\Kits::class )->all() ) );
	return;
}

$cbuild_kept = is_readable( $cbuild_file ) ? unserialize( (string) file_get_contents( $cbuild_file ), array( 'allowed_classes' => false ) ) : null;
if ( ! is_array( $cbuild_kept ) ) {
	echo "keep: nothing saved in $cbuild_file\n";
	return;
}

if ( 'put' === $cbuild_mode ) {
	$cbuild_put = 0;
	foreach ( $cbuild_kept['meta'] as $cbuild_post => $cbuild_keys ) {
		if ( ! get_post( (int) $cbuild_post ) instanceof WP_Post ) {
			continue;
		}
		foreach ( $cbuild_keys as $cbuild_key => $cbuild_values ) {
			if ( metadata_exists( 'post', (int) $cbuild_post, $cbuild_key ) ) {
				continue;
			}
			foreach ( $cbuild_values as $cbuild_value ) {
				add_post_meta( (int) $cbuild_post, $cbuild_key, wp_slash( $cbuild_value ) );
			}
			++$cbuild_put;
		}
		clean_post_cache( (int) $cbuild_post );
	}
	foreach ( $cbuild_kept['options'] as $cbuild_name => $cbuild_value ) {
		if ( false === get_option( $cbuild_name ) ) {
			add_option( $cbuild_name, $cbuild_value );
			++$cbuild_put;
		}
	}
	printf( "%d put back\n", $cbuild_put );
	return;
}

if ( 'check' === $cbuild_mode ) {
	$cbuild_missing = 0;
	foreach ( $cbuild_kept['meta'] as $cbuild_post => $cbuild_keys ) {
		if ( ! get_post( (int) $cbuild_post ) instanceof WP_Post ) {
			continue;
		}
		foreach ( array_keys( $cbuild_keys ) as $cbuild_key ) {
			if ( ! metadata_exists( 'post', (int) $cbuild_post, $cbuild_key ) ) {
				fwrite( STDERR, "   missing: post $cbuild_post's $cbuild_key\n" );
				++$cbuild_missing;
			}
		}
	}
	foreach ( array_keys( $cbuild_kept['options'] ) as $cbuild_name ) {
		if ( false === get_option( $cbuild_name ) ) {
			fwrite( STDERR, "   missing: the option $cbuild_name\n" );
			++$cbuild_missing;
		}
	}
	printf( "%d %d\n", $cbuild_missing, count( CreativeBranding\SkateboardBuilder\Plugin::container()->get( CreativeBranding\SkateboardBuilder\Port\Kits::class )->all() ) );
	return;
}

echo "keep: save, put or check\n";
