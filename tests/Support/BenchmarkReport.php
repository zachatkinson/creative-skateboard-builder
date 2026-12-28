<?php
/**
 * What every benchmark class says and counts the same way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Kits;

/**
 * A benchmark's line for docs/BENCHMARK.md, its 95th percentile, its median and the limit a budget is held to here,
 * each once (ALL-L-7, D-2958; the 1.11.0 release audit's ALL-K-2).
 */
trait BenchmarkReport {

	/**
	 * Print a line of the run, for docs/BENCHMARK.md.
	 *
	 * @param string $line The line.
	 */
	private static function say( string $line ): void {
		fwrite( STDERR, "\n[benchmark] " . $line ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- The benchmark's report, to the runner's console.
	}

	/**
	 * The 95th of a hundred, of times in milliseconds.
	 *
	 * @param list<float> $times The times.
	 */
	private static function p95( array $times ): float {
		sort( $times );
		return $times[ (int) ceil( 0.95 * count( $times ) ) - 1 ];
	}

	/**
	 * The middle of times in milliseconds: the upper of the two middles where there is an even number.
	 *
	 * @param list<float> $times The times.
	 */
	private static function median( array $times ): float {
		sort( $times );
		return $times[ intdiv( count( $times ), 2 ) ];
	}

	/**
	 * The runner timed once beside a request of the series being run, on a shared runner, so the series' limit reads
	 * the runner as it was while the series ran (D-3527).
	 */
	private static function beside(): void {
		RunnerSpeed::beside();
	}

	/**
	 * The time a budget is held to here, with the runner's line said once. Asked right after the series it holds, as
	 * D-187 times a shared runner again then.
	 *
	 * @param float $budget The budget, in milliseconds.
	 */
	private static function limit( float $budget ): float {
		$limit = RunnerSpeed::limit( $budget );
		self::say( RunnerSpeed::line( $budget ) );
		return $limit;
	}

	/**
	 * The visitor's address now, kept to be put back after a test gives its own.
	 */
	private static function address(): ?string {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Kept to be put back as it was.
	}

	/**
	 * Put back the visitor's address `address()` kept.
	 *
	 * @param string|null $was The address, or none.
	 */
	private static function readdress( ?string $was ): void {
		if ( null === $was ) {
			unset( $_SERVER['REMOTE_ADDR'] );
		} else {
			$_SERVER['REMOTE_ADDR'] = $was;
		}
	}

	/**
	 * A request to a route, answered 200: its milliseconds and its answer's data.
	 *
	 * @param \WP_REST_Request<array<string, mixed>> $request The request.
	 * @return array{0: float, 1: mixed}
	 */
	private static function timedAnswer( \WP_REST_Request $request ): array {
		$start    = hrtime( true );
		$response = rest_get_server()->dispatch( $request );
		$took     = ( hrtime( true ) - $start ) / 1e6;
		self::assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		return array( $took, $response->get_data() );
	}

	/**
	 * Each view drawn cold, the object cache emptied and the kits forgotten first: its milliseconds, its queries and its
	 * page, as My builds' and the Overview's benchmarks take them.
	 *
	 * @param int            $views How many views.
	 * @param Closure(): void $draw  What prints the page.
	 * @return array{times: list<float>, queries: list<int>, pages: list<string>}
	 */
	private function cold( int $views, Closure $draw ): array {
		$cold = array(
			'times'   => array(),
			'queries' => array(),
			'pages'   => array(),
		);
		for ( $n = 0; $n < $views; $n++ ) {
			wp_cache_flush();
			$this->service( Kits::class )->forget();
			$before = get_num_queries();
			$start  = hrtime( true );
			ob_start();
			$draw();
			$cold['pages'][]   = (string) ob_get_clean();
			$cold['times'][]   = ( hrtime( true ) - $start ) / 1e6;
			$cold['queries'][] = get_num_queries() - $before;
		}
		return $cold;
	}
}
