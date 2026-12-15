<?php
/**
 * The plugin's own reasons to refuse a graphic, shown where the shop sets its own.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An empty "Reasons to refuse a graphic" keeps the plugin's three (D-2694), and a reason typed there takes the place of
 * all three. The settings screen never showed them, so a shop adding a fourth had to find them on an order to keep them
 * (Cowork's 1.10.0 review, #353, D-3274). The field lists them under it, in quotation marks to copy, and shows them in
 * the empty field, one a line, each in the screen's language as staff choose from them. A class of its own, as
 * `PrintTermFields`, a 1.10.0 class, gains no member (D-1351).
 *
 * @since 1.11.0
 */
final class ReasonsShown {

	/**
	 * The field's note: what it takes, and the plugin's three, quoted.
	 *
	 * @since 1.11.0
	 */
	public static function note(): string {
		$quoted = array_map(
			/* translators: %s: a reason to refuse a graphic, quoted in the field's note, such as "The graphic shows something the shop doesn't print." */
			static fn( string $reason ): string => sprintf( _x( '"%s"', 'a reason quoted', 'creative-skateboard-builder' ), $reason ),
			self::three()
		);
		return sprintf(
			/* translators: %s: the plugin's own three reasons to refuse a graphic, each quoted, joined as a list. */
			__( 'One reason a line, up to 10 lines of 200 characters. Staff choose one when they refuse a graphic, and the shopper is told it. Left empty, staff choose from the plugin\'s own three: %s. A reason typed here takes the place of all three, so type in any of them you want to keep.', 'creative-skateboard-builder' ),
			ListWords::joined( $quoted )
		);
	}

	/**
	 * The plugin's three, one a line, as the empty field shows them.
	 *
	 * @since 1.11.0
	 */
	public static function lines(): string {
		return implode( "\n", self::three() );
	}

	/**
	 * The plugin's three, in the screen's language.
	 *
	 * @return list<string>
	 */
	private static function three(): array {
		return array_values( ReviewWords::reasons( PrintSettings::read( array() ) ) );
	}
}
