<?php
/**
 * The days a shopper's own graphic adds to a build.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\PrintTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A deck printed with the shopper's own graphic takes the shop's `graphic_lead_days` longer: the days to check the
 * graphic and print the deck (D-2200). The proof and the order say them in words; here they are a number, for the
 * deck's cart line and for the plugins that date a build through the delivery filters (the 1.10.0 audit's ALL-S-1,
 * D-2904).
 *
 * @since 1.10.0
 */
final class GraphicLead {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param ArtPlacing $placing Knows what is placed on a kit's deck.
	 * @param PrintTerms $terms   The shop's printing settings.
	 */
	public function __construct( private ArtPlacing $placing, private PrintTerms $terms ) {}

	/**
	 * The days a one-off deck adds, as the shop has them now: 0 to 120, 21 unless it sets another.
	 *
	 * @since 1.10.0
	 */
	public function shop(): int {
		return $this->terms->settings()->leadDays();
	}

	/**
	 * The days a build's own graphic adds: the shop's where a graphic is placed on the build's deck, at any step and
	 * whether or not the shop assembles the build, and 0 where none is, the kit offers none or the deck takes none.
	 *
	 * @since 1.10.0
	 *
	 * @param State $state The build's state.
	 */
	public function of( State $state ): int {
		return null === $this->placing->placedOn( $state ) ? 0 : $this->shop();
	}
}
