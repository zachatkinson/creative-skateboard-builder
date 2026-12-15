<?php
/**
 * The parts' colours, as set.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\PartColours;

/**
 * Each part's colour, as set, and the parts asked for.
 */
final class FakePartColours implements PartColours {

	/**
	 * The colours, by part.
	 *
	 * @var array<int, array{finish: string, color: string}>
	 */
	public array $colours = array();

	/**
	 * The parts asked for, in order.
	 *
	 * @var list<int>
	 */
	public array $asked = array();

	/**
	 * The parts primed together, a list each time.
	 *
	 * @var list<list<int>>
	 */
	public array $primed = array();

	/**
	 * Every prime and every ask, in the order they came, so a test can hold the primes before the asks (ALL-K4-8).
	 *
	 * @var list<array{0: string, 1: int|list<int>}>
	 */
	public array $calls = array();

	/**
	 * {@inheritDoc}
	 *
	 * @param list<int> $parts The parts' product IDs.
	 */
	public function prime( array $parts ): void {
		$this->primed[] = $parts;
		$this->calls[]  = array( 'prime', $parts );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param int $part The part's product ID.
	 * @return array{finish: string, color: string}|null
	 */
	public function of( int $part ): ?array {
		$this->asked[] = $part;
		$this->calls[] = array( 'of', $part );
		return $this->colours[ $part ] ?? null;
	}
}
