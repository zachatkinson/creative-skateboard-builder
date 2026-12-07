<?php
/**
 * Minimal WordPress function shims for the unit suite (no WordPress loaded).
 *
 * Only what the classes under test reach for. src/Domain must need none of these: a shim added for a Domain class is
 * a WordPress import in the domain layer, which the spec forbids. Anything needing real WordPress belongs in
 * tests/Integration/.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

// phpcs:ignoreFile

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( string $text ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressText::escaped( $text );
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( string $html ): string {
		return $html;
	}
}
if ( ! function_exists( '__' ) ) {
	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}
}
if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( string $text, string $domain = 'default' ): string {
		return esc_html( $text );
	}
}
if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
	function wp_add_privacy_policy_content( string $plugin_name, string $policy_text ): void {
		// A unit test reads the suggested text a plugin adds.
		$GLOBALS['cbuild_test_policy'][ $plugin_name ] = $policy_text;
	}
}
if ( ! function_exists( 'wp_get_document_title' ) ) {
	function wp_get_document_title(): string {
		// A unit test answers with a callable, as a theme's or an SEO plugin's filters would.
		$title = $GLOBALS['cbuild_test_document_title'] ?? static fn(): string => '';
		return $title();
	}
}
if ( ! function_exists( 'get_post_field' ) ) {
	function get_post_field( string $field, int $post ): mixed {
		// A unit test sets a post's menu order under its ID.
		return 'menu_order' === $field ? ( $GLOBALS['cbuild_test_menu_order'][ $post ] ?? 0 ) : '';
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( string $text ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressText::escaped( $text );
	}
}
if ( ! function_exists( 'esc_html_e' ) ) {
	function esc_html_e( string $text, string $domain = 'default' ): void {
		echo esc_html( $text );
	}
}
if ( ! function_exists( 'selected' ) ) {
	function selected( mixed $selected, mixed $current = true ): string {
		$said = (string) $selected === (string) $current ? " selected='selected'" : '';
		echo $said; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A fixed attribute, as WordPress prints it.
		return $said;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( string $hook, $value, ...$args ) {
		// A unit test answers a filter by putting a callable under the hook's name.
		$answer = $GLOBALS['cbuild_test_filters'][ $hook ] ?? null;
		return is_callable( $answer ) ? $answer( $value, ...$args ) : $value;
	}
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

// A network's sites, for Install\Sites: the unit test sets the ids and reads the walk back.
if ( ! function_exists( 'get_sites' ) ) {
	function get_sites( array $args = array() ): array {
		$GLOBALS['cbuild_test_walk'][] = 'get_sites:' . ( $args['fields'] ?? '' ) . ':' . ( $args['number'] ?? '' );
		return $GLOBALS['cbuild_test_sites'] ?? array();
	}
}
if ( ! function_exists( 'switch_to_blog' ) ) {
	function switch_to_blog( int $site ): bool {
		$GLOBALS['cbuild_test_walk'][] = 'switch:' . $site;
		return true;
	}
}
if ( ! function_exists( 'restore_current_blog' ) ) {
	function restore_current_blog(): bool {
		$GLOBALS['cbuild_test_walk'][] = 'restore';
		return true;
	}
}

// The translation and number functions Admin\Labels and Admin\Sentences reach for. A test sets the decimal point to
// read a number as another locale writes it.
if ( ! function_exists( '_x' ) ) {
	function _x( string $text, string $context, string $domain = 'default' ): string {
		return $text;
	}
}
if ( ! function_exists( '_n' ) ) {
	function _n( string $single, string $plural, int $number, string $domain = 'default' ): string {
		return 1 === $number ? $single : $plural;
	}
}
if ( ! function_exists( 'get_current_user_id' ) ) {
	function get_current_user_id(): int {
		return $GLOBALS['cbuild_test_user'] ?? 0;
	}
}
if ( ! function_exists( 'number_format_i18n' ) ) {
	function number_format_i18n( $number, int $decimals = 0 ): string {
		return number_format( (float) $number, $decimals, $GLOBALS['cbuild_test_decimal'] ?? '.', ',' );
	}
}
if ( ! function_exists( 'wc_get_price_decimal_separator' ) ) {
	function wc_get_price_decimal_separator(): string {
		// The shop's own for prices, which a test may set apart from the language's.
		return $GLOBALS['cbuild_test_price_decimal'] ?? $GLOBALS['cbuild_test_decimal'] ?? '.';
	}
}

// A post's title as WordPress gives it, with its entities and any markup: a test sets it by ID.
if ( ! function_exists( 'get_the_title' ) ) {
	function get_the_title( int $post = 0 ): string {
		return $GLOBALS['cbuild_test_titles'][ $post ] ?? '';
	}
}

// What the builder's answer reaches for: a text with its markup taken out. A list is joined by Words::joined() in the
// plugin's own words, so no wp_sprintf() here (D-460).
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( string $text, bool $remove_breaks = false ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressText::stripped( $text, $remove_breaks );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	// WordPress's, as the integration suite's TextShimsTest holds it (S13-13).
	function sanitize_text_field( string $text ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressText::sanitized( $text );
	}
}
if ( ! function_exists( 'sanitize_html_class' ) ) {
	// WordPress's: percent-encoded octets out, then anything but A-Z, a-z, 0-9, _ and -.
	function sanitize_html_class( string $classname, string $fallback = '' ): string {
		$sanitized = (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) preg_replace( '|%[a-fA-F0-9][a-fA-F0-9]|', '', $classname ) );
		return '' === $sanitized && '' !== $fallback ? sanitize_html_class( $fallback ) : $sanitized;
	}
}
if ( ! function_exists( 'wp_login_url' ) ) {
	function wp_login_url( string $redirect = '', bool $force_reauth = false ): string {
		return 'https://shop.test/wp-login.php' . ( '' === $redirect ? '' : '?redirect_to=' . rawurlencode( $redirect ) );
	}
}

// Styles, for Admin\BuilderHooks::styles() (D-1020): a unit test names the handles WordPress registers in
// $GLOBALS['cbuild_test_styles'] and reads back each call in $GLOBALS['cbuild_test_style_calls'].
if ( ! function_exists( 'wp_style_is' ) ) {
	function wp_style_is( string $handle, string $status = 'enqueued' ): bool {
		return 'registered' === $status && in_array( $handle, $GLOBALS['cbuild_test_styles'] ?? array(), true );
	}
}
if ( ! function_exists( 'wp_register_style' ) ) {
	function wp_register_style( string $handle, $src, array $deps = array(), $ver = false, string $media = 'all' ): bool {
		$GLOBALS['cbuild_test_style_calls'][] = array( 'register', $handle, $src, $deps, $ver, $media );
		return true;
	}
}
if ( ! function_exists( 'wp_add_inline_style' ) ) {
	function wp_add_inline_style( string $handle, string $data ): bool {
		$GLOBALS['cbuild_test_style_calls'][] = array( 'inline', $handle, $data );
		return true;
	}
}
if ( ! function_exists( 'wp_enqueue_style' ) ) {
	function wp_enqueue_style( string $handle ): void {
		$GLOBALS['cbuild_test_style_calls'][] = array( 'enqueue', $handle );
	}
}

// A photo's metadata and a file's size, for Adapter\WpWheelFaces' cap: a test sets them by attachment and by file.
if ( ! function_exists( 'wp_get_attachment_metadata' ) ) {
	function wp_get_attachment_metadata( int $attachment = 0, bool $unfiltered = false ) {
		return $GLOBALS['cbuild_test_attachment_meta'][ $attachment ] ?? false;
	}
}
// The actions added, by hook, for Adapter\KeptPartFacts' one shutdown settle: a test reads and clears them.
if ( ! function_exists( 'add_action' ) ) {
	function add_action( string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		$GLOBALS['cbuild_test_actions'][ $hook_name ][] = array( $callback, $priority, $accepted_args );
		return true;
	}
}
if ( ! function_exists( 'has_action' ) ) {
	function has_action( string $hook_name, callable|false $callback = false ): bool|int {
		foreach ( $GLOBALS['cbuild_test_actions'][ $hook_name ] ?? array() as [ $added, $priority ] ) {
			if ( false === $callback || $added === $callback ) {
				return false === $callback ? true : $priority;
			}
		}
		return false;
	}
}
// Each priming of the posts' caches, kept, and each post's parent, which a test sets by ID: for Adapter\KeptPartFacts.
if ( ! function_exists( '_prime_post_caches' ) ) {
	function _prime_post_caches( array $ids, bool $update_term_cache = true, bool $update_meta_cache = true ): void {
		$GLOBALS['cbuild_test_primed'][] = array( $ids, $update_term_cache, $update_meta_cache );
	}
}
if ( ! function_exists( 'wp_get_post_parent_id' ) ) {
	function wp_get_post_parent_id( $post = null ) {
		return $GLOBALS['cbuild_test_post_parents'][ $post ] ?? 0;
	}
}
if ( ! function_exists( 'wp_getimagesize' ) ) {
	function wp_getimagesize( string $filename, ?array &$image_info = null ) {
		return $GLOBALS['cbuild_test_image_sizes'][ $filename ] ?? false;
	}
}
// A file's type from its own bytes, as WordPress reads it, for Adapter\PhotoGrid's libraries: each file asked about is
// kept, so a test sees which libraries tried it.
if ( ! function_exists( 'wp_get_image_mime' ) ) {
	function wp_get_image_mime( string $file ) {
		$GLOBALS['cbuild_test_mimes_read'][] = $file;
		$info = is_readable( $file ) ? getimagesize( $file ) : false;
		return is_array( $info ) ? $info['mime'] : false;
	}
}
if ( ! function_exists( 'get_woocommerce_currency_symbol' ) ) {
	function get_woocommerce_currency_symbol( string $currency = '' ): string {
		return '$';
	}
}

// WooCommerce's product query and the types and statuses it is asked for, for Adapter\ProductPages: each call's
// arguments are kept, and a test sets the IDs it answers.
if ( ! function_exists( 'wc_get_product_types' ) ) {
	function wc_get_product_types(): array {
		return array(
			'simple'   => 'Simple product',
			'grouped'  => 'Grouped product',
			'external' => 'External/Affiliate product',
			'variable' => 'Variable product',
			'cbuild_kit' => 'Skateboard builder kit',
		);
	}
}
if ( ! function_exists( 'get_post_stati' ) ) {
	function get_post_stati(): array {
		return array( 'publish' => 'publish', 'draft' => 'draft', 'private' => 'private', 'trash' => 'trash' );
	}
}
if ( ! function_exists( 'wc_get_products' ) ) {
	function wc_get_products( array $args ) {
		$GLOBALS['cbuild_test_product_queries'][] = $args;
		return $GLOBALS['cbuild_test_product_ids'] ?? array();
	}
}

// The shop's pages, for Front\SignInReturn: none unless a test names one, as WooCommerce answers -1 for a page it has
// not been given.
if ( ! function_exists( 'wc_get_page_id' ) ) {
	function wc_get_page_id( string $page ): int {
		return $GLOBALS['cbuild_test_page_ids'][ $page ] ?? -1;
	}
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( string $path = '' ): string {
		return 'https://shop.test' . $path;
	}
}
if ( ! function_exists( 'add_query_arg' ) ) {
	// The one form the plugin calls outside the integration suite: the arguments, then the address. As WordPress's, the
	// values are not encoded here.
	function add_query_arg( array $args, string $url ): string {
		$pairs = array();
		foreach ( $args as $key => $value ) {
			$pairs[] = $key . '=' . $value;
		}
		return $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . implode( '&', $pairs );
	}
}

// The request's and the address's helpers, as WordPress's own (wp-includes/formatting.php, functions.php and http.php),
// for the classes that read a sent value or build an address with no more WordPress than these (TEST-1, D-2140).
if ( ! function_exists( 'map_deep' ) ) {
	function map_deep( mixed $value, callable $callback ): mixed {
		if ( is_array( $value ) ) {
			foreach ( $value as $index => $item ) {
				$value[ $index ] = map_deep( $item, $callback );
			}
			return $value;
		}
		return is_object( $value ) ? $value : call_user_func( $callback, $value );
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( mixed $value ): mixed {
		return map_deep( $value, static fn( mixed $one ): mixed => is_string( $one ) ? stripslashes( $one ) : $one );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( mixed $key ): string {
		return is_scalar( $key ) ? (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ) : '';
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( string $text ): string {
		return implode( "\n", array_map( 'sanitize_text_field', explode( "\n", str_replace( "\r", '', $text ) ) ) );
	}
}
if ( ! function_exists( 'absint' ) ) {
	function absint( mixed $value ): int {
		return abs( (int) $value );
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( mixed $value, int $flags = 0, int $depth = 512 ): string|false {
		return json_encode( $value, $flags, $depth );
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( string $url, int $component = -1 ): mixed {
		return parse_url( $url, $component );
	}
}
if ( ! function_exists( 'urlencode_deep' ) ) {
	function urlencode_deep( mixed $value ): mixed {
		return map_deep( $value, 'urlencode' );
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	// Only what the unit suite needs of WordPress's: an address with its HTML characters written as entities.
	function esc_url( string $url ): string {
		return str_replace( array( '&', "'" ), array( '&#038;', '&#039;' ), $url );
	}
}
if ( ! function_exists( 'wp_timezone' ) ) {
	// The site's zone: UTC unless a test names one.
	function wp_timezone(): \DateTimeZone {
		return new \DateTimeZone( $GLOBALS['cbuild_test_timezone'] ?? 'UTC' );
	}
}
if ( ! function_exists( 'wp_check_filetype' ) ) {
	// The image types WordPress knows by their extension, which is all the unit suite asks it.
	function wp_check_filetype( string $filename ): array {
		$types = array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'webp' => 'image/webp',
			'gif'  => 'image/gif',
			'avif' => 'image/avif',
		);
		$ext   = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		return isset( $types[ $ext ] ) ? array(
			'ext'  => $ext,
			'type' => $types[ $ext ],
		) : array(
			'ext'  => false,
			'type' => false,
		);
	}
}
