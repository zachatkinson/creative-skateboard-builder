<?php
/**
 * What is said of the shoppers' graphics the site keeps against its limit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCount;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SiteCountState;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site Health's words for the count Graphics the site keeps (`graphic_site_count`) is held against (Cowork's 1.9.0
 * review, #297, D-2732), and the settings card's. A class of its own, as `GraphicWords`, a 1.9.0 class, gains no static
 * method (D-1351).
 *
 * @since 1.10.0
 */
final class CountWords {

	/**
	 * Site Health's heading, by where the count stands.
	 *
	 * @since 1.10.0
	 *
	 * @param SiteCountState $state Where the count stands.
	 */
	public static function heading( SiteCountState $state ): string {
		return match ( $state ) {
			SiteCountState::Room => __( 'There is room on the site for shoppers\' graphics', 'creative-skateboard-builder' ),
			SiteCountState::Near => __( 'The site is nearly full of shoppers\' graphics', 'creative-skateboard-builder' ),
			SiteCountState::Full => __( 'Shoppers\' graphics are refused: the site keeps as many as it allows', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * What Site Health says: the count, and from four fifths what happens at the limit.
	 *
	 * @since 1.10.0
	 *
	 * @param SiteCount $count The count.
	 * @param int       $days  The days after its upload a graphic no order holds is deleted.
	 */
	public static function says( SiteCount $count, int $days ): string {
		$kept = self::kept( $count );
		return match ( $count->state() ) {
			SiteCountState::Room => $kept,
			SiteCountState::Near => ListWords::sentences(
				$kept,
				sprintf(
					/* translators: %s: how many days after its upload a graphic no order holds is deleted, such as 7. */
					_n( 'At the limit, a new upload that replaces none of the shopper\'s own is refused until the oldest are deleted, %s day after each was uploaded.', 'At the limit, a new upload that replaces none of the shopper\'s own is refused until the oldest are deleted, %s days after each was uploaded.', $days, 'creative-skateboard-builder' ),
					PlainNumber::of( $days )
				)
			),
			SiteCountState::Full => ListWords::sentences(
				$kept,
				sprintf(
					/* translators: %s: how many days after its upload a graphic no order holds is deleted, such as 7. */
					_n( 'A new upload that replaces none of the shopper\'s own is refused until the oldest are deleted, %s day after each was uploaded.', 'A new upload that replaces none of the shopper\'s own is refused until the oldest are deleted, %s days after each was uploaded.', $days, 'creative-skateboard-builder' ),
					PlainNumber::of( $days )
				)
			),
		};
	}

	/**
	 * How many graphics no order holds the site keeps, of how many it allows: Site Health's first sentence, and the
	 * settings card's line under Graphics the site keeps.
	 *
	 * @since 1.10.0
	 *
	 * @param SiteCount $count The count.
	 */
	public static function kept( SiteCount $count ): string {
		return sprintf(
			/* translators: 1: how many graphics no order holds the site keeps, such as 12. 2: how many it allows, such as 200. */
			_n( 'The site keeps %1$s graphic no order holds, of the %2$s it allows.', 'The site keeps %1$s graphics no order holds, of the %2$s it allows.', $count->held, 'creative-skateboard-builder' ),
			PlainNumber::of( $count->held ),
			PlainNumber::of( $count->limit )
		);
	}

	/**
	 * What the shop can do, from four fifths.
	 *
	 * @since 1.10.0
	 */
	public static function action(): string {
		/* translators: "Graphics the site keeps" and "Days a graphic is kept" are the settings of those names; word them, and the settings' path, as they are there. */
		return __( 'Raise Graphics the site keeps, or lower Days a graphic is kept, in WooCommerce > Settings > Builder, Shoppers\' own graphics.', 'creative-skateboard-builder' );
	}
}
