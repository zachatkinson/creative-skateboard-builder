<?php
/**
 * Plugin Name: Creative Skateboard Builder e2e phone
 * Description: Test fixture, mapped as a must-use plugin by .wp-env.json: for a request through tools/phone.sh's proxy, carrying the token it wrote to tmp/phone/token, WordPress takes the proxy's https origin as its address, so a phone on the LAN gets working links, assets and a secure context (D-915, D-1036). Every other request, Playwright's among them, is unchanged. Never shipped.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test fixture outside the plugin.

( static function (): void {
	$sent  = isset( $_SERVER['HTTP_X_CBUILD_PHONE'] ) ? (string) $_SERVER['HTTP_X_CBUILD_PHONE'] : '';
	$asked = isset( $_SERVER['HTTP_X_CBUILD_PHONE_ORIGIN'] ) ? (string) $_SERVER['HTTP_X_CBUILD_PHONE_ORIGIN'] : '';
	if ( '' === $sent || '' === $asked ) {
		return;
	}
	// The token tools/phone.sh wrote at its start, read through the plugin's own mount: a request from anywhere else
	// cannot know it. The proxy reaches the site from OrbStack's bridge, not loopback, so the address is no test.
	$file  = WP_PLUGIN_DIR . '/creative-skateboard-builder/tmp/phone/token';
	$token = is_readable( $file ) ? trim( (string) file_get_contents( $file ) ) : '';
	if ( strlen( $token ) < 32 || ! hash_equals( $token, $sent ) ) {
		return;
	}
	// An https origin with a .local name or an address, and a port: nothing else is taken as the site's address.
	if ( 1 !== preg_match( '#^https://[A-Za-z0-9.-]+(\.local|\.[0-9]+):[0-9]{2,5}$#', $asked ) ) {
		return;
	}
	$_SERVER['HTTPS'] = 'on';
	$origin           = static fn(): string => $asked;
	add_filter( 'option_home', $origin, 99 );
	add_filter( 'option_siteurl', $origin, 99 );
	add_filter( 'pre_option_home', $origin, 99 );
	add_filter( 'pre_option_siteurl', $origin, 99 );
	// WP_CONTENT_URL and WP_PLUGIN_URL were fixed from the site's own address before must-use plugins load, so the
	// plugins', themes' and uploads' links are moved to the proxy's origin as they are made, whatever their scheme.
	$parts = wp_parse_url( WP_CONTENT_URL );
	$from  = ( $parts['host'] ?? '' ) . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	if ( '' === $from ) {
		return;
	}
	$swap = static fn( $url ) => is_string( $url ) ? (string) preg_replace( '#^https?://' . preg_quote( $from, '#' ) . '#', $asked, $url ) : $url;
	foreach ( array( 'content_url', 'plugins_url', 'theme_root_uri', 'stylesheet_directory_uri', 'template_directory_uri', 'script_loader_src', 'style_loader_src', 'wp_get_attachment_url' ) as $hook ) {
		add_filter( $hook, $swap, 99 );
	}
	// Addresses stored as text, a menu's link or a picture's URL saved in a kit, reach no filter: the answer itself,
	// a page or the store's JSON, is moved last, in its plain and escaped forms.
	$escaped = static fn( string $url ): string => str_replace( '/', '\\/', $url );
	ob_start(
		static function ( string $body ) use ( $from, $asked, $escaped ): string {
			$was = array( 'http://' . $from, 'https://' . $from );
			return str_replace( array_merge( $was, array_map( $escaped, $was ) ), array( $asked, $asked, $escaped( $asked ), $escaped( $asked ) ), $body );
		}
	);
	add_filter(
		'upload_dir',
		static function ( array $dirs ) use ( $swap ): array {
			$dirs['url']     = $swap( $dirs['url'] );
			$dirs['baseurl'] = $swap( $dirs['baseurl'] );
			return $dirs;
		},
		99
	);
} )();
