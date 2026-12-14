<?php
/**
 * The state route's rate limit.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;
use WP_Locale_Switcher;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\Tally;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use WP_REST_Response;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;

/**
 * Spec, Security: an address over the limit is told to wait with a 429 and `Retry-After`, in the language asked for,
 * before any kit is read, and nothing kept for the limit names an address.
 *
 * Through the route, {@see StateRoute}; from StateRouteTest, split by job (D-3466).
 */
final class StateRouteRateLimitTest extends StateRouteCase {

	/**
	 * The rate limit's still clock: twenty seconds into a minute (ALL-L3-15).
	 */
	private const int STILL = 1_800_000_020;

	/**
	 * The statuses of so many requests in a row.
	 *
	 * @param array<string, string> $headers The requests' headers.
	 * @return list<int>
	 */
	private function statuses( int $requests, array $headers = array() ): array {
		$statuses = array();
		for ( $request = 1; $request <= $requests; $request++ ) {
			$statuses[] = $this->ask( array(), null, $headers )->get_status();
		}
		return $statuses;
	}

	public function test_an_address_over_the_limit_is_told_to_wait_and_another_address_is_not(): void {
		$this->terms( 10 );
		[ $statuses, $refused ] = $this->onStillClock( 0, fn (): array => array( $this->statuses( 10 ), $this->ask() ) );
		self::assertSame( array_fill( 0, 10, 200 ), $statuses, 'The first ten are answered.' );
		self::assertSame( 429, $refused->get_status(), 'and the eleventh is refused' );
		$wait = $refused->get_headers()['Retry-After'] ?? null;
		self::assertSame( '40', $wait, 'the seconds left in the minute, twenty seconds in' );
		self::assertSame( 'no-store', $refused->get_headers()['Cache-Control'] ?? null );
		$body = self::body( $refused );
		self::assertSame( array( 'code', 'message', 'data' ), array_keys( $body ), 'The shape of any REST error.' );
		self::assertSame( 'cbuild_rate_limited', $body['code'] );
		self::assertSame( 429, $body['data']['status'] );
		// Spec (configurator): Search, "After a 429 the step keeps its last results and says when to try again."
		self::assertSame( 'Too many requests. Try again in 40 seconds.', $body['message'] );

		$_SERVER['REMOTE_ADDR'] = '203.0.113.8';
		self::assertSame( 200, $this->onStillClock( 0, fn (): int => $this->ask()->get_status() ), 'another address, the same minute' );
	}

	// The 1.6.0 audit's S10-4: the limit's refusal is worded in the language asked for, as every other answer is.
	public function test_a_request_over_the_limit_is_refused_in_the_language_asked_for(): void {
		add_filter( 'get_available_languages', static fn( array $languages ): array => array_merge( $languages, array( 'fr_CA' ) ) );
		$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher();
		$GLOBALS['wp_locale_switcher']->init();
		$during = array();
		$spy    = static function ( string $translation ) use ( &$during ): string {
			$during[ determine_locale() ] = true;
			return $translation;
		};
		$this->terms( 10 );
		$refused = $this->onStillClock(
			1,
			function () use ( $spy ): WP_REST_Response {
				$this->statuses( 10 );
				// The refusal counts its seconds, so it is worded through _n().
				add_filter( 'ngettext_creative-skateboard-builder', $spy );
				return $this->ask( array( 'locale' => 'fr_CA' ) );
			}
		);
		remove_filter( 'ngettext_creative-skateboard-builder', $spy );
		self::assertSame( 429, $refused->get_status() );
		self::assertSame( array( 'fr_CA' ), array_keys( $during ), 'the refusal was worded in French' );
		self::assertFalse( is_locale_switched(), 'and the request is handed back in the language it came in' );
	}

	public function test_a_request_over_the_limit_reads_no_kit(): void {
		$this->terms( 10 );
		$refused = $this->onStillClock(
			2,
			function (): WP_REST_Response {
				$this->statuses( 10 );
				return $this->ask( array(), 999999 );
			}
		);
		self::assertSame( 429, $refused->get_status(), 'Refused before the kit is looked for: a 404 would have cost a product read.' );
	}

