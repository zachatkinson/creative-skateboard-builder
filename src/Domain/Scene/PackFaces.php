<?php
/**
 * Where a wheel pack's four faces come from.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

use function array_slice;
use function count;

/**
 * A pack of four wheels is one product, one SKU, price and stock, whose wheels may differ (L3-5, D-1954; m18-notes, 3D
 * realism 4). The 3D view gives each wheel its own face, taken from the first of these that gives all of them:
 *
 * 1. the wheels listed in the pack ("Wheels in this pack", `_cbuild_pack`), each its own featured photo's face; fewer
 *    than four take turns, so two kinds put one of each on each truck;
 * 2. where the pack is ticked as mixed, its first four gallery photos;
 * 3. its featured photo, split two by two or in a row of four (`GridSplit`);
 * 4. none, and the wheels take the pack's own face, as before.
 *
 * A source that gives some faces and not all is passed over whole, so no wheel is drawn plain beside three with faces.
 * Faces go in reading order: front left, front right, back left, back right, as the scene's `places` are.
 *
 * @since 1.8.0
 */
final class PackFaces {

	/**
	 * The wheels a pack holds.
	 *
	 * @since 1.8.0
	 */
	public const int WHEELS = 4;

	/**
	 * The pack's four faces, or none.
	 *
	 * @since 1.8.0
	 *
	 * @template Face
	 *
	 * @param list<int>                     $listed  The wheel parts listed in the pack, in order.
	 * @param bool                          $ticked  Whether the pack is ticked as mixed.
	 * @param list<int>                     $gallery The pack's gallery photos, in order.
	 * @param callable(int): (Face|null)    $wheel   A listed wheel's face, or none.
	 * @param callable(int): (Face|null)    $photo   A gallery photo's face, or none.
	 * @param callable(): (list<Face>|null) $split   The featured photo's four faces, split, or none.
	 * @return list<Face>
	 */
	public static function of( array $listed, bool $ticked, array $gallery, callable $wheel, callable $photo, callable $split ): array {
		$faces = self::all( array_slice( $listed, 0, self::WHEELS ), $wheel );
		if ( null !== $faces && array() !== $faces ) {
			return self::turns( $faces );
		}
		$faces = $ticked && count( $gallery ) >= self::WHEELS ? self::all( array_slice( $gallery, 0, self::WHEELS ), $photo ) : null;
		return $faces ?? $split() ?? array();
	}

	/**
	 * Each one's face, or null where any gives none.
	 *
	 * @template Face
	 *
	 * @param list<int>                  $ids  The wheels or the photos.
	 * @param callable(int): (Face|null) $face A face, or none.
	 * @return list<Face>|null
	 */
	private static function all( array $ids, callable $face ): ?array {
		$faces = array();
		foreach ( $ids as $id ) {
			$read = $face( $id );
			if ( null === $read ) {
				return null;
			}
			$faces[] = $read;
		}
		return $faces;
	}

	/**
	 * Four faces from one to four, taking turns.
	 *
	 * @template Face
	 *
	 * @param non-empty-list<Face> $faces The faces.
	 * @return list<Face>
	 */
	private static function turns( array $faces ): array {
		$four = array();
		for ( $wheel = 0; $wheel < self::WHEELS; $wheel++ ) {
			$four[] = $faces[ $wheel % count( $faces ) ];
		}
		return $four;
	}
}
