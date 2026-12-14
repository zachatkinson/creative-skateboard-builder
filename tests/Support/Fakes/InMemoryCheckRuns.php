<?php
/**
 * The catalogue check's runs, in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\CheckRuns;

/**
 * The last run, as the option keeps it: a run kept is the last and fresh, and a change makes it stale. LastRunTest
 * and CardHooksTermTest each wrote one of their own (the 1.11.0 release audit's ALL-K2-25).
 */
final class InMemoryCheckRuns implements CheckRuns {

	/**
	 * The last run kept.
	 *
	 * @var array{ran: int, findings: list<array<mixed>>, fresh: bool}|null
	 */
	public ?array $last = null;

	/**
	 * What keep() was last given: when, and the findings.
	 *
	 * @var array{}|array{0: int, 1: list<array<mixed>>}
	 */
	public array $kept = array();

	/**
	 * How many times the catalogue was said to have changed.
	 */
	public int $changed = 0;

	public function last(): ?array {
		return $this->last;
	}

	public function keep( int $ran, array $findings ): void {
		$this->kept = array( $ran, $findings );
		$this->last = array(
			'ran'      => $ran,
			'findings' => $findings,
			'fresh'    => true,
		);
	}

	public function changed(): void {
		++$this->changed;
		if ( null !== $this->last ) {
			$this->last['fresh'] = false;
		}
	}
}
