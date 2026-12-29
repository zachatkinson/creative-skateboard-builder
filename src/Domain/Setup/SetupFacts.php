<?php
/**
 * What the shop's state says of its setup.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Setup;

/**
 * #391 (D-4065): the facts the Overview's "Set up the builder" reads, each from the shop's state, never ticked by
 * hand. Read once a request by `Service\SetupState` from the ports; judged by `SetupStep`.
 *
 * @since 1.14.0
 */
final readonly class SetupFacts {

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param bool $kit       Whether a kit product exists, in any status but the bin.
	 * @param bool $checked   Whether the Catalogue check has run.
	 * @param bool $emptySlot Whether its last run found a slot with nothing in it.
	 * @param bool $fresh     Whether nothing it reads changed since its last run.
	 * @param bool $offered   Whether a kit offers the shopper's own graphic.
	 * @param bool $decks     Whether a deck takes a shopper's graphic.
	 * @param bool $lead      Whether the print lead time is stored.
	 * @param bool $shown     Whether a kit is one shoppers can see: published, with no password.
	 */
	public function __construct(
		public bool $kit,
		public bool $checked,
		public bool $emptySlot,
		public bool $fresh,
		public bool $offered,
		public bool $decks,
		public bool $lead,
		public bool $shown,
	) {}
}
