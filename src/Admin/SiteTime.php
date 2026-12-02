<?php
/**
 * A moment as the site writes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A moment the Clock gave, its date and its time each in the site's own format (Settings > General) and time zone,
 * with the site's month and day names (D-653). The one place `wp_date()` is called, and always on a moment it is
 * given, never to read the time: phpstan.neon and the grep gates allow it here alone.
 *
 * @since 1.5.0
 */
final class SiteTime {

	/**
	 * The moment's date and its time, as the site writes them.
	 *
	 * @since 1.5.0
	 *
	 * @param DateTimeImmutable $at The moment, from the Clock.
	 * @return array{0: string, 1: string}
	 */
	public static function said( DateTimeImmutable $at ): array {
		return array( self::formatted( 'date_format', 'Y-m-d', $at ), self::formatted( 'time_format', 'H:i', $at ) );
	}

	/**
	 * A day, kept as YYYY-MM-DD, as the site writes dates; '' for one that is not a day.
	 *
	 * @since 1.7.0
	 *
	 * @param string $day The day.
	 */
	public static function day( string $day ): string {
		// The day at the site's midnight, so the site's zone says the same day.
		$at = DateTimeImmutable::createFromFormat( '!Y-m-d', $day, wp_timezone() );
		if ( false === $at || $at->format( 'Y-m-d' ) !== $day ) {
			return '';
		}
		return self::formatted( 'date_format', 'Y-m-d', $at );
	}

	/**
	 * The moment in one of the site's formats, or in numbers where the site has none.
	 *
	 * @param string            $option   The format's option.
	 * @param string            $fallback The format where the site has none.
	 * @param DateTimeImmutable $at       The moment.
	 */
	private static function formatted( string $option, string $fallback, DateTimeImmutable $at ): string {
		$format = get_option( $option );
		$format = is_string( $format ) && '' !== $format ? $format : $fallback;
		$said   = wp_date( $format, $at->getTimestamp() );
		return is_string( $said ) ? $said : $at->setTimezone( wp_timezone() )->format( $fallback );
	}
}