	public function test_the_address_is_the_connections_own_unless_the_shop_names_a_header(): void {
		$this->terms( 10 );
		// No header is trusted: a visitor who sends one is still counted by the connection.
		$statuses = array();
		for ( $request = 1; $request <= 25; $request++ ) {
			$statuses[] = $this->ask( array(), null, array( 'X-Forwarded-For' => "198.51.100.{$request}" ) )->get_status();
		}
		self::assertContains( 429, $statuses, 'A header nobody trusts gets nobody past the limit.' );

		// The shop names its proxy's header: every request comes from the proxy, and each visitor has a count.
		$this->terms( 10, 'X-Forwarded-For' );
		$_SERVER['REMOTE_ADDR'] = '10.0.0.1';
		$statuses               = array();
		for ( $request = 1; $request <= 25; $request++ ) {
			$statuses[] = $this->ask( array(), null, array( 'X-Forwarded-For' => "192.0.2.1, 198.51.100.{$request}" ) )->get_status();
		}
		self::assertSame( array_fill( 0, 25, 200 ), $statuses );
		self::assertContains( 429, $this->statuses( 25, array( 'X-Forwarded-For' => '192.0.2.77, 198.51.100.200' ) ), 'One visitor behind the proxy, whatever they put first in the list.' );
	}

	public function test_nothing_kept_for_the_limit_names_an_address(): void {
		global $wpdb;
		// Only this test's rows: a test that commits, as those on the real tables do, can leave a count whose two
		// minutes have passed, which get_transient() then reads as gone.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- as below.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_cbuild_rate_' ) . '%', $wpdb->esc_like( '_transient_timeout_cbuild_rate_' ) . '%' ) );
		wp_cache_flush();
		$this->terms( 10 );
		$this->onStillClock( 3, fn (): array => $this->statuses( 3 ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the test reads what the route left behind.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s OR option_value LIKE %s", '%203.0.113.7%', '%203.0.113.7%' ) );
		self::assertSame( array(), $rows, 'No option, transient or setting holds the address.' );

		if ( ! wp_using_ext_object_cache() ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- as above.
			$kept = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_transient_cbuild_rate_' ) . '%' ) );
			self::assertNotSame( array(), $kept );
			$counts = array();
			foreach ( $kept as $name ) {
				// One of a fixed number of rows (D-119). What it holds is a count and its end for each key, and a key
				// is 40 characters of a keyed hash.
				self::assertMatchesRegularExpression( '/\A_transient_cbuild_rate_[0-9]{1,4}\z/', $name );
				$held = get_transient( substr( $name, strlen( '_transient_' ) ) );
				self::assertIsArray( $held );
				foreach ( $held as $key => $entry ) {
					self::assertMatchesRegularExpression( '/\A[0-9a-f]{40}\z/', (string) $key );
					self::assertTrue( is_int( $entry[0] ) && is_int( $entry[1] ) );
					$counts[] = $entry[0];
				}
				$expires = (int) get_option( '_transient_timeout_' . substr( $name, strlen( '_transient_' ) ) );
				self::assertLessThanOrEqual( $this->now() + 120, $expires, 'Gone within two minutes.' );
				self::assertGreaterThan( $this->now(), $expires );
			}
			// The three requests are counted under the one minute the still clock is in (Service\RateLimit).
			self::assertSame( array( 3 ), $counts, 'One key, counting the three requests' );
		}
	}

	/**
	 * Runs the work with the route's rate limit on a clock held still, twenty seconds into a minute of its own, so no
	 * minute turns between the requests (the 1.11.0 audit's ALL-L3-15). Each test takes its own minute, so a count
	 * another left is never this one's. The route builds its limit through the container each request; the limit
	 * it had is put back after.
	 *
	 * @template T
	 * @param int           $minute Which minute after the fixed clock's start.
	 * @param callable(): T $work   The requests.
	 * @return T
	 */
	private function onStillClock( int $minute, callable $work ): mixed {
		$was = $this->service( RateLimit::class );
		$this->container()->set( RateLimit::class, new RateLimit( $this->service( Tally::class ), new FakeClock( self::STILL + 60 * $minute ), $this->service( ShopSettings::class ) ) );
		try {
			return $work();
		} finally {
			$this->container()->set( RateLimit::class, $was );
		}
	}
}
