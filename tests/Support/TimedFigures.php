<?php
/**
 * A timer that gives set figures, for the speed tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use Closure;

/**
 * The figures a timer gives, one a call and the last repeated, and the timings set in them. MachineSpeedTest and
 * RunnerSpeedTest each wrote it (the 1.11.0 release audit's ALL-K5-24).
 */
trait TimedFigures {

	/**
	 * What the timer gives, one figure a call, the last repeated.
	 *
	 * @var list<float>
	 */
	private array $figures = array();

	/**
	 * The timer that gives the figures.
	 *
	 * @return Closure(): float
	 */
	private function timer(): Closure {
		return function (): float {
			return count( $this->figures ) > 1 ? (float) array_shift( $this->figures ) : (float) ( $this->figures[0] ?? 0.0 );
		};
	}

	/**
	 * Sets the work's time for the next timing: two warming runs and 21 timed.
	 *
	 * @param float $ms The work's time, in milliseconds.
	 */
	private function runs( float $ms ): void {
		$this->figures = array_merge( $this->figures, array_fill( 0, 23, $ms ) );
	}
}
