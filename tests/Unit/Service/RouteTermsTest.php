<?php
/**
 * RouteTerms.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * S1-17, D-1633: the state route's rate limit and proxy header read from the settings outside the domain, each
 * missing or malformed one as its default, and as the build terms read them for 1.6.0.
 */
final class RouteTermsTest extends TestCase {

	public function test_the_settings_are_read_and_anything_else_is_the_default(): void {
		$terms = RouteTerms::read(
			array(
				RouteTerms::RATE  => 300,
				RouteTerms::PROXY => 'X-Forwarded-For',
			)
		);
		self::assertSame( array( 300, 'X-Forwarded-For' ), array( $terms->rateLimit, $terms->proxyHeader ) );
		foreach ( array( null, 'nope', array(), array( RouteTerms::RATE => '300', RouteTerms::PROXY => 'X Forwarded' ) ) as $stored ) {
			$terms = RouteTerms::read( $stored );
			self::assertSame( array( RouteTerms::RATE_DEFAULT, '' ), array( $terms->rateLimit, $terms->proxyHeader ), var_export( $stored, true ) );
		}
		self::assertSame( array( 'rate_limit', 'trusted_proxy_header', 120, 10, 6000 ), array( RouteTerms::RATE, RouteTerms::PROXY, RouteTerms::RATE_DEFAULT, RouteTerms::RATE_MIN, RouteTerms::RATE_MAX ) );
	}

	public function test_a_rate_is_a_whole_number_from_the_least_to_the_most(): void {
		foreach ( array( 10, 11, 120, 5999, 6000 ) as $rate ) {
			self::assertSame( $rate, RouteTerms::rateFrom( $rate ) );
		}
		foreach ( array( 9, 6001, 0, -10, '120', 120.0, null ) as $rate ) {
			self::assertNull( RouteTerms::rateFrom( $rate ), var_export( $rate, true ) );
		}
	}

	public function test_a_header_is_a_name_of_up_to_64_characters_or_none(): void {
		foreach ( array( '', 'X', 'X-Real-IP', 'CF-Connecting-IP', 'a' . str_repeat( 'b', 63 ) ) as $header ) {
			self::assertSame( $header, RouteTerms::headerFrom( $header ) );
		}
		foreach ( array( '1X', '-X', 'X_Real', 'X Real', "X\n", 'a' . str_repeat( 'b', 64 ), 'Ü', null, 7 ) as $header ) {
			self::assertNull( RouteTerms::headerFrom( $header ), var_export( $header, true ) );
		}
	}

	// The build terms still read and write the same two settings, which the route terms read through them, though no
	// previous release's copy of the route terms reads them from 1.15.0 (D-1956, D-4120); both give the same answer.
	public function test_the_build_terms_read_them_the_same_way(): void {
		foreach ( array( array(), array( 'rate_limit' => 9, 'trusted_proxy_header' => 'X-A' ), array( 'rate_limit' => 6000, 'trusted_proxy_header' => '1' ) ) as $stored ) {
			$route = RouteTerms::read( $stored );
			$build = BuildTerms::read( $stored );
			self::assertSame( array( $build->rateLimit, $build->proxyHeader ), array( $route->rateLimit, $route->proxyHeader ) );
		}
	}

	/**
	 * The route's rules are written here and read nothing of `BuildTerms`, so the next release's previous release, this
	 * one, reaches none of `BuildTerms`' copies, and 1.15.0's analysis finds them called by `BuildTerms` alone; until
	 * 1.14.0 they delegated, as 1.13.0's did (the 1.14.0 audit's DOM-9, D-4120). Their values agreeing with `BuildTerms`' is the test above; this
	 * one is structural.
	 */
	public function test_the_route_s_rules_read_nothing_of_the_build_terms(): void {
		self::assertStringNotContainsString( 'BuildTerms', SourceCode::code( 'src/Service/RouteTerms.php' ) );
	}
}
