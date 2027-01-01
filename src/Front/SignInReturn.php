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
 * back needs. `field()`, which printed a second field holding the same address, was unhooked in 1.8.0 (Cowork's 1.7.0
 * review, F6, #244, D-2007), and went with the `back()` it read in 1.16.0, as no release a shop updates from calls it
 * (D-1825, D-4281).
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
}
