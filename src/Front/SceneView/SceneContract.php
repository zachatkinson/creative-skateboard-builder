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
 * @phpstan-import-type Trucks from SceneShape
 * @phpstan-type Point array{int, int}
 * @phpstan-type Shape array{
 *     assumed: list<string>,
 *     deck: array{part: int, width: int, length: int, wheelbase: int, nose: int, tail: int, middle: int, concave: int, kick: int, thickness: int, plies: int, holes: array{pattern: string, spacing: int, columns: int, points: list<Point>}, texture: array{top: null, bottom: null}, art: null},
 *     trucks: array{part: int, axle: int, height: int, hanger: int, baseplate: array{length: int, width: int, color: null}, holes: list<Point>, centres: list<array{int, int, int}>, color: null, finish: null, bushings: array{color: null}}|null,
 *     wheels: array{part: int, diameter: int, width: int, contact: int, texture: null, color: null, places: list<array{int, int, int}>, faces: array{}}|null,
 *     risers: array{part: int, thickness: int}|null,
 *     bolts: array{part: int, length: int, points: list<Point>, color: null, finish: null}|null,
 *     grip: array{part: int, texture: null}|null,
 *     bearings: array{part: int, color: null, finish: null}|null
 * }
 *
 * @since 1.7.0
 */
final class SceneContract {

	/**
	 * A part's colour and finish, empty for `SceneTextures` to fill from its photo (L3-3, D-1953).
	 */
	private const array UNCOLOURED = array(
		'color'  => null,
		'finish' => null,
	);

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
			'assumed'  => array_map( static fn( SpecKey $key ): string => $key->value, $scene->assumed ),
			'deck'     => $scene->deck + array(
				'texture' => array(
					'top'    => null,
					'bottom' => null,
				),
				// The shopper's own graphic, put on after `cbuild_scene` where one is placed (D-2162).
				'art'     => null,
			),
			'trucks'   => null === $scene->trucks ? null : self::trucks( $scene->trucks ),
			'wheels'   => null === $wheels ? null : array(
				'part'     => $wheels['part'],
				'diameter' => $wheels['diameter'],
				'width'    => $wheels['width'],
				'contact'  => $wheels['contact'],
				'texture'  => null,
				'color'    => null,
				'places'   => $wheels['places'],
				'faces'    => array(),
			),
			'risers'   => $scene->risers,
			'bolts'    => null === $scene->bolts ? null : $scene->bolts + self::UNCOLOURED,
			'grip'     => null === $scene->grip ? null : array(
				'part'    => $scene->grip,
				'texture' => null,
			),
			'bearings' => null === $scene->bearings ? null : array( 'part' => $scene->bearings ) + self::UNCOLOURED,
		);
	}

	/**
	 * The trucks, with their hanger's colour and finish, their baseplate's colour and their bushings' colour empty (L3-3,
	 * D-1953, D-2011).
	 *
	 * @param Trucks $trucks The domain's trucks.
	 * @return array{part: int, axle: int, height: int, hanger: int, baseplate: array{length: int, width: int, color: null}, holes: list<Point>, centres: list<array{int, int, int}>, color: null, finish: null, bushings: array{color: null}}
	 */
	private static function trucks( array $trucks ): array {
		$trucks['baseplate'] += array( 'color' => null );
		return $trucks + self::UNCOLOURED + array( 'bushings' => array( 'color' => null ) );
	}
}
