<?php
/**
 * PlacementRate.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Service\PlacementRate;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryTally;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Audit #18 (D-2235): placements are counted by address a minute apart from the builder's requests, five times the
 * shop's rate limit and never fewer than a drag sends, and the one past it waits out the minute.
 */
#[CoversClass( PlacementRate::class )]
final class PlacementRateTest extends TestCase {

	/** On the minute. */
	private const START = 1_800_000_000;

	private InMemoryTally $tally;

	private FakeClock $clock;

	private InMemoryShopSettings $settings;

	private PlacementRate $rate;

	protected function setUp(): void {
		$this->tally    = new InMemoryTally();
		$this->clock    = new FakeClock( self::START );
		$this->settings = new InMemoryShopSettings();
		$this->rate     = new PlacementRate( $this->tally, $this->clock, $this->settings );
	}

	public function test_five_times_the_shops_limit_are_taken_and_the_next_waits_out_the_minute(): void {
		$this->settings->terms = BuildTerms::read( array( RouteTerms::RATE => 200 ) );
		$this->clock->advance( 17 );
		self::assertSame( 1000, $this->taken( 'cb007109', 1001 ) );
		self::assertSame( 43, $this->rate->wait( 'cb007109' ) );
		self::assertSame( 0, $this->rate->wait( 'another' ), 'each address apart' );
		$this->clock->advance( 43 );
		self::assertSame( 0, $this->rate->wait( 'cb007109' ), 'a new minute counts again' );
	}

	public function test_never_fewer_than_a_drag_sends_in_a_minute(): void {
		$this->settings->terms = BuildTerms::read( array( RouteTerms::RATE => RouteTerms::RATE_MIN ) );
		self::assertSame( 600, $this->taken( 'cb007109', 601 ) );
		self::assertSame( 600, PlacementRate::LEAST );
		self::assertSame( 5, PlacementRate::TIMES );
	}

	public function test_what_is_kept_is_a_salted_hash_for_the_minute_apart_from_the_builders_count(): void {
		$this->rate->wait( 'cb007109' );
		$key = (string) array_key_first( $this->tally->counts );
		self::assertSame( substr( hash_hmac( 'sha256', 'placement|' . intdiv( self::START, 60 ) . '|cb007109', 'a secret of the site' ), 0, 40 ), $key );
		self::assertSame( array( $key => 120 ), $this->tally->kept );
	}

	/**
	 * How many of some placements were taken before one waited.
	 *
	 * @param string $who   The sender.
	 * @param int    $tries How many to send.
	 */
	private function taken( string $who, int $tries ): int {
		for ( $sent = 0; $sent < $tries; $sent++ ) {
			if ( $this->rate->wait( $who ) > 0 ) {
				return $sent;
			}
		}
		return $tries;
	}
}
