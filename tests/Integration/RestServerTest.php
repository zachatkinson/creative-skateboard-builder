<?php
/**
 * Each integration test's REST server is its own (#274).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * WordPress's test case kept one REST server for the run, and each test that registered a route registered it on that
 * server again: at one point a route held 80,589 handlers, one get_routes() took 96 MB and the suite peaked at about
 * 1.5 GB (D-2443, #274). The base class now gives each test no server to start from and takes its server back after,
 * and each test registers the routes it reaches (D-2603). The second test depends on the first, so it runs after it
 * in any order.
 */
final class RestServerTest extends IntegrationTestCase {

	/**
	 * How many handlers the state route holds on the server.
	 */
	private static function stateHandlers(): int {
		$routes = rest_get_server()->get_routes( 'cbuild/v1' );
		$count  = 0;
		foreach ( $routes as $route => $handlers ) {
			if ( str_ends_with( (string) $route, '/state' ) ) {
				$count += count( $handlers );
			}
		}
		return $count;
	}

	/**
	 * A test registers the route it reaches.
	 */
	public function test_a_test_builds_the_routes_it_asks_for(): int {
		$this->restRoutes( StateRoute::class );
		$count = self::stateHandlers();
		self::assertGreaterThan( 0, $count );
		return $count;
	}

	/**
	 * The next test starts with no server, and its table holds one copy.
	 *
	 * @depends test_a_test_builds_the_routes_it_asks_for
	 *
	 * @param int $first The handlers the first test's server held.
	 */
	public function test_the_next_test_starts_with_no_server_and_its_routes_once( int $first ): void {
		self::assertTrue( null === ( $GLOBALS['wp_rest_server'] ?? null ), 'no server is left from the test before' );
		$this->restRoutes( StateRoute::class );
		self::assertSame( $first, self::stateHandlers(), 'the route table does not grow from test to test' );
	}
}
