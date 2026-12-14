<?php
/**
 * GraphicReadRate.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicReadRate;
use CreativeBranding\SkateboardBuilder\Service\PlacementRate;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryTally;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The whole pass's ALL-O-15 (D-2839): the image route's reads are counted by address a minute, apart from every other
 * count, so a loop over guessed tokens waits and a page of saved builds' thumbnails does not.
 */
#[CoversClass( GraphicReadRate::class )]
final class GraphicReadRateTest extends TestCase {

	/** Twenty seconds into a minute. */
	private const NOW = 1_800_000_020;

	/**
	 * The shop's rate limit, and the most reads a minute it gives.
	 *
	 * @return array<string, array{int, int}>
	 */
	public static function limits(): array {
		return array(
			'the least, whatever the shop set' => array( \CreativeBranding\SkateboardBuilder\Service\RouteTerms::RATE_MIN, 600 ),
			'five times a higher limit'        => array( 300, 1500 ),
		);
	}

	#[DataProvider( 'limits' )]
	public function test_the_read_past_the_most_waits_out_the_minute_and_the_next_minute_counts_again( int $limit, int $most ): void {
		$settings        = new InMemoryShopSettings();
		$settings->terms = BuildTerms::read( array( \CreativeBranding\SkateboardBuilder\Service\RouteTerms::RATE => $limit ) );
		$clock           = new FakeClock( self::NOW );
		$rate            = new GraphicReadRate( new InMemoryTally(), $clock, $settings );
		$waits           = array();
		for ( $read = 1; $read <= $most + 1; ++$read ) {
			$waits[ $read ] = $rate->wait( 'an address' );
		}
		self::assertSame( array( 0, 0, 40 ), array( $waits[1], $waits[ $most ], $waits[ $most + 1 ] ) );
		self::assertSame( 0, $rate->wait( 'another address' ), 'each address apart' );
		$clock->advance( 40 );
		self::assertSame( 0, $rate->wait( 'an address' ) );
	}

	public function test_reads_are_counted_apart_from_placements_under_a_salted_hash_kept_two_minutes(): void {
		$tally    = new InMemoryTally();
		$settings = new InMemoryShopSettings();
		$clock    = new FakeClock( self::NOW );
		( new GraphicReadRate( $tally, $clock, $settings ) )->wait( 'an address' );
		$read = (string) array_key_first( $tally->counts );
		self::assertSame( substr( hash_hmac( 'sha256', 'graphic-read|' . intdiv( self::NOW, 60 ) . '|an address', 'a secret of the site' ), 0, 40 ), $read );
		self::assertSame( array( $read => 120 ), $tally->kept );
		( new PlacementRate( $tally, $clock, $settings ) )->wait( 'an address' );
		self::assertCount( 2, $tally->counts, 'a placement is another count' );
		self::assertSame( 1, $tally->counts[ $read ] );
	}
}
