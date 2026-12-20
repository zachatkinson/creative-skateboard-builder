<?php
/**
 * How fast the machine a unit benchmark runs on is, against the Mac its budgets are measured on.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * D-2610: the unit benchmarks' budgets, scaled by how much slower this machine is right now than the Mac the figures
 * in docs/BENCHMARK.md come from. RunnerSpeed (D-171) does this for the integration benchmarks, with the database in
 * its work and on a shared runner alone; this is its PHP half, with no WordPress, and it scales everywhere: the lanes
 * (D-311) make the Mac a shared machine too, and #272's 81 ms against 40 was the Mac under three lanes' load.
 *
 * The work is timed before a benchmark's series and again after it, and the slower median holds (D-187), so load that
 * comes during the series is seen. The scale never goes below 1, so a fast machine holds the budget itself, and never
 * above MOST, so a machine slow past that, or code slow past it, still fails.
 */
final class MachineSpeed {

	/**
	 * The work's median, in milliseconds, on the Mac the budgets are measured on (9 December 2026, PHP 8.5.12, Xdebug off, beside the engine's 9.9 ms for its slowest slot at 500 candidates).
	 */
	public const REFERENCE = 5.2;

	/**
	 * The most a budget is scaled by, as RunnerSpeed's.
	 */
	public const MOST = RunnerSpeed::MOST;

	/**
	 * The factor over which tools/runner-check.php fails a browser shard's job at its start (D-3741). The bad runner of
	 * CI run 50452827010 was 4 to 5 times slow; fair runners are held under MOST (2.5). 3.5 leaves room on both sides, so
	 * a fair x64 runner near MOST is not failed and a runner like that one is.
	 */
	public const SLOW_RUNNER = 3.5;

	/**
	 * How many times the work is timed, after two runs that warm it.
	 */
	private const ROUNDS = 21;

	/**
	 * The work's slowest median here so far, in milliseconds.
	 */
	private ?float $took = null;

	/**
	 * Constructor.
	 *
	 * @param (\Closure(): float)|null $timer What times the work once, in milliseconds, where a test gives one.
	 */
	public function __construct( private readonly ?\Closure $timer = null ) {}

	/**
	 * Times the work and keeps the slower of that and the timings before it.
	 */
	public function time(): float {
		$timer = $this->timer ?? static function (): float {
			$start = hrtime( true );
			self::arrays();
			return ( hrtime( true ) - $start ) / 1e6;
		};
		$this->took = max( $this->took ?? 0.0, self::median( $timer ) );
		return $this->took;
	}

	/**
	 * How much slower than the Mac this machine is, between 1 and MOST, timed once if it has not been.
	 */
	public function scale(): float {
		return self::scaled( $this->took ?? $this->time(), self::REFERENCE );
	}

	/**
	 * The median of the work's timings, in milliseconds, after two runs that warm it. RunnerSpeed times its work with
	 * it too (ALL-L-7, D-2958).
	 *
	 * @param \Closure(): float $timer What times the work once.
	 */
	public static function median( \Closure $timer ): float {
		$timer();
		$timer();
		$times = array();
		for ( $round = 0; $round < self::ROUNDS; $round++ ) {
			$times[] = $timer();
		}
		sort( $times );
		return $times[ intdiv( self::ROUNDS, 2 ) ];
	}

	/**
	 * How much slower than its reference a timing is, between 1 and MOST.
	 *
	 * @param float $took      The work's time here, in milliseconds.
	 * @param float $reference Its time on the Mac.
	 */
	public static function scaled( float $took, float $reference ): float {
		return min( self::MOST, max( 1.0, $took / $reference ) );
	}

	/**
	 * A budget, scaled by this machine's speed.
	 *
	 * @param float $budget The budget, in milliseconds, as docs/BENCHMARK.md sets it.
	 */
	public function limit( float $budget ): float {
		return $budget * $this->scale();
	}

	/**
	 * A line for a failure or the run's log: the work's time here and on the Mac, and the limit it gives.
	 *
	 * @param float $budget The budget, in milliseconds.
	 */
	public function line( float $budget ): string {
		return sprintf( 'machine: the fixed work %.2f ms here, %.2f ms on the Mac, scale %.2f; the %.0f ms budget held to %.1f ms', $this->took ?? $this->time(), self::REFERENCE, $this->scale(), $budget, $this->limit( $budget ) );
	}

	/**
	 * The fixed work: 2,000 rows built, sorted and encoded, as a kit's parts are. RunnerSpeed's work is this and its database reads.
	 */
	public static function arrays(): void {
		$rows = array();
		for ( $part = 0; $part < 2000; $part++ ) {
			$rows[] = array(
				'id'    => $part,
				'name'  => 'Part ' . ( ( $part * 7919 ) % 2000 ),
				'width' => ( ( $part * 31 ) % 40 ) / 4,
				'specs' => array(
					'a' => $part % 3,
					'b' => (string) $part,
				),
			);
		}
		usort( $rows, static fn( array $a, array $b ): int => strcmp( $a['name'], $b['name'] ) ?: $a['id'] <=> $b['id'] );
		$copy = json_decode( (string) json_encode( $rows ), true );
		unset( $copy );
	}
}
