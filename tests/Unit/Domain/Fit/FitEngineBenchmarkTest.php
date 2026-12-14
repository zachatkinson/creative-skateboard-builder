<?php
/**
 * The fit engine's budget.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Catalogue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\MachineSpeed;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The engine's time grows in step with the candidates (spec: Quality bar, Performance; docs/BENCHMARK.md). Each
 * slot of a generated catalogue is judged against a complete build, at 500, 1,000 and 2,000 candidates a slot. The
 * figures go to tmp/benchmark-engine.txt for docs/BENCHMARK.md.
 *
 * Wall time measures the machine as well as the code (#272), so the slot's budget is scaled by the machine's measured
 * speed, timed before the series and after it (MachineSpeed, D-2610). The growth is the process's own CPU time, which
 * another process's load does not stretch: on a loaded machine a long run is cut into more often than a short one,
 * and the quickest of five wall times then read 7.5 times as long for four times the candidates, where the CPU time
 * read 4.06. The unit suite holds the same growth as a count (FitEngineOperationsTest).
 */
#[Group( 'benchmark' )]
final class FitEngineBenchmarkTest extends TestCase {

	/**
	 * The engine's share of the state route's 80 ms, for the slowest slot at 500 candidates, on the Mac.
	 */
	private const float SLOT_BUDGET_MS = 40.0;

	/**
	 * Four times the candidates may take this many times as long. In step is 4, and a search that went quadratic 16.
	 */
	private const float GROWTH = 6.0;

	/**
	 * The quickest of five runs of every slot's options at each size, in milliseconds by size and slot: the wall time
	 * and the process's CPU time. Each run times the sizes in turn.
	 *
	 * @param Kit                                    $kit        The kit.
	 * @param Picks                                  $picks      The build each slot is judged against.
	 * @param array<int, array<string, list<Part>>> $catalogues The candidates by slot, by size.
	 * @return array{wall: array<int, array<string, float>>, cpu: array<int, array<string, float>>}
	 */
	private static function time( Kit $kit, Picks $picks, array $catalogues ): array {
		$engine = FitEngine::standard();
		$best   = array(
			'wall' => array(),
			'cpu'  => array(),
		);
		for ( $run = 0; $run < 5; $run++ ) {
			foreach ( $catalogues as $size => $catalogue ) {
				foreach ( $catalogue as $slot => $candidates ) {
					$from    = hrtime( true );
					$used    = self::cpu();
					$options = $engine->options( $kit, $slot, $picks, $candidates );
					$took    = array(
						'wall' => ( hrtime( true ) - $from ) / 1e6,
						'cpu'  => self::cpu() - $used,
					);
					foreach ( $took as $clock => $ms ) {
						$best[ $clock ][ $size ][ $slot ] = min( $best[ $clock ][ $size ][ $slot ] ?? $ms, $ms );
					}
					self::assertCount( count( $candidates ), array( ...$options->offered, ...$options->hidden ) );
				}
			}
		}
		return $best;
	}

	/**
	 * The CPU time this process has used, user and system, in milliseconds.
	 */
	private static function cpu(): float {
		$used = getrusage();
		self::assertIsArray( $used );
		return ( $used['ru_utime.tv_sec'] + $used['ru_stime.tv_sec'] ) * 1e3 + ( $used['ru_utime.tv_usec'] + $used['ru_stime.tv_usec'] ) / 1e3;
	}

	public function test_the_engines_time_grows_in_step_with_the_candidates(): void {
		$kit        = KitDocuments::kit();
		$picks      = Builds::complete();
		$catalogues = array();
		foreach ( array( 500, 1000, 2000 ) as $candidates ) {
			$catalogues[ $candidates ] = Catalogue::generate( 7, $candidates );
		}
		$machine = new MachineSpeed();
		$machine->time();
		$times = self::time( $kit, $picks, $catalogues );
		$machine->time();
		$cpu    = array();
		$report = array();
		foreach ( $times['wall'] as $candidates => $slots ) {
			$cpu[ $candidates ] = array_sum( $times['cpu'][ $candidates ] );
			$slowest            = max( $slots );
			$report[]           = sprintf( '%d candidates a slot: slowest slot (%s) %.2f ms, all %d slots %.2f ms (CPU %.2f ms)', $candidates, (string) array_search( $slowest, $slots, true ), $slowest, count( $slots ), array_sum( $slots ), $cpu[ $candidates ] );
		}
		$tmp = dirname( __DIR__, 4 ) . '/tmp';
		if ( ! is_dir( $tmp ) ) {
			mkdir( $tmp );
		}
		file_put_contents( $tmp . '/benchmark-engine.txt', implode( "\n", $report ) . "\n" . $machine->line( self::SLOT_BUDGET_MS ) . "\n" );

		self::assertLessThan( $machine->limit( self::SLOT_BUDGET_MS ), max( $times['wall'][500] ), $report[0] . '; ' . $machine->line( self::SLOT_BUDGET_MS ) );
		self::assertLessThan( self::GROWTH, $cpu[2000] / $cpu[500], implode( '; ', $report ) );
		self::assertLessThan( self::GROWTH / 2, $cpu[1000] / $cpu[500], implode( '; ', $report ) );
	}
}
