<?php
/**
 * A moment, as the shop writes dates.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use DateTimeInterface;
use WC_DateTime;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A moment dated in WooCommerce's date format, in the site's time zone, as its Orders list in My account dates an
 * order: My builds' build and its graphic's line read it, one rule (the lane audit's minor 5, D-2744). The one place a
 * date object is made outside the Clock, from the moment's own seconds, reading no clock.
 *
 * @since 1.10.0
 */
final class ShopDate {

	/**
	 * The day a moment is, in the site's time zone, as the shop writes it.
	 *
	 * @since 1.10.0
	 *
	 * @param DateTimeInterface $moment The moment.
	 */
	public static function of( DateTimeInterface $moment ): string {
		$date = new WC_DateTime( '@' . $moment->getTimestamp() );
		$date->setTimezone( wp_timezone() );
		return wc_format_datetime( $date );
	}
}
