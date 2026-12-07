<?php
/**
 * The wheel packs' faces, as set.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;

/**
 * Each pack's four faces, as set, and the parts asked for.
 */
final class FakeWheelPacks implements WheelPackFaces {

	/**
	 * The faces, by part.
	 *
	 * @var array<int, list<array{url: string, x: int, y: int, w: int, h: int, tread: string}>>
	 */
	public array $faces = array();

	/**
	 * The parts asked for, in order.
	 *
	 * @var list<int>
	 */
	public array $asked = array();

	/**
	 * The kits named, in order (D-2193).
	 *
	 * @var list<int>
	 */
	public array $kits = array();

	/**
	 * {@inheritDoc}
	 *
	 * @param int $part The wheel part's product ID.
	 * @param int $kit  The kit named, or 0.
	 * @return list<array{url: string, x: int, y: int, w: int, h: int, tread: string}>
	 */
	public function faces( int $part, int $kit = 0 ): array {
		$this->asked[] = $part;
		$this->kits[]  = $kit;
		return $this->faces[ $part ] ?? array();
	}
}
