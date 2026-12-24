<?php
/**
 * Origin: an address's scheme, host and port, the scheme's own port folded in.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\Origin;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-203 (D-4148).
 */
#[CoversClass( Origin::class )]
final class OriginTest extends TestCase {

	public function test_an_origin_is_its_scheme_host_and_port_in_lower_case_the_schemes_own_port_where_none_is_written(): void {
		self::assertSame( array( 'https', 'shop.example.com', 443 ), Origin::of( 'HTTPS://Shop.Example.com/path' ) );
		self::assertSame( array( 'https', 'shop.example.com', 443 ), Origin::of( 'https://shop.example.com:443/' ) );
		self::assertSame( array( 'http', 'shop.example.com', 80 ), Origin::of( 'http://shop.example.com' ) );
		self::assertSame( array( 'http', 'shop.example.com', 8080 ), Origin::of( 'http://shop.example.com:8080' ) );
		self::assertSame( array( 'ftp', 'shop.example.com', null ), Origin::of( 'ftp://shop.example.com' ), 'no port of its own' );
	}

	public function test_an_address_with_no_scheme_takes_the_one_given_and_one_with_no_host_has_none(): void {
		self::assertSame( array( '', 'shop.example.com', null ), Origin::of( '//shop.example.com/uploads' ) );
		self::assertSame( array( 'https', 'shop.example.com', 443 ), Origin::of( '//shop.example.com/uploads', 'HTTPS' ) );
		self::assertNull( Origin::of( '/wp-content/uploads' ) );
	}
}
