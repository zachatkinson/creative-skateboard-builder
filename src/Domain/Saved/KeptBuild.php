<?php
/**
 * A saved build read back from what was kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Saved;

use DateTimeImmutable;
use DateTimeZone;

/**
 * A saved build as it is kept, written and read back. Not on `SavedBuild`, which a request that began on 1.6.0 can
 * hold without either (D-1351, D-1352).
 *
 * @since 1.7.0
 */
final class KeptBuild {

	/**
	 * How a time is kept: UTC, to the second, with no zone written. `write()` writes it.
	 *
	 * @since 1.7.0
	 */
	public const string MOMENT = 'Y-m-d H:i:s';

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
		$created = self::moment( $kept['created'] ?? null );
		$updated = self::moment( $kept['updated'] ?? null );
		if ( null === $created || null === $updated ) {
			return null;
		}
		$picks = array();
		foreach ( $kept['picks'] as $slot => $part ) {
			if ( is_string( $slot ) && is_int( $part ) && $part > 0 ) {
				$picks[ $slot ] = $part;
			}
		}
		return new SavedBuild( $kept['uuid'], $kept['user'], $kept['kit'], $picks, $kept['assembly'], $kept['name'], $created, $updated, SavedPrices::fromArray( $kept['prices'] ?? null ) );
	}

	/**
	 * A saved build as a plain array, as the table's columns and the Undo copy keep it: the times in UTC to the second (C-80, D-1128).
	 *
	 * @since 1.7.0
	 *
	 * @param SavedBuild $build The build.
	 * @return array{uuid: string, user: int, kit: int, picks: array<string, int>, assembly: bool, name: string, created: string, updated: string, prices: array{currency: string, lines: array<string, int>, total: int}|null}
	 */
	public static function write( SavedBuild $build ): array {
		$utc = new DateTimeZone( 'UTC' );
		return array(
			'uuid'     => $build->uuid,
			'user'     => $build->user,
			'kit'      => $build->kit,
			'picks'    => $build->picks,
			'assembly' => $build->assembly,
			'name'     => $build->name,
			'created'  => $build->created->setTimezone( $utc )->format( self::MOMENT ),
			'updated'  => $build->updated->setTimezone( $utc )->format( self::MOMENT ),
			'prices'   => $build->prices?->toArray(),
		);
	}

	/**
	 * A time as it is kept, or null where it does not read as one.
	 *
	 * @param mixed $kept What was kept.
	 */
	private static function moment( mixed $kept ): ?DateTimeImmutable {
		$at = is_string( $kept ) ? DateTimeImmutable::createFromFormat( self::MOMENT, $kept, new DateTimeZone( 'UTC' ) ) : false;
		return false === $at ? null : $at;
	}
}
