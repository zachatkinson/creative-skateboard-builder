<?php
/**
 * Kits that stop answering for a kit after it has been read a given number of times.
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
 * A kit deleted while a request reads it: `kit()` answers as the kits it is given `$answers` times, then with none.
 * Each other member asks the kits it is given.
 */
final class VanishingKits implements Kits {

	/**
	 * How many times kit() was asked.
	 */
	public int $read = 0;

	/**
	 * @param InMemoryKits $kits    The kits.
	 * @param int          $answers How many times kit() answers before the kit is gone.
	 */
	public function __construct( private InMemoryKits $kits, public int $answers = PHP_INT_MAX ) {}

	public function kit( int $id ): ?Kit {
		++$this->read;
		return $this->read > $this->answers ? null : $this->kits->kit( $id );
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
