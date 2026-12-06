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
	 * {@inheritDoc}
	 *
	 * @param int $part The wheel part's product ID.
	 * @return list<array{url: string, x: int, y: int, w: int, h: int, tread: string}>
	 */
	public function faces( int $part ): array {
		$this->asked[] = $part;
		return $this->faces[ $part ] ?? array();
	}
}
