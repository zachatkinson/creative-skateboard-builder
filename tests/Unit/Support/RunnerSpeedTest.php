<?php
/**
 * Tests of how the benchmarks time the runner.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\RunnerSpeed;
use CreativeBranding\SkateboardBuilder\Tests\Support\TimedFigures;
use PHPUnit\Framework\TestCase;

/**
 * D-171, D-187 and D-3527: the limit a benchmark is held to on a shared runner.
 */
final class RunnerSpeedTest extends TestCase {

	use TimedFigures;

	private const SHARED = 'CBUILD_BENCHMARK_SHARED';

	/**
	 * The shared runner's setting as the run had it, put back after each test: CI sets it for the whole run (ci.yml), so
	 * unsetting it took it from every later test in the process (the 1.11.0 release audit's T-7, D-3584).
	 *
	 * @var string|false
	 */
	private string|false $shared = false;

	protected function setUp(): void {
		parent::setUp();
		$this->shared = getenv( self::SHARED );
		putenv( self::SHARED . '=1' );
		RunnerSpeed::timeWith( $this->timer() );
	}

	protected function tearDown(): void {
		putenv( false === $this->shared ? self::SHARED : self::SHARED . '=' . $this->shared );
		RunnerSpeed::timeWith( null );
		parent::tearDown();
	}

	public function test_the_runs_own_setting_is_put_back_after_each_test(): void {
		foreach ( array( 'as the run set it', false ) as $run ) {
			putenv( false === $run ? self::SHARED : self::SHARED . '=' . $run );
			$test = new self( 'test_the_scale_stops_at_its_cap_however_slow_the_runner' );
			$test->setUp();
			self::assertSame( '1', getenv( self::SHARED ), 'a shared runner while the test runs' );
			$test->tearDown();
			self::assertSame( $run, getenv( self::SHARED ) );
		}
	}

	public function test_a_runner_as_fast_as_the_mac_holds_the_budget_itself(): void {
		$this->runs( RunnerSpeed::REFERENCE );
		self::assertSame( 80.0, RunnerSpeed::limit( 80.0 ) );
	}

	public function test_a_runner_that_slows_after_it_was_first_timed_is_held_to_its_slower_figure(): void {
		$this->runs( RunnerSpeed::REFERENCE );
		self::assertSame( 1.0, RunnerSpeed::scale() );
		$this->runs( RunnerSpeed::REFERENCE * 1.5 );
		self::assertEqualsWithDelta( 120.0, RunnerSpeed::limit( 80.0 ), 0.001 );
	}

	public function test_a_runner_that_speeds_up_after_is_held_to_the_slowest_figure_so_far(): void {
		$this->runs( RunnerSpeed::REFERENCE * 2 );
		self::assertEqualsWithDelta( 160.0, RunnerSpeed::limit( 80.0 ), 0.001 );
		$this->runs( RunnerSpeed::REFERENCE );
		self::assertEqualsWithDelta( 160.0, RunnerSpeed::limit( 80.0 ), 0.001 );
	}

	// D-3527: the fixed work timed beside the series, one run a request, as the series runs. On m21-ux 5b7d52dd's CI run
	// the work timed after each series read 7.31 to 7.75 ms while the cold graphic deck step ran slow, so the route was
	// held to 83 to 88 ms by a timing that missed the runner's slow spell.
	public function test_a_runner_slow_while_the_series_ran_is_held_to_its_timing_beside_the_series(): void {
		$this->runs( RunnerSpeed::REFERENCE );
		self::assertSame( 1.0, RunnerSpeed::scale() );
		$this->figures = array_merge( array_fill( 0, 5, RunnerSpeed::REFERENCE * 1.5 ), array( RunnerSpeed::REFERENCE * 2, RunnerSpeed::REFERENCE, RunnerSpeed::REFERENCE * 1.5, RunnerSpeed::REFERENCE * 1.5 ), $this->figures );
		for ( $request = 0; $request < 9; $request++ ) {
			RunnerSpeed::beside();
		}
		$this->runs( RunnerSpeed::REFERENCE );
		self::assertEqualsWithDelta( 120.0, RunnerSpeed::limit( 80.0 ), 0.001, 'the median of the nine beside the series, not the timing after it' );
	}

	public function test_a_series_timed_beside_is_forgotten_once_its_limit_is_read_but_the_slowest_figure_holds(): void {
		$this->figures = array( RunnerSpeed::REFERENCE * 2 );
		RunnerSpeed::beside();
		$this->figures = array();
		$this->runs( RunnerSpeed::REFERENCE );
		self::assertEqualsWithDelta( 160.0, RunnerSpeed::limit( 80.0 ), 0.001 );
		$this->runs( RunnerSpeed::REFERENCE );
		self::assertEqualsWithDelta( 160.0, RunnerSpeed::limit( 80.0 ), 0.001, 'the slowest figure so far, as D-187 keeps it' );
	}

	public function test_off_a_shared_runner_nothing_is_timed_beside(): void {
		putenv( self::SHARED );
		$this->runs( RunnerSpeed::REFERENCE * 2 );
		RunnerSpeed::beside();
		self::assertCount( 23, $this->figures );
	}

	public function test_the_scale_stops_at_its_cap_however_slow_the_runner(): void {
		$this->runs( RunnerSpeed::REFERENCE * 10 );
		self::assertSame( 80.0 * RunnerSpeed::MOST, RunnerSpeed::limit( 80.0 ) );
	}

	public function test_off_a_shared_runner_the_budget_holds_and_nothing_is_timed(): void {
		putenv( self::SHARED );
		$this->runs( RunnerSpeed::REFERENCE * 2 );
		self::assertSame( 80.0, RunnerSpeed::limit( 80.0 ) );
		self::assertCount( 23, $this->figures );
	}
}
