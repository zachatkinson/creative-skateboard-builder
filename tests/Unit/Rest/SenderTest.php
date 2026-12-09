<?php
/**
 * Sender.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Rest;

use CreativeBranding\SkateboardBuilder\Rest\Sender;
use PHPUnit\Framework\TestCase;

/**
 * Where a request came from, read in one place for the routes and the plain form (D-2220, audit #16): the connection's
 * address, and the trusted header from the route's request or the server's.
 */
final class SenderTest extends TestCase {

	/**
	 * The server's variables before each test.
	 *
	 * @var array<mixed>
	 */
	private array $before;

	protected function setUp(): void {
		$this->before = $_SERVER;
	}

	protected function tearDown(): void {
		$_SERVER = $this->before;
	}

	public function test_the_connections_address_is_read_as_an_address_or_not_at_all(): void {
		$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
		self::assertSame( array( '203.0.113.9', '' ), Sender::of( '' ) );
		$_SERVER['REMOTE_ADDR'] = 'not an address';
		self::assertSame( array( '', '' ), Sender::of( '' ) );
		unset( $_SERVER['REMOTE_ADDR'] );
		self::assertSame( array( '', '' ), Sender::of( '' ) );
	}

	public function test_a_forms_header_is_the_servers_by_its_name(): void {
		$_SERVER['REMOTE_ADDR']          = '10.0.0.1';
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '192.0.2.1, 203.0.113.9';
		self::assertSame( array( '10.0.0.1', '192.0.2.1, 203.0.113.9' ), Sender::of( 'X-Forwarded-For' ) );
		self::assertSame( array( '10.0.0.1', '192.0.2.1, 203.0.113.9' ), Sender::of( 'x-forwarded-for' ), 'named in any case' );
		self::assertSame( 'cb007109', Sender::who( 'X-Forwarded-For' ), 'the last address, which the proxy wrote' );
		self::assertSame( array( '10.0.0.1', '' ), Sender::of( 'X-Real-IP' ), 'a header not sent' );
		self::assertSame( array( '10.0.0.1', '' ), Sender::of( '' ), 'no header named, none read' );
		self::assertSame( '0a000001', Sender::who( '' ) );
		$_SERVER['HTTP_X_REAL_IP'] = array( '203.0.113.9' );
		self::assertSame( array( '10.0.0.1', '' ), Sender::of( 'X-Real-IP' ), 'a header that is not text' );
		$_SERVER['HTTP_X_REAL_IP'] = "203.0.113.9\n<b>";
		self::assertSame( array( '10.0.0.1', '203.0.113.9' ), Sender::of( 'X-Real-IP' ), 'read as text' );
		$_SERVER['HTTP_X_REAL_IP'] = '203.0.113.\\9';
		self::assertSame( array( '10.0.0.1', '203.0.113.9' ), Sender::of( 'X-Real-IP' ), 'unslashed' );
	}

	public function test_a_routes_header_is_the_one_its_request_sent(): void {
		$_SERVER['REMOTE_ADDR']          = '10.0.0.1';
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.1';
		self::assertSame( array( '10.0.0.1', '203.0.113.9' ), Sender::of( 'X-Forwarded-For', '203.0.113.9' ) );
		self::assertSame( array( '10.0.0.1', '' ), Sender::of( 'X-Forwarded-For', '' ), 'none sent with the request' );
		self::assertSame( array( '10.0.0.1', '' ), Sender::of( '', '203.0.113.9' ), 'no header named, none read' );
		self::assertSame( 'cb007109', Sender::who( 'X-Forwarded-For', '203.0.113.9 ' ) );
	}
}
