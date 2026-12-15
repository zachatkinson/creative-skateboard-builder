<?php
/**
 * Kits that ask the in-memory kits they are given, for a fake that changes one answer and keeps the rest.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;
use CreativeBranding\SkateboardBuilder\Port\Kits;

/**
 * Each member of `Kits` asked of the kits given: a fake extends it and writes only what it changes, as VanishingKits
 * does `kit()`, or what it adds, as InMemoryPartSlotKits does `PartSlots`.
 */
abstract class ForwardingKits implements Kits {

	/**
	 * @param InMemoryKits $kits The kits each member asks.
	 */
	public function __construct( public InMemoryKits $kits ) {}

	public function kit( int $id ): ?Kit {
		return $this->kits->kit( $id );
	}

	public function all(): array {
		return $this->kits->all();
	}

	public function ids(): array {
		return $this->kits->ids();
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

	public function candidates( int $kit, string $slot ): array {
		return $this->kits->candidates( $kit, $slot );
	}

	public function parts( SlotSources $sources ): array {
		return $this->kits->parts( $sources );
	}

	public function offered( int $kit, Slot $slot ): array {
		return $this->kits->offered( $kit, $slot );
	}

	public function together( \Closure $work ): mixed {
		return $this->kits->together( $work );
	}

	public function picked( array $asked ): array {
		return $this->kits->picked( $asked );
	}
}
