<?php
/**
 * UploadRate and CountedAddress.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\CountedAddress;
use CreativeBranding\SkateboardBuilder\Service\UploadRate;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryTally;
use PHPUnit\Framework\TestCase;

/**
 * The graphics' hourly count (D-2220): an address's uploads counted by the clock hour under a salted hash that lasts
 * the hour, and the address read as the rate limit reads it.
 */
final class UploadRateTest extends TestCase {

	/** On the hour. */
	private const START = 1_800_000_000;

	private InMemoryTally $tally;

	private FakeClock $clock;

	private UploadRate $rate;

	protected function setUp(): void {
		$this->tally = new InMemoryTally();
		$this->clock = new FakeClock( self::START );
		$this->rate  = new UploadRate( $this->tally, $this->clock );
	}

	public function test_the_upload_past_the_most_waits_out_the_hour(): void {
		self::assertSame( 0, $this->rate->wait( 'cb007109', 2 ) );
		$this->clock->advance( 1000 );
		self::assertSame( 0, $this->rate->wait( 'cb007109', 2 ), 'the most itself is taken' );
		self::assertSame( 2600, $this->rate->wait( 'cb007109', 2 ) );
		self::assertSame( 0, $this->rate->wait( 'another', 2 ), 'each address apart' );
		$this->clock->advance( 2600 );
		self::assertSame( 0, $this->rate->wait( 'cb007109', 2 ), 'a new hour counts again' );
	}

	public function test_what_is_kept_is_a_salted_hash_for_the_hour_and_never_the_address(): void {
		$this->rate->wait( 'cb007109', 5 );
		$key = (string) array_key_first( $this->tally->counts );
		self::assertSame( substr( hash_hmac( 'sha256', 'graphic|' . intdiv( self::START, 3600 ) . '|cb007109', 'a secret of the site' ), 0, 40 ), $key );
		self::assertSame( array( $key => 3600 ), $this->tally->kept );
		self::assertSame( 3600, UploadRate::WINDOW );
	}

	public function test_an_address_is_counted_as_the_rate_limit_counts_it(): void {
		self::assertSame( 'cb007109', CountedAddress::of( '203.0.113.9' ) );
		self::assertSame( 'cb007109', CountedAddress::of( '10.0.0.1', '192.0.2.1, 203.0.113.9' ), 'the last of the proxy\'s list' );
		self::assertSame( 'cb007109', CountedAddress::of( '::ffff:203.0.113.9' ) );
		self::assertSame( '20010db800010002', CountedAddress::of( '2001:db8:1:2::1' ), 'an IPv6 address by its /64' );
		self::assertSame( '0a000001', CountedAddress::of( '10.0.0.1', 'unknown' ), 'a header with no address is the connection' );
		self::assertSame( '', CountedAddress::of( 'not an address' ) );
	}
}
