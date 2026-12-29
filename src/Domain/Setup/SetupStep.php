<?php
/**
 * A step of setting the builder up.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Setup;

/**
 * #391 (D-4065): the six steps from installing the plugin to a working kit, in their order, each done when the shop's
 * state says so. Every step after the first needs a kit. A step about the shopper's own graphic is done too where no
 * kit offers it, as the shop then has nothing to choose.
 *
 * @since 1.14.0
 */
enum SetupStep: string {

	/**
	 * Make a kit: a product of type Builder kit exists.
	 */
	case Kit = 'kit';

	/**
	 * Give each slot its parts: the Catalogue check's last run found no empty slot.
	 */
	case Parts = 'parts';

	/**
	 * Choose the decks that take a shopper's graphic: one does, or no kit offers the graphic.
	 */
	case Decks = 'decks';

	/**
	 * Set the print lead time: it is stored, or no kit offers the graphic.
	 */
	case Lead = 'lead';

	/**
	 * Put the builder on a page: a kit shoppers can see, whose own page holds the builder.
	 */
	case Page = 'page';

	/**
	 * Run the Catalogue check: its last run is newer than the last change.
	 */
	case Check = 'check';

	/**
	 * Whether the shop has done this step.
	 *
	 * @since 1.14.0
	 *
	 * @param SetupFacts $facts What the shop's state says.
	 */
	public function done( SetupFacts $facts ): bool {
		// The Check step is the default arm: an arm naming it would leave the match's unhandled branch, which no case
		// reaches, under the domain's branch floor.
		return $facts->kit && match ( $this ) {
			self::Kit   => true,
			self::Parts => $facts->checked && ! $facts->emptySlot,
			self::Decks => $facts->decks || ! $facts->offered,
			self::Lead  => $facts->lead || ! $facts->offered,
			self::Page  => $facts->shown,
			default     => $facts->checked && $facts->fresh,
		};
	}

	/**
	 * How many of the steps the shop has done.
	 *
	 * @since 1.14.0
	 *
	 * @param SetupFacts $facts What the shop's state says.
	 */
	public static function count( SetupFacts $facts ): int {
		return count( array_filter( self::cases(), static fn( self $step ): bool => $step->done( $facts ) ) );
	}

	/**
	 * Whether the Overview shows the list: a step is left, and the shop has not hidden it.
	 *
	 * @since 1.14.0
	 *
	 * @param SetupFacts $facts  What the shop's state says.
	 * @param bool       $hidden Whether the shop hid it.
	 */
	public static function shows( SetupFacts $facts, bool $hidden ): bool {
		return ! $hidden && ! self::all( $facts );
	}

	/**
	 * Whether every step is done: the one reading the Overview's list and WooCommerce Home's task share (D-4066, the
	 * 1.14.0 whole read's SRV-10).
	 *
	 * @since 1.14.0
	 *
	 * @param SetupFacts $facts What the shop's state says.
	 */
	public static function all( SetupFacts $facts ): bool {
		return count( self::cases() ) === self::count( $facts );
	}
}
