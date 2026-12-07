<?php
/**
 * A saved build read back from what was kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Saved;

use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;

/**
 * A saved build as it is kept, written and read back. Not on `SavedBuild`, which a request that began on 1.6.0 can
 * hold without either (D-1351, D-1352).
 *
 * @since 1.7.0
 */
final class KeptBuild {

	/**
	 * The build, or null where what was kept is not that whole: a UUID, the user and kit as whole numbers, assembly as
	 * a flag, a name, and both times as they are kept. A pick that is no slot key to a part's ID is left out, as an
	 * earlier release could keep one; prices that do not read are none.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $kept What was kept.
	 */
	public static function read( mixed $kept ): ?SavedBuild {
		if ( ! is_array( $kept ) || ! is_string( $kept['uuid'] ?? null ) || '' === $kept['uuid'] || ! is_int( $kept['user'] ?? null ) || ! is_int( $kept['kit'] ?? null ) || ! is_array( $kept['picks'] ?? null ) || ! is_bool( $kept['assembly'] ?? null ) || ! is_string( $kept['name'] ?? null ) ) {
			return null;
		}
		$created = Moment::read( $kept['created'] ?? null );
		$updated = Moment::read( $kept['updated'] ?? null );
		if ( null === $created || null === $updated ) {
			return null;
		}
		$picks = array();
		foreach ( $kept['picks'] as $slot => $part ) {
			if ( is_string( $slot ) && is_int( $part ) && $part > 0 ) {
				$picks[ $slot ] = $part;
			}
		}
		return new SavedBuild( $kept['uuid'], $kept['user'], $kept['kit'], $picks, $kept['assembly'], $kept['name'], $created, $updated, SavedPrices::fromArray( $kept['prices'] ?? null ), SavedArt::fromArray( $kept['art'] ?? null ) );
	}

	/**
	 * A saved build as a plain array, as the table's columns and the Undo copy keep it: the times in UTC to the second (C-80, D-1128).
	 *
	 * @since 1.7.0
	 *
	 * @param SavedBuild $build The build.
	 * @return array{uuid: string, user: int, kit: int, picks: array<string, int>, assembly: bool, name: string, created: string, updated: string, prices: array{currency: string, lines: array<string, int>, total: int}|null, art?: array{token: string, at: string}}
	 */
	public static function write( SavedBuild $build ): array {
		$kept = array(
			'uuid'     => $build->uuid,
			'user'     => $build->user,
			'kit'      => $build->kit,
			'picks'    => $build->picks,
			'assembly' => $build->assembly,
			'name'     => $build->name,
			'created'  => Moment::write( $build->created ),
			'updated'  => Moment::write( $build->updated ),
			'prices'   => $build->prices?->toArray(),
		);
		// From 1.9.0, where one is placed (D-2150). 1.8.0's read() leaves it, and the build reads back without it.
		if ( null !== $build->art ) {
			$kept['art'] = $build->art->toArray();
		}
		return $kept;
	}
}
