<?php
/**
 * A time as the plugin keeps it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Time;

use DateTimeImmutable;
use DateTimeZone;

/**
 * How a time is kept in the plugin's tables and copies: UTC, to the second, with no zone written, as a MySQL
 * `datetime` column holds it. The specs index and the saved builds write and read it here, once (the 1.6.0 audit's
 * S2-13, D-1821).
 *
 * @since 1.7.0
 */
final class Moment {

	/**
	 * The format a time is kept in.
	 *
	 * @since 1.7.0
	 */
	private const string FORMAT = 'Y-m-d H:i:s';

	/**
	 * A time as it is kept.
	 *
	 * @since 1.7.0
	 *
	 * @param DateTimeImmutable $at The time, in any zone.
	 */
	public static function write( DateTimeImmutable $at ): string {
		return $at->setTimezone( self::utc() )->format( self::FORMAT );
	}

	/**
	 * A kept time, in UTC, or null where what was kept does not read as one, or names no real time.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $kept What was kept.
	 */
	public static function read( mixed $kept ): ?DateTimeImmutable {
		$at = is_string( $kept ) ? DateTimeImmutable::createFromFormat( self::FORMAT, $kept, self::utc() ) : false;
		// A time that names no real day or hour, as 2026-02-30 or 0000-00-00, PHP rolls over into another: only one that
		// writes back as it was kept reads (the 1.14.0 rotation's ROT-D-5, D-4129).
		return false === $at || $at->format( self::FORMAT ) !== $kept ? null : $at;
	}

	/**
	 * UTC.
	 */
	private static function utc(): DateTimeZone {
		return new DateTimeZone( 'UTC' );
	}
}
