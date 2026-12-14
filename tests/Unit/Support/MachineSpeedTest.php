<?php
/**
 * Tests of how the unit benchmarks time the machine.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\MachineSpeed;
use PHPUnit\Framework\TestCase;

/**
 * D-2610: the limit a unit benchmark is held to, on any machine.
 */
final class MachineSpeedTest extends TestCase {

	/**
	 * What the timer gives, one figure a call, the last repeated.
	 *
	 * @var list<float>
	 */
	private array $figures = array();

	/**
	 * A machine whose work takes the figures set with runs().
	 */
	private function machine(): MachineSpeed {
		return new MachineSpeed(
			function (): float {
				return count( $this->figures ) > 1 ? (float) array_shift( $this->figures ) : (float) ( $this->figures[0] ?? 0.0 );
			}
		);
	}

	/**
	 * Sets the work's time for the next timing: two warming runs and 21 timed.
	 *
	 * @param float $ms The work's time, in milliseconds.
	 */
	private function runs( float $ms ): void {
		$this->figures = array_merge( $this->figures, array_fill( 0, 23, $ms ) );
	}

	public function test_a_machine_as_fast_as_the_mac_holds_the_budget_itself(): void {
		$this->runs( MachineSpeed::REFERENCE );
		self::assertSame( 40.0, $this->machine()->limit( 40.0 ) );
	}

	public function test_a_faster_machine_still_holds_the_budget_itself(): void {
		$this->runs( MachineSpeed::REFERENCE / 2 );
		self::assertSame( 40.0, $this->machine()->limit( 40.0 ) );
	}

	public function test_a_machine_loaded_during_the_series_is_held_to_its_slower_figure_after_it(): void {
		$machine = $this->machine();
		$this->runs( MachineSpeed::REFERENCE );
		$machine->time();
		$this->runs( MachineSpeed::REFERENCE * 2 );
		$machine->time();
		self::assertEqualsWithDelta( 80.0, $machine->limit( 40.0 ), 0.001 );
		self::assertStringContainsString( 'scale 2.00; the 40 ms budget held to 80.0 ms', $machine->line( 40.0 ) );
	}

	public function test_a_machine_quieter_after_the_series_is_held_to_the_slowest_figure_so_far(): void {
		$machine = $this->machine();
		$this->runs( MachineSpeed::REFERENCE * 1.5 );
		$machine->time();
		$this->runs( MachineSpeed::REFERENCE );
		$machine->time();
		self::assertEqualsWithDelta( 60.0, $machine->limit( 40.0 ), 0.001 );
	}

	public function test_the_scale_stops_at_its_cap_however_slow_the_machine(): void {
		$this->runs( MachineSpeed::REFERENCE * 10 );
		self::assertSame( 40.0 * MachineSpeed::MOST, $this->machine()->limit( 40.0 ) );
	}

	public function test_the_work_is_timed_by_itself_where_no_timer_is_given(): void {
		self::assertGreaterThan( 0.0, ( new MachineSpeed() )->time() );
	}
}
