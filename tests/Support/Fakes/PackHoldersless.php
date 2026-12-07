<?php
/**
 * Wheel packs as 1.8.0's, which tell no size's product.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

/**
 * The packs of an `InMemoryWheelPacks`, through `WheelPacks` alone: what a request that began on 1.8.0 holds (D-2171).
 */
final class PackHoldersless implements WheelPacks {

	public function __construct( private InMemoryWheelPacks $packs ) {}

	public function wheelParts( int ...$parts ): array {
		return $this->packs->wheelParts( ...$parts );
	}

	public function held( int ...$packs ): array {
		return $this->packs->held( ...$packs );
	}

	public function all(): array {
		return $this->packs->all();
	}

	public function write( int $pack, array $wheels ): void {
		$this->packs->write( $pack, $wheels );
	}

	public function skus( int ...$parts ): array {
		return $this->packs->skus( ...$parts );
	}
}
