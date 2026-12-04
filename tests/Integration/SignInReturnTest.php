<?php
/**
 * The review's Sign in, and the way back to the build.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Front\SignInReturn;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S14-9 with O9 (D-1702, D-1825): "Sign in to save this build" goes to the shop's My account page
 * with the build as `redirect_to`, and to WordPress's login where the shop has none. WooCommerce reads no
 * `redirect_to` (WooCommerce 11.3.1, `includes/class-wc-form-handler.php:1258-1268`), so its form is given a hidden
 * `redirect` field holding it, only for a builder's address on the site.
 */
final class SignInReturnTest extends IntegrationTestCase {

	/**
	 * A build's address on the site, as the review links it.
	 */
	private static function build(): string {
		return add_query_arg( array( 'cbuild' => array( 'deck' => '12', 'step' => 'review' ) ), home_url( '/builder/' ) );
	}

	public function tear_down(): void {
		unset( $_GET['redirect_to'] );
		parent::tear_down();
	}

	public function test_sign_in_goes_to_my_account_and_back_to_the_build(): void {
		$account = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'My account',
			)
		);
		update_option( 'woocommerce_myaccount_page_id', $account );
		clean_post_cache( $account );
		$queries = get_num_queries();
		$to      = SignInReturn::address( self::build() );
		self::assertSame( $queries, get_num_queries(), 'the address asks the database nothing' );
		// The page by its ID, which WordPress's canonical redirect sends on to its address with redirect_to kept: the
		// page's own address would load it on every cold answer of the state route, two queries more (D-1664).
		self::assertStringStartsWith( home_url( '/' ), $to );
		$query = array();
		wp_parse_str( (string) wp_parse_url( $to, PHP_URL_QUERY ), $query );
		self::assertSame( (string) $account, $query['page_id'] ?? null );
		self::assertSame( self::build(), $query['redirect_to'] ?? null );
	}

	public function test_a_shop_with_no_my_account_page_signs_in_through_wordpress(): void {
		update_option( 'woocommerce_myaccount_page_id', 0 );
		self::assertSame( wp_login_url( self::build() ), SignInReturn::address( self::build() ) );
	}

	/**
	 * What WooCommerce's sign-in form prints from its hook, the plugin's answer registered.
	 *
	 * @param string|null $back The request's `redirect_to`, if it has one.
	 */
	private function form( ?string $back ): string {
		if ( null !== $back ) {
			$_GET['redirect_to'] = wp_slash( $back );
		}
		remove_all_actions( 'woocommerce_login_form' );
		$this->service( SavedBuildHooks::class )->register();
		ob_start();
		do_action( 'woocommerce_login_form' );
		return (string) ob_get_clean();
	}

	public function test_the_sign_in_form_carries_the_build_back_as_woocommerce_reads_it(): void {
		$printed = $this->form( self::build() );
		self::assertSame( 1, preg_match( '/<input type="hidden" name="redirect" value="([^"]*)" \/>/', $printed, $field ), $printed );
		self::assertSame( self::build(), html_entity_decode( $field[1], ENT_QUOTES ) );
	}

	public function test_the_form_carries_nothing_back_but_a_builders_address_on_the_site(): void {
		self::assertSame( '', $this->form( null ), 'no redirect_to' );
		self::assertSame( '', $this->form( home_url( '/shop/' ) ), 'an address on the site that is no builder\'s' );
		self::assertSame( '', $this->form( 'https://elsewhere.example.com/?cbuild%5Bdeck%5D=12' ), 'a builder\'s address off the site' );
		self::assertSame( '', $this->form( '//elsewhere.example.com/?cbuild=1' ), 'off the site, with no scheme' );
	}
}
