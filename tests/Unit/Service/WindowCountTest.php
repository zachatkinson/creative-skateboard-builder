<?php
/**
 * The one count behind the plugin's limits.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\WindowCount;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryTally;
use PHPUnit\Framework\TestCase;

/**
 * COH-3 (D-2286): MinuteCount, PlacementRate and UploadRate count here, each under its own name, by the keys they
 * kept before, so a count under way when the release lands goes on.
 */
final class WindowCountTest extends TestCase {

	public function test_a_count_past_the_most_waits_the_rest_of_its_window_under_the_key_kept_before(): void {
		$tally = new InMemoryTally();
		$now   = 1_800_000_045;
		self::assertSame( 0, WindowCount::wait( $tally, $now, 'placement|', 'who', 60, 2, 120 ) );
		self::assertSame( 0, WindowCount::wait( $tally, $now, 'placement|', 'who', 60, 2, 120 ), 'the most itself is taken' );
		self::assertSame( 15, WindowCount::wait( $tally, $now, 'placement|', 'who', 60, 2, 120 ), 'the rest of the minute' );
		$key = substr( hash_hmac( 'sha256', 'placement|' . intdiv( $now, 60 ) . '|who', $tally->salt() ), 0, 40 );
		self::assertSame( array( $key ), array_keys( $tally->counts ), 'the key PlacementRate kept' );
		self::assertSame( 120, $tally->kept[ $key ] ?? null, 'kept as long as asked' );
		self::assertSame( 0, WindowCount::wait( $tally, $now, '', 'who', 60, 2, 120 ), 'another name is another count' );
		self::assertSame( 0, WindowCount::wait( $tally, $now, 'placement|', 'other', 60, 2, 120 ), 'another sender too' );
		self::assertSame( 0, WindowCount::wait( $tally, $now + 15, 'placement|', 'who', 60, 2, 120 ), 'and the next window' );
		self::assertSame( 3600 - 45, WindowCount::wait( $tally, $now, 'graphic|', 'who', 3600, 0, 3600 ), 'an hour\'s window' );
	}
}
