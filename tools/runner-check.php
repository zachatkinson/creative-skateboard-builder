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
 * CBUILD_RUNNER_TOOK_MS stands in for the timing, for the self-test. RUNNER_NAME is the runner's name in Actions.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

use CreativeBranding\SkateboardBuilder\Tests\Support\MachineSpeed;

require_once __DIR__ . '/../tests/Support/RunnerSpeed.php';
require_once __DIR__ . '/../tests/Support/MachineSpeed.php';

$stub = getenv( 'CBUILD_RUNNER_TOOK_MS' );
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
$name   = (string) ( getenv( 'RUNNER_NAME' ) ?: 'this machine' );
if ( $factor > MachineSpeed::SLOW_RUNNER ) {
	fwrite(
		STDERR,
		sprintf(
			"Runner %s is %.1f times slower than the reference (%.2f ms against %.2f ms; the limit is %.1f): a slow runner, not the change: rerun this job.\n",
			$name,
			$factor,
			$took,
			MachineSpeed::REFERENCE,
			MachineSpeed::SLOW_RUNNER
		)
	);
	exit( 1 );
}
printf( "Runner %s: %.1f times the reference, under %.1f (%.2f ms against %.2f ms).\n", $name, $factor, MachineSpeed::SLOW_RUNNER, $took, MachineSpeed::REFERENCE );
