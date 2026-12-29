<?php
/**
 * When a part is saved by something that fires none of WooCommerce's hooks, for an integration test.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * One home for the time `WooPartCardsTest` and `WooPartLooksTest` each wrote out (the 1.14.0 whole read's TINT-28).
 */
final class UnhookedSave {

	/**
	 * When something that fires none of WooCommerce's hooks saves the part: a fixed time later than any run's own
	 * save, where `time() + 60` read the wall clock (the 1.11.0 audit's ALL-L4-5).
	 */
	public const string AT = '2036-01-01 00:00:00';
}
