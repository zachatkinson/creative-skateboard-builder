<?php
/**
 * Kits that answer for many parts at once, in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartSlots;

/**
 * Kits that answer for many parts at once, as `Adapter\WooKits` does: `Kits` asked of the kits given, and
 * `PartSlots`' answers set by the test, each call noted.
 */
final class InMemoryPartSlotKits implements Kits, PartSlots {

	/**
	 * What each slot's sources find, by their categories joined with commas.
	 *
	 * @var array<string, list<int>>
	 */
	public array $found = array();

	/**
	 * Each part's slots, as slotsOfEach() gives them.
	 *
	 * @var array<int, list<string>>
	 */
	public array $slots = array();

	/**
	 * The categories joined with commas of the sources that take the product.
	 *
	 * @var list<string>
	 */
	public array $takes = array();

	/**
	 * How many of takenBy()'s answers it gives, all where null: one that answers short says no for the rest.
	 */
	public ?int $answers = null;

	/**
	 * The kits a visitor may not see.
	 *
	 * @var list<int>
	 */
	public array $hidden = array();

	/**
	 * Each call to the PartSlots methods, with what it was given.
	 *
	 * @var list<array{string, mixed}>
	 */
	public array $calls = array();

	public function __construct( public InMemoryKits $kits ) {}

	public function slotsOfEach( array $parts, Kit ...$kits ): array {
		$this->calls[] = array( 'slotsOfEach', array( $parts, count( $kits ) ) );
		$each          = array();
		foreach ( $parts as $part ) {
			$each[ $part ] = $this->slots[ $part ] ?? array();
		}
		return $each;
	}

	public function found( SlotSources $sources ): array {
		$this->calls[] = array( 'found', implode( ',', $sources->categories ) );
		return $this->found[ implode( ',', $sources->categories ) ] ?? array();
	}

	public function takenBy( int $product, SlotSources ...$sources ): array {
		$this->calls[] = array( 'takenBy', array( $product, count( $sources ) ) );
		$taken = array_map( fn( SlotSources $source ): bool => in_array( implode( ',', $source->categories ), $this->takes, true ), $sources );
		return null === $this->answers ? $taken : array_slice( $taken, 0, $this->answers );
	}

	public function publicOf( int ...$kits ): array {
		$this->calls[] = array( 'publicOf', $kits );
		return array_values( array_diff( $kits, $this->hidden ) );
	}

	public function all(): array {
		return $this->kits->all();
	}

	public function kit( int $id ): ?Kit {
		return $this->kits->kit( $id );
	}

	public function ids(): array {
		return $this->kits->ids();
	}

	public function candidates( int $kit, string $slot ): array {
		return $this->kits->candidates( $kit, $slot );
	}

	public function parts( SlotSources $sources ): array {
		return $this->kits->parts( $sources );
	}

	public function offered( int $kit, Slot $slot ): array {
		return $this->kits->offered( $kit, $slot );
	}

	public function picked( array $asked ): array {
		return $this->kits->picked( $asked );
	}

	public function forget( int ...$ids ): void {
		$this->kits->forget( ...$ids );
	}

	public function warm( int ...$ids ): void {
		$this->kits->warm( ...$ids );
	}

	public function slotsOf( int $product, Kit ...$kits ): array {
		return $this->kits->slotsOf( $product, ...$kits );
	}

	public function isPublic( int $kit ): bool {
		return $this->kits->isPublic( $kit );
	}

	public function together( \Closure $work ): mixed {
		return $this->kits->together( $work );
	}
}
