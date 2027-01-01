<?php
/**
 * The kinds of part a kit's slots hold, as the admin names them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Words\SlotKindWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kinds of part by slot key, "Deck" to "Spacers": the Build tab's slots and rules and the Part specs panel's
 * groups name them alike, where `BuildTab\Cards::kinds()` and `PartSpecs\Groups` each wrote them (the 1.13.0 release
 * audit's ADM-7 and ADM-16, D-3899). A class of its own, as both are 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class SlotKinds {

	/**
	 * Each kind's label, by slot key, as `Words\SlotKindWords` names it for the admin and the shopper alike (#448,
	 * D-4293).
	 *
	 * @since 1.13.0
	 * @since 1.16.0 Asks `Words\SlotKindWords`, each name translated in its context.
	 *
	 * @return array<string, string>
	 */
	public static function labels(): array {
		return SlotKindWords::names();
	}
}
