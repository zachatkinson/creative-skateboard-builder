<?php
/**
 * CeilingCount.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\CeilingCount;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryTally;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 release audit's DRY finding 1 (D-3730): the count against the placements' ceiling, written once, with the
 * prefix it is kept under given to it.
 */
#[CoversClass( CeilingCount::class )]
final class CeilingCountTest extends TestCase {

	/** On the minute. */
	private const START = 1_800_000_000;

	public function test_each_prefix_is_a_count_of_its_own_and_every_one_has_the_same_ceiling(): void {
		$tally    = new InMemoryTally();
		$settings = new InMemoryShopSettings();
		$clock    = new FakeClock( self::START );
		$first    = new CeilingCount( $tally, $clock, $settings, 'first|' );
		$second   = new CeilingCount( $tally, $clock, $settings, 'second|' );
		for ( $times = 1; $times <= 600; ++$times ) {
			self::assertSame( 0, $first->wait( 'an address' ) );
		}
		self::assertSame( 60, $first->wait( 'an address' ), 'past the least, the minute is waited out' );
		self::assertSame( 0, $second->wait( 'an address' ), 'the other prefix counts apart' );
		self::assertSame( array( 120, 120 ), array_values( $tally->kept ), 'each count is kept two minutes' );
	}

	public function test_the_ceiling_and_the_window_are_written_in_the_one_class_alone(): void {
		self::assertSame( array( 'Service/CeilingCount.php' ), SourceCode::holding( 'PlacementCeiling::of(' ) );
	}
}
