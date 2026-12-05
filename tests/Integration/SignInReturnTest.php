<?php
/**
 * The review's Sign in, and the way back to the build.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\SignInReturn;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S14-9 with O9 (D-1702, D-1825): "Sign in to save this build" goes to the shop's My account page
 * with the build as `redirect_to`, and to WordPress's login where the shop has none. WooCommerce's form carries
 * `redirect_to` back as its `redirect` field (11.2.0 and later), so the plugin prints none of its own (#244, D-2007);
 * its field, kept for 1.7.0's hook during an update, holds only a builder's address on the site.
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
	 * What the plugin's field prints, as 1.7.0's `SavedBuildHooks` still hooks it in a request begun before an update.
	 *
	 * @param string|null $back The request's `redirect_to`, if it has one.
	 */
	private function form( ?string $back ): string {
		if ( null !== $back ) {
			$_GET['redirect_to'] = wp_slash( $back );
		}
		ob_start();
		SignInReturn::field();
		return (string) ob_get_clean();
	}

	public function test_the_sign_in_form_carries_the_build_back_as_woocommerce_reads_it(): void {
		$printed = $this->form( self::build() );
		self::assertSame( 1, preg_match( '/<input type="hidden" name="redirect" value="([^"]*)" \/>/', $printed, $field ), $printed );
		self::assertSame( self::build(), html_entity_decode( $field[1], ENT_QUOTES ) );
	}

	/**
	 * Cowork's 1.7.0 review, F6 (#244): WooCommerce 11.2.0 and later print the request's `redirect_to` as `redirect` at
	 * the end of the login form (`BlockTypesController::redirect_to_field()`, src/Blocks/BlockTypesController.php:88
	 * and :464-470 in 11.3.1), so the plugin's own made two. The whole form, as My account draws it, holds one.
	 */
	public function test_woocommerces_whole_sign_in_form_holds_one_redirect_field_and_it_is_the_build(): void {
		$_GET['redirect_to'] = wp_slash( self::build() );
		update_option( 'woocommerce_enable_myaccount_registration', 'no' );
		ob_start();
		wc_get_template( 'myaccount/form-login.php' );
		$printed = (string) ob_get_clean();
		self::assertSame( 1, preg_match_all( '/<input type="hidden" name="redirect" value="([^"]*)"/', $printed, $fields ), $printed );
		self::assertSame( self::build(), html_entity_decode( $fields[1][0], ENT_QUOTES ) );
	}

	public function test_the_form_carries_nothing_back_but_a_builders_address_on_the_site(): void {
		self::assertSame( '', $this->form( null ), 'no redirect_to' );
		self::assertSame( '', $this->form( home_url( '/shop/' ) ), 'an address on the site that is no builder\'s' );
		self::assertSame( '', $this->form( 'https://elsewhere.example.com/?cbuild%5Bdeck%5D=12' ), 'a builder\'s address off the site' );
		self::assertSame( '', $this->form( '//elsewhere.example.com/?cbuild=1' ), 'off the site, with no scheme' );
	}
}
