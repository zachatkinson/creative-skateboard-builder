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
 * After its form signs a customer in, `WC_Form_Handler::process_login()` goes to `$_POST['redirect']`, else the referer,
 * else My account, checking the address with `wp_validate_redirect()` (WooCommerce 11.3.1,
 * `includes/class-wc-form-handler.php:1258-1268`). WooCommerce 11.2.0 and later print the request's `redirect_to` as
 * that `redirect` field at the end of the login form (`BlockTypesController::redirect_to_field()`,
 * `src/Blocks/BlockTypesController.php:88` and `:464-470` in 11.3.1), so the address Sign in goes to is all the way
 * back needs. `field()` is no longer hooked: it printed a second field, holding the same address (Cowork's 1.7.0
 * review, F6, #244, D-2007). It stays for 1.7.0's `SavedBuildHooks`, which a request begun before an update may
 * still run (D-1825).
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
	 * The hidden `redirect` field on WooCommerce's sign-in form, where the request asks to come back to a build: only
	 * for a builder's address (it carries `BuildLink::PARAM`) that `wp_validate_redirect()` keeps on the site.
	 *
	 * @since 1.7.0
	 * @since 1.8.0 No longer hooked: WooCommerce prints the field itself (D-2007).
	 *
	 * @api 1.7.0's `SavedBuildHooks` hooks it by name on `woocommerce_login_form`, in a request begun before an update
	 * (D-1825, D-2007).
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
		// An address WordPress refuses is empty, and an empty address carries no build (D-2140).
		$to    = wp_validate_redirect( $sent, '' );
		$query = array();
		wp_parse_str( (string) wp_parse_url( $to, PHP_URL_QUERY ), $query );
		return isset( $query[ BuildLink::PARAM ] ) ? $to : null;
	}
}
