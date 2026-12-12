<?php
/**
 * What every benchmark class says and counts the same way.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * A benchmark's line for docs/BENCHMARK.md and its 95th percentile, once (ALL-L-7, D-2958).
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
}
