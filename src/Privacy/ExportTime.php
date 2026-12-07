<?php
/**
 * A moment as a personal data export says it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use CreativeBranding\SkateboardBuilder\Admin\SiteTime;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A moment in an export, its date and its time as the site writes them, in the site's time zone, as WordPress's own
 * export report and the shop's other pages give them (audit #13, D-2231).
 *
 * @since 1.9.0
 */
final class ExportTime {

	/**
	 * The moment, such as "November 29, 2026 at 2:02 pm".
	 *
	 * @since 1.9.0
	 *
	 * @param DateTimeImmutable $at The moment, from the Clock.
	 */
	public static function of( DateTimeImmutable $at ): string {
		[ $date, $time ] = SiteTime::said( $at );
		return sprintf(
			/* translators: 1: a date, as the site writes dates, such as November 29, 2026. 2: a time, as the site writes times, such as 2:02 pm. */
			__( '%1$s at %2$s', 'creative-skateboard-builder' ),
			$date,
			$time
		);
	}
}
