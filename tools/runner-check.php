<?php
/**
 * Fails a browser shard's job early on a runner too slow to run it fairly (D-3741).
 *
 * It times the unit benchmarks' fixed work (MachineSpeed::arrays(), D-2610) as they do, and compares it with the Mac's
 * time for it (MachineSpeed::REFERENCE). Over MachineSpeed::SLOW_RUNNER times the reference, the factor the benchmarks stop
 * scaling at (D-171), it exits 1 and says so: a runner that slow ran npm ci 4 times slower and a shard's tests 4.4
 * times, and the job was cancelled at its 45 minutes (run 50452827010). Both figures are read from MachineSpeed, so the
 * threshold and the reference live in one place.
 *
 * With CBUILD_RUNNER_CHECK=benchmarks it is the integration benchmarks' check instead (item 39, D-3778): run in the
 * integration site's CLI (`wp eval-file --use-include`, by tools/benchmark-integration.sh on a shared runner), it times
 * RunnerSpeed's work, the arrays and the database reads, against RunnerSpeed::REFERENCE, and fails over
 * RunnerSpeed::MOST, the most the benchmarks' budgets are scaled by: past it a budget is held to less than the runner
 * can do (run 50538672884's Redis job: 25.74 ms against 7.05, 3.65 times, ran eleven minutes to fail a 200 ms budget).
 *
 * CBUILD_RUNNER_TOOK_MS stands in for the timing, for the self-test. RUNNER_NAME is the runner's name in Actions.
 * Where CBUILD_RUNNER_SLOW_FILE names a file, a runner over its limit also writes its sentence there: the file the
 * browser jobs' step "Runner too slow, marked for one rerun" looks for, so CI reruns the job by itself (D-3866). Nothing
 * else writes it, so a job that failed any other way carries no mark.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

use CreativeBranding\SkateboardBuilder\Tests\Support\MachineSpeed;

require_once __DIR__ . '/../tests/Support/RunnerSpeed.php';
require_once __DIR__ . '/../tests/Support/MachineSpeed.php';

use CreativeBranding\SkateboardBuilder\Tests\Support\RunnerSpeed;

/**
 * Says the runner is too slow, writes the sentence to CBUILD_RUNNER_SLOW_FILE where that is set (D-3866), and exits 1.
 *
 * @param string $sentence What the runner is, against its limit.
 */
function cbuild_runner_too_slow( string $sentence ): never {
	fwrite( STDERR, $sentence );
	$file = getenv( 'CBUILD_RUNNER_SLOW_FILE' );
	if ( false !== $file && '' !== $file ) {
		if ( ! is_dir( dirname( $file ) ) ) {
			mkdir( dirname( $file ), 0777, true );
		}
		file_put_contents( $file, $sentence );
	}
	exit( 1 );
}

$stub = getenv( 'CBUILD_RUNNER_TOOK_MS' );
$name = (string) ( getenv( 'RUNNER_NAME' ) ?: 'this machine' );

if ( 'benchmarks' === getenv( 'CBUILD_RUNNER_CHECK' ) ) {
	$took  = false !== $stub && '' !== $stub ? (float) $stub : RunnerSpeed::took();
	$ratio = $took / RunnerSpeed::REFERENCE;
	if ( $ratio > RunnerSpeed::MOST ) {
		cbuild_runner_too_slow(
			sprintf(
				"Runner %s is %.1fx slower than the calibration (the fixed work %.2f ms against %.2f ms), over the %.1fx cap: rerun the job.\n",
				$name,
				$ratio,
				$took,
				RunnerSpeed::REFERENCE,
				RunnerSpeed::MOST
			)
		);
	}
	printf( "Runner %s: %.1fx the calibration, under the %.1fx cap (the fixed work %.2f ms against %.2f ms).\n", $name, $ratio, RunnerSpeed::MOST, $took, RunnerSpeed::REFERENCE );
	return;
}

$took = false !== $stub && '' !== $stub
	? (float) $stub
	: MachineSpeed::median(
		static function (): float {
			$start = hrtime( true );
			MachineSpeed::arrays();
			return ( hrtime( true ) - $start ) / 1e6;
		}
	);

$factor = $took / MachineSpeed::REFERENCE;
if ( $factor > MachineSpeed::SLOW_RUNNER ) {
	cbuild_runner_too_slow(
		sprintf(
			"Runner %s is %.1f times slower than the reference (%.2f ms against %.2f ms; the limit is %.1f): a slow runner, not the change: rerun this job.\n",
			$name,
			$factor,
			$took,
			MachineSpeed::REFERENCE,
			MachineSpeed::SLOW_RUNNER
		)
	);
}
printf( "Runner %s: %.1f times the reference, under %.1f (%.2f ms against %.2f ms).\n", $name, $factor, MachineSpeed::SLOW_RUNNER, $took, MachineSpeed::REFERENCE );
