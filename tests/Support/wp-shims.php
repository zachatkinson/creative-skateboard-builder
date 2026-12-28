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
if ( ! function_exists( 'esc_textarea' ) ) {
	function esc_textarea( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}
// As WordPress's for what a test can see (WordPressText::posted(), ALL-K2-21).
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( string $html ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressText::posted( $html );
	}
}
if ( ! function_exists( '__' ) ) {
	function __( string $text, string $domain = 'default' ): string {
		// A unit test may stand in for a loaded translation.
		$translations = $GLOBALS['cbuild_test_translations'] ?? array();
		return is_array( $translations ) && is_string( $translations[ $text ] ?? null ) ? $translations[ $text ] : $text;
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
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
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
		// A test translates a string in its context, as a language other than English does.
		return $GLOBALS['cbuild_test_translated'][ $context ][ $text ] ?? $text;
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
		return number_format( (float) $number, $decimals, $GLOBALS['cbuild_test_decimal'] ?? '.', $GLOBALS['cbuild_test_thousands'] ?? ',' );
	}
}
if ( ! function_exists( 'size_format' ) ) {
	// WordPress's: the largest unit the size reaches, by 1,024s, through number_format_i18n().
	function size_format( $bytes, int $decimals = 0 ): string|false {
		$units = array( 'TB' => 1024 ** 4, 'GB' => 1024 ** 3, 'MB' => 1024 ** 2, 'KB' => 1024, 'B' => 1 );
		if ( 0 === $bytes ) {
			return number_format_i18n( 0, $decimals ) . ' B';
		}
		foreach ( $units as $unit => $size ) {
			if ( (float) $bytes >= $size ) {
				return number_format_i18n( $bytes / $size, $decimals ) . ' ' . $unit;
			}
		}
		return false;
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
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::HOME . '/wp-login.php' . ( '' === $redirect ? '' : '?redirect_to=' . rawurlencode( $redirect ) );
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
// Scripts, for Admin\BlockLinks::hand() (D-3105): a unit test names the handles WordPress registers in
// $GLOBALS['cbuild_test_scripts'] and reads back each inline script in $GLOBALS['cbuild_test_script_calls'].
if ( ! function_exists( 'generate_block_asset_handle' ) ) {
	function generate_block_asset_handle( string $block_name, string $field_name, int $index = 0 ): string {
		return str_replace( '/', '-', $block_name ) . '-' . strtolower( (string) preg_replace( '/(?<!^)[A-Z]/', '-$0', $field_name ) );
	}
}
if ( ! function_exists( 'wp_script_is' ) ) {
	function wp_script_is( string $handle, string $status = 'enqueued' ): bool {
		return 'registered' === $status && in_array( $handle, $GLOBALS['cbuild_test_scripts'] ?? array(), true );
	}
}
if ( ! function_exists( 'wp_add_inline_script' ) ) {
	function wp_add_inline_script( string $handle, string $data, string $position = 'after' ): bool {
		$GLOBALS['cbuild_test_script_calls'][] = array( $handle, $data, $position );
		return true;
	}
}
// A script printed in the page, for Front\StartPrint (D-3647): its text inside a tag, as WordPress's own prints one
// with no attributes.
if ( ! function_exists( 'wp_print_inline_script_tag' ) ) {
	function wp_print_inline_script_tag( string $data, array $attributes = array() ): void {
		echo '<script>' . $data . '</script>';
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
// The actions run, by hook, as a unit test sets them: none unless it does (Admin\BuilderHooks' task, D-4111).
if ( ! function_exists( 'did_action' ) ) {
	function did_action( string $hook_name ): int {
		return (int) ( $GLOBALS['cbuild_test_did'][ $hook_name ] ?? 0 );
	}
}
if ( ! function_exists( 'doing_action' ) ) {
	function doing_action( ?string $hook_name = null ): bool {
		return false;
	}
}
// The filters added, by hook, for Admin\BuilderHooks' lists (#391): a test reads and clears them.
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		$GLOBALS['cbuild_test_added_filters'][ $hook_name ][] = array( $callback, $priority, $accepted_args );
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
// WooCommerce's Add to cart printers, named so has_action() can be asked of them: for Front\CartShown (#419).
if ( ! function_exists( 'woocommerce_simple_add_to_cart' ) ) {
	function woocommerce_simple_add_to_cart(): void {}
}
if ( ! function_exists( 'woocommerce_single_variation_add_to_cart_button' ) ) {
	function woocommerce_single_variation_add_to_cart_button(): void {}
}
// Each priming of the posts' caches, kept, and each post's parent, which a test sets by ID: for Adapter\KeptPartFacts.
if ( ! function_exists( '_prime_post_caches' ) ) {
	function _prime_post_caches( array $ids, bool $update_term_cache = true, bool $update_meta_cache = true ): void {
		$GLOBALS['cbuild_test_primed'][] = array( $ids, $update_term_cache, $update_meta_cache );
	}
}
// What WordPress's object cache holds, by group and key, which a test sets: for Adapter\ColdParts (D-2338).
if ( ! function_exists( 'wp_cache_get' ) ) {
	function wp_cache_get( $key, $group = '' ) {
		return $GLOBALS['cbuild_test_cache'][ $group ][ $key ] ?? false;
	}
}
if ( ! function_exists( 'wp_get_post_parent_id' ) ) {
	function wp_get_post_parent_id( $post = null ) {
		return $GLOBALS['cbuild_test_post_parents'][ $post ] ?? 0;
	}
}
// Each post's type and featured image, which a test sets by ID: for Adapter\PartPhoto (#266).
if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $post = null ) {
		return $GLOBALS['cbuild_test_post_types'][ $post ] ?? 'product';
	}
}
if ( ! function_exists( 'get_post_thumbnail_id' ) ) {
	function get_post_thumbnail_id( $post = null ) {
		return $GLOBALS['cbuild_test_thumbnails'][ $post ] ?? 0;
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
		// A test names the site's address; the unit suite's shop otherwise.
		return ( $GLOBALS['cbuild_test_home_url'] ?? \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::HOME ) . $path;
	}
}
if ( ! function_exists( 'rest_url' ) ) {
	function rest_url( string $path = '' ): string {
		// The REST API's root under the unit suite's shop (the editor's routes, A2).
		return home_url( '/wp-json/' . ltrim( $path, '/' ) );
	}
}
if ( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( string|int $action = -1 ): string {
		// A nonce that names its action, so a test can tell which one a view carries.
		return 'nonce-' . $action;
	}
}
if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in(): bool {
		return 0 !== get_current_user_id();
	}
}
if ( ! function_exists( 'wp_set_current_user' ) ) {
	// The user a test's request runs as, and each one set, in order, for a test to read.
	function wp_set_current_user( int $id ): void {
		$GLOBALS['cbuild_test_user']        = $id;
		$GLOBALS['cbuild_test_users_set'][] = $id;
	}
}
if ( ! function_exists( 'wp_validate_auth_cookie' ) ) {
	// The user the test's sign-in cookie names, or false with none; the scheme asked for is kept for a test to read.
	function wp_validate_auth_cookie( string $cookie = '', string $scheme = '' ): int|false {
		$GLOBALS['cbuild_test_cookie_asked'][] = array( $cookie, $scheme );
		return $GLOBALS['cbuild_test_cookie_user'] ?? false;
	}
}
if ( ! function_exists( 'wp_verify_nonce' ) ) {
	// Good for the action it names, and only for the user it was made for, as WordPress's.
	function wp_verify_nonce( string $nonce, string|int $action = -1 ): int|false {
		$GLOBALS['cbuild_test_nonce_checked_as'][] = get_current_user_id();
		return 'nonce-' . $action === $nonce ? 1 : false;
	}
}
if ( ! function_exists( 'add_query_arg' ) ) {
	// Either form, as WordPress's (Tests\Support\WordPressAddress, ALL-H4-8, D-2440).
	function add_query_arg( array|string $args, mixed $url, mixed $address = null ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::queried( $args, $url, $address );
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
// Accents gone as WordPressAddress takes them, by Unicode decomposition (WpTextFoldingTest, the 1.11.0 audit's ALL-K-3).
if ( ! function_exists( 'remove_accents' ) ) {
	function remove_accents( string $text, string $locale = '' ): string {
		return 1 === preg_match( '//u', $text ) ? (string) preg_replace( '/\p{Mn}+/u', '', (string) \Normalizer::normalize( $text, \Normalizer::FORM_D ) ) : $text;
	}
}
// A slug as WordPress makes one (Support\MyBuildsAddress, #208).
if ( ! function_exists( 'sanitize_title' ) ) {
	// As WordPress's in its save context (WordPressAddress, ALL-H4-8, D-2440).
	function sanitize_title( string $title ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::titled( $title );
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
	// As WordPress's in its display context (WordPressAddress, ALL-H4-8, D-2440).
	function esc_url( string $url, ?array $protocols = null ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::url( $url, $protocols );
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	// As WordPress's in its database context, which leaves an ampersand and a quote as they are.
	function esc_url_raw( string $url, ?array $protocols = null ): string {
		return str_replace( array( '&#038;', '&#039;' ), array( '&', "'" ), esc_url( $url, $protocols ) );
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

// The adapters' WordPress lookups a unit test answers (TEST-1, D-2140): each reads what the test put under its global,
// as wc_get_products above does, and the transients are a plain store with no expiry.
if ( ! function_exists( 'remove_accents' ) ) {
	function remove_accents( string $text ): string {
		// WordPress's own maps each accented letter to its plain one; the letters' marks are dropped here alike.
		return (string) preg_replace( '/\p{Mn}/u', '', (string) \Normalizer::normalize( $text, \Normalizer::FORM_D ) );
	}
}
// WooCommerce's product by its ID: none unless a test puts one under its global.
if ( ! function_exists( 'wc_get_product' ) ) {
	function wc_get_product( mixed $product = false ): mixed {
		return $GLOBALS['cbuild_test_wc_products'][ $product ] ?? false;
	}
}
// WooCommerce's order by its ID: none unless a test puts one under its global, as the product's.
if ( ! function_exists( 'wc_get_order' ) ) {
	function wc_get_order( mixed $order = false ): mixed {
		return $GLOBALS['cbuild_test_wc_orders'][ $order ] ?? false;
	}
}
if ( ! function_exists( 'determine_locale' ) ) {
	function determine_locale(): string {
		return $GLOBALS['cbuild_test_locale'] ?? 'en_US';
	}
}
if ( ! function_exists( 'get_terms' ) ) {
	function get_terms( array $args = array() ): mixed {
		$GLOBALS['cbuild_test_term_queries'][] = $args;
		$answer = $GLOBALS['cbuild_test_terms'] ?? array();
		return is_callable( $answer ) ? $answer( $args ) : $answer;
	}
}
if ( ! function_exists( 'wc_get_attribute_taxonomy_labels' ) ) {
	function wc_get_attribute_taxonomy_labels(): array {
		$GLOBALS['cbuild_test_attribute_label_reads'] = ( $GLOBALS['cbuild_test_attribute_label_reads'] ?? 0 ) + 1;
		return $GLOBALS['cbuild_test_attribute_labels'] ?? array();
	}
}
if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( string $transient ): mixed {
		return $GLOBALS['cbuild_test_transients'][ $transient ] ?? false;
	}
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( string $transient, mixed $value, int $expiration = 0 ): bool {
		$GLOBALS['cbuild_test_transients'][ $transient ] = $value;
		$GLOBALS['cbuild_test_transient_ttls'][ $transient ] = $expiration;
		return true;
	}
}
if ( ! function_exists( 'get_attached_file' ) ) {
	function get_attached_file( int $attachment_id, bool $unfiltered = false ): string|false {
		return $GLOBALS['cbuild_test_attached_files'][ $attachment_id ] ?? false;
	}
}
if ( ! function_exists( 'wp_get_original_image_path' ) ) {
	function wp_get_original_image_path( int $attachment_id, bool $unfiltered = false ): string|false {
		return $GLOBALS['cbuild_test_original_files'][ $attachment_id ] ?? false;
	}
}
if ( ! function_exists( 'wp_get_attachment_image_url' ) ) {
	function wp_get_attachment_image_url( int $attachment_id, string|array $size = 'thumbnail', bool $icon = false ): string|false {
		$GLOBALS['cbuild_test_image_url_sizes'][] = $size;
		return $GLOBALS['cbuild_test_image_urls'][ $attachment_id ] ?? false;
	}
}
if ( ! function_exists( 'wp_using_ext_object_cache' ) ) {
	function wp_using_ext_object_cache( ?bool $using = null ): bool {
		return $GLOBALS['cbuild_test_object_cache'] ?? false;
	}
}
if ( ! function_exists( 'wp_prime_option_caches' ) ) {
	function wp_prime_option_caches( array $options ): void {
		$GLOBALS['cbuild_test_primed_options'][] = $options;
	}
}

// A post's address, a redirect's check and a query's reading, for the builder's addresses and sign-in's way back
// (Front\BuilderAddress, KitAddress, KitRedirect and SignInReturn; TEST-1, D-2140).
if ( ! function_exists( 'get_permalink' ) ) {
	// A test names a post's address under its ID; any other is WordPress's plain one.
	function get_permalink( mixed $post = 0 ): string|false {
		$id = is_object( $post ) && isset( $post->ID ) ? (int) $post->ID : (int) $post;
		return $GLOBALS['cbuild_test_permalinks'][ $id ] ?? \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::HOME . '/?p=' . $id;
	}
}
if ( ! function_exists( 'wp_validate_redirect' ) ) {
	// As WordPress's, the shop's host `shop.test` (WordPressAddress, ALL-H4-8, D-2440).
	function wp_validate_redirect( string $location, string $fallback = '' ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::redirect( $location, $fallback );
	}
}
if ( ! function_exists( 'wp_parse_str' ) ) {
	function wp_parse_str( string $input_string, mixed &$result ): void {
		parse_str( $input_string, $result );
	}
}

// WooCommerce's price as wc_price() writes it (woocommerce/includes/wc-formatting-functions.php), with the symbol on
// the left and two decimals, the shop's own separator, for Admin\Settings\CardSummaries (TEST-1, D-2140).
if ( ! function_exists( 'wc_price' ) ) {
	function wc_price( float $price ): string {
		return '<span class="woocommerce-Price-amount amount"><bdi><span class="woocommerce-Price-currencySymbol">'
			. esc_html( get_woocommerce_currency_symbol() ) . '</span>' . number_format( $price, 2, wc_get_price_decimal_separator(), ',' ) . '</bdi></span>';
	}
}

// An option a test sets, else false as WordPress answers for one never saved; and a time in the site's zone, as
// wp_date() writes it without a locale's month names. For Admin\SiteTime's readers (TEST-1, D-2140).
if ( ! function_exists( 'get_option' ) ) {
	function get_option( string $option, mixed $default_value = false ): mixed {
		return $GLOBALS['cbuild_test_options'][ $option ] ?? $default_value;
	}
}
// WooCommerce's date and its format, as My builds writes a day (includes/class-wc-datetime.php,
// wc-formatting-functions.php): the date format option, or WordPress's default. For Front\SavedGraphicLine (#299).
if ( ! class_exists( 'WC_DateTime' ) ) {
	class WC_DateTime extends \DateTime {} // phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound, Generic.Classes.OpeningBraceSameLine.ContentAfterBrace -- A shim beside the others.
}
if ( ! function_exists( 'wc_format_datetime' ) ) {
	function wc_format_datetime( mixed $date, string $format = '' ): string {
		$format = '' !== $format ? $format : (string) get_option( 'date_format', 'F j, Y' );
		return $date instanceof \DateTimeInterface ? $date->format( $format ) : '';
	}
}
if ( ! function_exists( 'wp_date' ) ) {
	function wp_date( string $format, ?int $timestamp = null ): string|false {
		return ( new \DateTimeImmutable( '@' . ( $timestamp ?? 0 ) ) )->setTimezone( wp_timezone() )->format( $format );
	}
}

// wp-admin's addresses, the uploads folder's address, a transient's removal and an admin notice, as WordPress's own
// (wp-includes/link-template.php, functions.php, option.php), for the Builder's screens' parts that need no more
// (Admin\BuilderHooks, Check\ImageHost, FindingsTable, BuildTab\KeptRefusal and Form\Mount; TEST-1, D-2140).
if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( string $path = '' ): string {
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::HOME . '/wp-admin/' . ltrim( $path, '/' );
	}
}
if ( ! function_exists( 'get_edit_post_link' ) ) {
	function get_edit_post_link( int $post = 0, string $context = 'display' ): ?string {
		// None for a post a test names as gone, as WordPress answers for a post that is not there.
		if ( in_array( $post, $GLOBALS['cbuild_test_gone_posts'] ?? array(), true ) ) {
			return null;
		}
		return \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::HOME . '/wp-admin/post.php?post=' . $post . ( 'display' === $context ? '&amp;' : '&' ) . 'action=edit';
	}
}
if ( ! function_exists( 'wp_get_upload_dir' ) ) {
	// A test names the uploads' address; WordPress's usual one otherwise.
	function wp_get_upload_dir(): array {
		return array( 'baseurl' => $GLOBALS['cbuild_test_uploads_url'] ?? \CreativeBranding\SkateboardBuilder\Tests\Support\WordPressAddress::HOME . '/wp-content/uploads' );
	}
}
if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( string $transient ): bool {
		$had = isset( $GLOBALS['cbuild_test_transients'][ $transient ] );
		unset( $GLOBALS['cbuild_test_transients'][ $transient ] );
		return $had;
	}
}
if ( ! function_exists( 'wp_get_admin_notice' ) ) {
	// The markup WordPress 6.4's builds, for the arguments the plugin passes: a type, classes, attributes (a name
	// alone, or a name and its value) and the message, wrapped in a paragraph unless it says not to.
	function wp_get_admin_notice( string $message, array $args = array() ): string {
		$classes = 'notice' . ( isset( $args['type'] ) && '' !== $args['type'] ? ' notice-' . $args['type'] : '' );
		if ( ! empty( $args['additional_classes'] ) ) {
			$classes .= ' ' . implode( ' ', $args['additional_classes'] );
		}
		$attributes = '';
		foreach ( $args['attributes'] ?? array() as $name => $value ) {
			$attributes .= is_int( $name ) ? ' ' . $value : sprintf( ' %s="%s"', $name, esc_attr( (string) $value ) );
		}
		$wrap = $args['paragraph_wrap'] ?? true;
		return sprintf( '<div class="%1$s"%2$s>%3$s</div>', $classes, $attributes, $wrap ? '<p>' . $message . '</p>' : $message );
	}
}
// The taxonomies a test names, for Adapter\WooSourceFinds: none exists, and none is hierarchical, unless it is listed.
if ( ! function_exists( 'taxonomy_exists' ) ) {
	function taxonomy_exists( string $taxonomy ): bool {
		return isset( $GLOBALS['cbuild_test_taxonomies'][ $taxonomy ] );
	}
}
if ( ! function_exists( 'is_taxonomy_hierarchical' ) ) {
	function is_taxonomy_hierarchical( string $taxonomy ): bool {
		return true === ( $GLOBALS['cbuild_test_taxonomies'][ $taxonomy ] ?? false );
	}
}
if ( ! function_exists( 'get_term_children' ) ) {
	function get_term_children( int $term_id, string $taxonomy ): mixed {
		return $GLOBALS['cbuild_test_term_children'][ $taxonomy ][ $term_id ] ?? array();
	}
}
if ( ! function_exists( 'get_objects_in_term' ) ) {
	function get_objects_in_term( int|array $term_ids, string|array $taxonomies, array|string $args = array() ): mixed {
		$GLOBALS['cbuild_test_objects_asked'][] = array( $term_ids, $taxonomies );
		$found = array();
		foreach ( (array) $term_ids as $term ) {
			$found = array( ...$found, ...( $GLOBALS['cbuild_test_term_objects'][ is_string( $taxonomies ) ? $taxonomies : '' ][ $term ] ?? array() ) );
		}
		return $found;
	}
}
if ( ! function_exists( 'remove_query_arg' ) ) {
	// The form the plugin calls outside the integration suite: one key, from the request's own address.
	function remove_query_arg( string $key, string|false $url = false ): string {
		$address = false === $url ? (string) ( $_SERVER['REQUEST_URI'] ?? '' ) : $url;
		$base    = (string) strtok( $address, '?' );
		parse_str( (string) parse_url( $address, PHP_URL_QUERY ), $query );
		unset( $query[ $key ] );
		return array() === $query ? $base : $base . '?' . http_build_query( $query );
	}
}

// WordPress's image editor, as far as a display copy reads it (wp-includes/class-wp-image-editor.php): its size and its
// resize, which a test's mock answers. For Adapter\DisplayCopy (the whole read's W3-4, D-3906).
if ( ! class_exists( 'WP_Image_Editor' ) ) {
	abstract class WP_Image_Editor { // phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound -- A shim beside the others.
		/**
		 * The image's width and height.
		 *
		 * @return array{width: int, height: int}
		 */
		public function get_size() {
			return array(
				'width'  => 0,
				'height' => 0,
			);
		}

		/**
		 * Resizes the image.
		 *
		 * @param int|null   $max_w The most width.
		 * @param int|null   $max_h The most height.
		 * @param bool|array $crop  Whether to crop.
		 * @return true|\WP_Error
		 */
		abstract public function resize( $max_w, $max_h, $crop = false );
	}
}
// The queried object a test sets, and a post as WordPress gives one (wp-includes/class-wp-post.php), with the fields
// the plugin reads. For Front\QueriedKit (the 1.13.0 whole read's F6-2).
if ( ! class_exists( 'WP_Post' ) ) {
	final class WP_Post {
		public function __construct( public int $ID = 0, public string $post_type = 'post' ) {}
	}
}
if ( ! function_exists( 'get_queried_object' ) ) {
	function get_queried_object(): mixed {
		return $GLOBALS['cbuild_test_queried'] ?? null;
	}
}
// An option saved, and the rewrite rules flushed, recorded for a test. For Front\EndpointsFlush (F6-10).
if ( ! function_exists( 'update_option' ) ) {
	function update_option( string $option, mixed $value, mixed $autoload = null ): bool {
		$GLOBALS['cbuild_test_options'][ $option ] = $value;
		return true;
	}
}
if ( ! function_exists( 'flush_rewrite_rules' ) ) {
	function flush_rewrite_rules( bool $hard = true ): void {
		$GLOBALS['cbuild_test_flushed'][] = $hard;
	}
}
