<?php
/**
 * Wheel packs, held in memory.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\PackHolders;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

/**
 * The published wheel parts, the packs held, their galleries, each product's SKU and each size's product.
 */
final class InMemoryWheelPacks implements WheelPacks, PackHolders {

	/**
	 * The published wheel parts.
	 *
	 * @var list<int>
	 */
	public array $wheels = array();

	/**
	 * Each pack held, by product.
	 *
	 * @var array<int, array{wheels: list<int>, mixed: bool}>
	 */
	public array $packs = array();

	/**
	 * Each product's SKU, '' for none.
	 *
	 * @var array<int, string>
	 */
	public array $skus = array();

	/**
	 * Each size's product, by the size: a part not here is its own holder.
	 *
	 * @var array<int, int>
	 */
	public array $parents = array();

	/**
	 * Each write, as [pack, wheels, the tick or null].
	 *
	 * @var list<array{0: int, 1: list<int>}>
	 */
	public array $written = array();

	/**
	 * Each read, as [method, what it was given], the keys kept.
	 *
	 * @var list<array{0: string, 1: array<int|string, int>}>
	 */
	public array $calls = array();

	public function wheelParts( int ...$parts ): array {
		$this->calls[] = array( 'wheelParts', $parts );
		return array_values( array_filter( $parts, fn( int $part ): bool => in_array( $part, $this->wheels, true ) ) );
	}

	public function held( int ...$packs ): array {
		$this->calls[] = array( 'held', $packs );
		return array_intersect_key( $this->packs, array_flip( $packs ) );
	}

	public function holders( int ...$parts ): array {
		$this->calls[] = array( 'holders', $parts );
		$holders       = array();
		foreach ( $parts as $part ) {
			$holders[ $part ] = $this->parents[ $part ] ?? $part;
		}
		return $holders;
	}

	public function all(): array {
		$all = $this->packs;
		ksort( $all );
		return $all;
	}

	public function write( int $pack, array $wheels ): void {
		$this->written[] = array( $pack, $wheels );
		$mixed           = $this->packs[ $pack ]['mixed'] ?? false;
		if ( array() === $wheels && ! $mixed ) {
			unset( $this->packs[ $pack ] );
			return;
		}
		$this->packs[ $pack ] = array(
			'wheels' => $wheels,
			'mixed'  => $mixed,
		);
	}

	public function skus( int ...$parts ): array {
		$this->calls[] = array( 'skus', $parts );
		return array_intersect_key( $this->skus, array_flip( $parts ) );
	}
}
