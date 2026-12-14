<?php
/**
 * Whether a form came from the shop's own pages.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\SameOrigin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Audit SEC-1 (D-2270): `Sec-Fetch-Site` where the browser sends it, else the `Origin`'s host and port, else, where
 * there is no `Origin` or it is `null`, the `Referer`'s; nothing said is refused.
 */
final class SameOriginTest extends TestCase {

	/**
	 * The request's headers as they were.
	 *
	 * @var array<mixed>
	 */
	private array $was;

	protected function setUp(): void {
		$this->was = $_SERVER;
		unset( $_SERVER['HTTP_SEC_FETCH_SITE'], $_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_REFERER'] );
		$GLOBALS['cbuild_test_home_url'] = 'https://Shop.test:8443/sub';
	}

	protected function tearDown(): void {
		$_SERVER = $this->was;
		unset( $GLOBALS['cbuild_test_home_url'] );
	}

	/**
	 * @param array<string, mixed> $headers What the request sent.
	 * @param bool                 $same    Whether it is the shop's.
	 */
	#[DataProvider( 'requests' )]
	public function test_a_request_is_the_shops_only_where_the_browser_says_so( array $headers, bool $same ): void {
		foreach ( $headers as $name => $value ) {
			$_SERVER[ $name ] = $value;
		}
		self::assertSame( $same, SameOrigin::is() );
	}

	/**
	 * @return iterable<string, array{0: array<string, mixed>, 1: bool}>
	 */
	public static function requests(): iterable {
		yield 'same-origin by fetch metadata' => array( array( 'HTTP_SEC_FETCH_SITE' => ' same-origin ' ), true );
		yield 'same-origin, whatever the origin says' => array( array( 'HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_ORIGIN' => 'https://attacker.example' ), true );
		yield 'cross-site by fetch metadata, whatever the origin says' => array( array( 'HTTP_SEC_FETCH_SITE' => 'cross-site', 'HTTP_ORIGIN' => 'https://shop.test:8443' ), false );
		yield 'same-site is another origin' => array( array( 'HTTP_SEC_FETCH_SITE' => 'same-site' ), false );
		yield 'none is no page of the shop' => array( array( 'HTTP_SEC_FETCH_SITE' => 'none' ), false );
		yield 'the shop\'s origin, its host in any case' => array( array( 'HTTP_ORIGIN' => 'https://SHOP.test:8443' ), true );
		yield 'the shop\'s origin, with the shop as referer too' => array( array( 'HTTP_ORIGIN' => 'https://shop.test:8443', 'HTTP_REFERER' => 'https://attacker.example/' ), true );
		yield 'another origin, the shop as referer' => array( array( 'HTTP_ORIGIN' => 'https://attacker.example', 'HTTP_REFERER' => 'https://shop.test:8443/sub/build/' ), false );
		yield 'the shop\'s host on another port' => array( array( 'HTTP_ORIGIN' => 'https://shop.test' ), false );
		yield 'a host that ends with the shop\'s' => array( array( 'HTTP_ORIGIN' => 'https://evilshop.test:8443' ), false );
		yield 'a null origin, the shop as referer' => array( array( 'HTTP_ORIGIN' => 'null', 'HTTP_REFERER' => 'https://shop.test:8443/sub/build/?a=1' ), true );
		yield 'no origin, the shop as referer' => array( array( 'HTTP_REFERER' => 'https://shop.test:8443/' ), true );
		yield 'a null origin, another referer' => array( array( 'HTTP_ORIGIN' => 'null', 'HTTP_REFERER' => 'https://attacker.example/' ), false );
		yield 'a referer with no host' => array( array( 'HTTP_REFERER' => '/sub/build/' ), false );
		yield 'an origin that is no address' => array( array( 'HTTP_ORIGIN' => 'http:///' ), false );
		yield 'a header that is no string' => array( array( 'HTTP_SEC_FETCH_SITE' => array( 'same-origin' ), 'HTTP_ORIGIN' => array( 'https://shop.test:8443' ) ), false );
		yield 'nothing said' => array( array(), false );
	}

	public function test_a_site_with_no_host_takes_no_form(): void {
		$GLOBALS['cbuild_test_home_url'] = '/';
		$_SERVER['HTTP_REFERER']         = '/';
		self::assertFalse( SameOrigin::is() );
	}

	public function test_the_default_port_is_the_same_whether_said_or_not_only_where_both_leave_it_out(): void {
		$GLOBALS['cbuild_test_home_url'] = 'https://shop.test';
		$_SERVER['HTTP_ORIGIN']          = 'https://shop.test';
		self::assertTrue( SameOrigin::is() );
	}

	// The 1.11.0 audit's ALL-D-10 (D-3411): an origin is its scheme, host and port. An http page on the shop's host is
	// another origin, and a default port written out is the same as one left out.
	public function test_the_scheme_counts_and_a_default_port_written_out_is_the_same_as_none(): void {
		$GLOBALS['cbuild_test_home_url'] = 'https://shop.test';
		$_SERVER['HTTP_ORIGIN']          = 'http://shop.test';
		self::assertFalse( SameOrigin::is(), 'http beside https' );
		$_SERVER['HTTP_ORIGIN'] = 'https://shop.test:443';
		self::assertTrue( SameOrigin::is(), 'https\'s own port, written out' );
		$_SERVER['HTTP_ORIGIN'] = 'http://shop.test:443';
		self::assertFalse( SameOrigin::is(), 'http on 443' );
		$GLOBALS['cbuild_test_home_url'] = 'http://shop.test:80/';
		$_SERVER['HTTP_ORIGIN']          = 'http://shop.test';
		self::assertTrue( SameOrigin::is(), 'http\'s own port, written out on the site' );
		$_SERVER['HTTP_ORIGIN'] = 'https://shop.test:80';
		self::assertFalse( SameOrigin::is() );
	}

	// The scheme is read whatever its case, and a scheme with no port of its own is none, not a port 0 or 1.
	public function test_the_scheme_is_read_in_any_case_and_another_scheme_has_no_port_of_its_own(): void {
		$GLOBALS['cbuild_test_home_url'] = 'https://shop.test';
		$_SERVER['HTTP_ORIGIN']          = 'HTTPS://shop.test';
		self::assertTrue( SameOrigin::is(), 'the scheme in capitals' );
		$_SERVER['HTTP_ORIGIN'] = 'ftp://shop.test';
		self::assertFalse( SameOrigin::is(), 'another scheme, with no port of its own' );
		$GLOBALS['cbuild_test_home_url'] = 'ftp://shop.test:1';
		self::assertFalse( SameOrigin::is(), 'port 1 is not one left out' );
		$GLOBALS['cbuild_test_home_url'] = 'ftp://shop.test';
		self::assertTrue( SameOrigin::is(), 'both leave it out' );
	}
}
