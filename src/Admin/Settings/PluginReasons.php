<?php
/**
 * The plugin's own reasons to refuse a graphic, as the settings screen shows them.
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
 * The three an empty "Reasons to refuse a graphic" keeps (D-2694), in the screen's language: one a line in the empty
 * field, and quoted in the page's note and on the admin kit's line under the field, where they are too long for its
 * help (Cowork's 1.11.0 review, #363, D-3720). A class of its own, as `ReasonsShown`, a 1.11.0 class, gains no member
 * (D-1351).
 *
 * @since 1.12.0
 */
final class PluginReasons {

	/**
	 * The three, in the screen's language.
	 *
	 * @since 1.12.0
	 *
	 * @return list<string>
	 */
	public static function three(): array {
		return array_values( ReviewWords::reasons( PrintSettings::read( array() ) ) );
	}

	/**
	 * The three, each quoted, joined as a list.
	 *
	 * @since 1.12.0
	 */
	public static function quoted(): string {
		return ListWords::joined(
			array_map(
				/* translators: %s: a reason to refuse a graphic, quoted in the field's note, such as "The graphic shows something the shop doesn't print." */
				static fn( string $reason ): string => sprintf( _x( '"%s"', 'a reason quoted', 'creative-skateboard-builder' ), $reason ),
				self::three()
			)
		);
	}
}
