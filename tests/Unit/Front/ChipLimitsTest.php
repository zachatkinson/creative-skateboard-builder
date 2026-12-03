<?php
/**
 * The chips' limits, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Look\ChipLimits;
use CreativeBranding\SkateboardBuilder\Domain\Look\Chips;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's FRONT-6 (D-1636): a link kept `array( 4, 20 )` of its own while the route's schema read
 * `Chips::MOST` and a literal 20. Both now read `Chips::MOST` and `ChipLimits::VALUES`.
 */
final class ChipLimitsTest extends TestCase {

	public function test_the_route_and_a_link_keep_the_same_limits(): void {
		$schema = BuildArguments::all()['chips'];
		self::assertSame( Chips::MOST, $schema['maxProperties'] );
		self::assertSame( ChipLimits::VALUES, $schema['patternProperties'][ BuildArguments::KEY ]['maxItems'] ?? null );

		$sent = array();
		foreach ( range( 1, ChipLimits::GROUPS + 1 ) as $group ) {
			$sent[ 'pa_g' . $group ] = array_map( static fn( int $i ): string => 'v' . $i, range( 1, ChipLimits::VALUES + 1 ) );
		}
		$read = BuildLink::read( array( '_chips' => $sent ) )->shelf->chips;
		self::assertCount( ChipLimits::GROUPS, $read );
		foreach ( $read as $values ) {
			self::assertCount( ChipLimits::VALUES, $values );
		}
	}
}
