<?php
/**
 * ServerTiming: the state route's header.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Rest;

use CreativeBranding\SkateboardBuilder\Rest\ServerTiming;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-407. That a shop manager alone gets the header is the route's integration tests'.
 */
final class ServerTimingTest extends TestCase {

	public function test_the_route_its_queries_then_each_phase_in_the_order_it_ran(): void {
		self::assertSame(
			'cbuild-route;dur=12.3, cbuild-queries;desc="7", cbuild-shelf;dur=4.0, cbuild-cards;dur=0.5',
			ServerTiming::of(
				12.34,
				7,
				array(
					'shelf' => 4.0,
					'cards' => 0.45,
				)
			)
		);
		self::assertSame( 'cbuild-route;dur=1.0, cbuild-queries;desc="0"', ServerTiming::of( 1.0, 0, array() ), 'no phase ran' );
	}
}
