<?php
/**
 * What the settings screen's admin kit says under a card's heading.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A card's description where it is within a help's 140 characters (M15's principle 4), else the short form `Cards`
 * gives it as its `help`, as a field's help is the short form of its note (Cowork's 1.11.0 review, #363, D-3720). A
 * class of its own, as `Cards`, a 1.7.0 class, gains no member (D-1351); a request that began on 1.11.0 holds that
 * release's `Cards`, whose cards have no `help`, and gets each description.
 *
 * @since 1.12.0
 */
final class CardHelp {

	/**
	 * What the kit says under the card's heading.
	 *
	 * @since 1.12.0
	 *
	 * @param array{title: string, desc: string, help?: string, terms: list<string>} $card The card, as `Cards::all()` gives it.
	 */
	public static function of( array $card ): string {
		return $card['help'] ?? $card['desc'];
	}
}
