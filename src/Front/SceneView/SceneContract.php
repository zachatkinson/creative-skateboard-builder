<?php
/**
 * The 3D view's scene, in the route's shape.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\SceneView;

use CreativeBranding\SkateboardBuilder\Domain\Scene\SceneShape;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes the domain's scene in the contract's shape (`schema/state.json`, `view.scene`, and `cbuild_scene`'s
 * argument), with the textures and colours empty for `SceneView` to fill (S1-8, D-1123).
 *
 * @phpstan-type Point array{int, int}
 * @phpstan-type Shape array{
 *     assumed: list<string>,
 *     deck: array{part: int, width: int, length: int, wheelbase: int, nose: int, tail: int, concave: int, kick: int, thickness: int, plies: int, holes: array{pattern: string, spacing: int, columns: int, points: list<Point>}, texture: array{top: null, bottom: null}},
 *     trucks: array{part: int, axle: int, height: int, hanger: int, baseplate: array{length: int, width: int}, holes: list<Point>, centres: list<array{int, int, int}>, color: null}|null,
 *     wheels: array{part: int, diameter: int, width: int, contact: int, texture: null, color: null, places: list<array{int, int, int}>}|null,
 *     risers: array{part: int, thickness: int}|null,
 *     bolts: array{part: int, length: int, points: list<Point>}|null,
 *     grip: array{part: int, texture: null}|null
 * }
 *
 * @since 1.7.0
 */
final class SceneContract {

	/**
	 * The scene in the contract's shape.
	 *
	 * @since 1.7.0
	 *
	 * @param SceneShape $scene The domain's scene.
	 * @return Shape
	 */
	public static function of( SceneShape $scene ): array {
		$wheels = $scene->wheels;
		return array(
			'assumed' => array_map( static fn( SpecKey $key ): string => $key->value, $scene->assumed ),
			'deck'    => $scene->deck + array(
				'texture' => array(
					'top'    => null,
					'bottom' => null,
				),
			),
			'trucks'  => null === $scene->trucks ? null : $scene->trucks + array( 'color' => null ),
			'wheels'  => null === $wheels ? null : array(
				'part'     => $wheels['part'],
				'diameter' => $wheels['diameter'],
				'width'    => $wheels['width'],
				'contact'  => $wheels['contact'],
				'texture'  => null,
				'color'    => null,
				'places'   => $wheels['places'],
			),
			'risers'  => $scene->risers,
			'bolts'   => $scene->bolts,
			'grip'    => null === $scene->grip ? null : array(
				'part'    => $scene->grip,
				'texture' => null,
			),
		);
	}
}
