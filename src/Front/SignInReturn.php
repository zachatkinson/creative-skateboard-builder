<?php
/**
 * Signing in to save a build, and the way back to it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The review's "Sign in to save this build" goes to the shop's My account page, where a WooCommerce shop signs its
 * customers in, with the build's address as `redirect_to`; where the shop has no My account page, to WordPress's own
 * form, which reads `redirect_to` itself (D-217, D-1702).
 *
 * WooCommerce does not read `redirect_to`. After its form signs a customer in, `WC_Form_Handler::process_login()` goes
 * to `$_POST['redirect']`, else the referer, else My account (WooCommerce 11.3.1,
 * `includes/class-wc-form-handler.php:1258-1268`), and its form prints no `redirect` field. So `SavedBuildHooks` answers
 * `woocommerce_login_form` with this class's field, holding the request's `redirect_to`, only when it is a builder's address
 * (it carries `BuildLink::PARAM`) that `wp_validate_redirect()` keeps on the site. WooCommerce checks it again before
 * it goes there (D-1825).
 *
 * @since 1.7.0
 */
final class SignInReturn {

	/**
	 * Where Sign in goes, to come back to this address.
	 *
	 * @since 1.7.0
	 *
	 * @param string $back The build's address.
	 */
	public static function address( string $back ): string {
		$account = wc_get_page_id( 'myaccount' );
		if ( $account < 1 ) {
			return wp_login_url( $back );
		}
		// The page by its ID, which WordPress's canonical redirect sends on to the page's address, redirect_to kept.
		// The address itself loads the page, two queries on every cold answer of the state route (D-1664).
		return add_query_arg(
			array(
				'page_id'     => $account,
				'redirect_to' => rawurlencode( $back ),
			),
			home_url( '/' )
		);
	}

	/**
	 * The hidden `redirect` field on WooCommerce's sign-in form, where the request asks to come back to a build.
	 *
	 * @since 1.7.0
	 */
	public static function field(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- An address to go back to, read as WordPress's login reads it: checked by back(), escaped on output, and checked again by WooCommerce.
		$back = self::back( wp_unslash( $_GET['redirect_to'] ?? null ) );
		if ( null !== $back ) {
			printf( '<input type="hidden" name="redirect" value="%s" />', esc_url( $back ) );
		}
	}

	/**
	 * The address to come back to, or null where it is none of the builder's or leaves the site.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $sent What the request sent.
	 */
	public static function back( mixed $sent ): ?string {
		if ( ! is_string( $sent ) || '' === $sent ) {
			return null;
		}
		$to = wp_validate_redirect( $sent, '' );
		if ( '' === $to ) {
			return null;
		}
		$query = array();
		wp_parse_str( (string) wp_parse_url( $to, PHP_URL_QUERY ), $query );
		return isset( $query[ BuildLink::PARAM ] ) ? $to : null;
	}
}
