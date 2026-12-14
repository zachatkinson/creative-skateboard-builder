<?php
/**
 * A clock that moves on each time it is read.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use DateTimeImmutable;

/**
 * Every reading is a stride of seconds after the last, so a budget measured by the clock runs out after a known
 * number of readings. MigrationRunnerTest wrote it twice (the 1.11.0 release audit's ALL-K4-14).
 */
final class StridingClock extends FakeClock {

	/**
	 * @param int $stride The seconds each reading moves on.
	 */
	public function __construct( private readonly int $stride ) {
		parent::__construct();
	}

	public function now(): DateTimeImmutable {
		$this->advance( $this->stride );
		return parent::now();
	}
}
