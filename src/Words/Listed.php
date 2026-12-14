<?php
/**
 * Values joined by the list's separator alone.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one home of the separator between values in a list, ", " in English: `ListWords` joins all but the last two by
 * it, and a part's card joins what tells its looks apart by it (the 1.11.0 audit's ALL-D-4, D-3407). A class of its own,
 * since `ListWords` is a shipped class (D-1351).
 *
 * @since 1.11.0
 */
final class Listed {

	/**
	 * The values joined by the list's separator, with no "and" or "or" before the last.
	 *
	 * @since 1.11.0
	 *
	 * @param list<string> $values The values, in order.
	 */
	public static function of( array $values ): string {
		return implode( _x( ', ', 'between values in a list', 'creative-skateboard-builder' ), $values );
	}
}
