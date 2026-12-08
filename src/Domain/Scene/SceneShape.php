<?php
/**
 * The 3D view's scene, measured.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

/**
 * Every part's size and place in the board's three dimensions, as `Scene` measures them (S1-8, D-1123): whole
 * micrometres and tenths of a degree, from the trucks' midpoint on the deck's top face. It says nothing of how the
 * route writes it: `Front\SceneView\SceneContract` maps it to `view.scene`, textures and colours included.
 *
 * @phpstan-type Point array{int, int}
 * @phpstan-type Deck array{part: int, width: int, length: int, wheelbase: int, nose: int, tail: int, middle: int, concave: int, kick: int, thickness: int, plies: int, holes: array{pattern: string, spacing: int, columns: int, points: list<Point>}}
 * @phpstan-type Trucks array{part: int, axle: int, height: int, hanger: int, baseplate: array{length: int, width: int}, holes: list<Point>, centres: list<array{int, int, int}>}
 * @phpstan-type Wheels array{part: int, diameter: int, width: int, contact: int, places: list<array{int, int, int}>}
 * @phpstan-type Risers array{part: int, thickness: int}
 * @phpstan-type Bolts array{part: int, length: int, points: list<Point>}
 *
 * @since 1.7.0
 */
final readonly class SceneShape {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param list<SpecKey> $assumed The specs a usual value stood in for.
	 * @param Deck          $deck    The deck.
	 * @param Trucks|null   $trucks  The trucks, when picked.
	 * @param Wheels|null   $wheels  The wheels, when picked.
	 * @param Risers|null   $risers  The risers, when picked.
	 * @param Bolts|null    $bolts   The bolts, when picked.
	 * @param int|null      $grip    The grip's part, when picked.
	 * @param int|null      $bearings The bearings' part, when picked (from 1.8.0, D-1953).
	 */
	public function __construct(
		public array $assumed,
		public array $deck,
		public ?array $trucks,
		public ?array $wheels,
		public ?array $risers,
		public ?array $bolts,
		public ?int $grip,
		public ?int $bearings = null
	) {}
}
