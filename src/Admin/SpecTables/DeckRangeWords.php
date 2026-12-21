<?php
/**
 * A truck's deck range whose ends are crossed, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A truck's deck range with its narrowest wider than its widest: said once, as the kit's list says it on its field
 * and the server's refusal says it of a row (the 1.13.0 release audit's ADM-17, D-3899). A class of its own, as
 * `SizesField` and `ChartWords` are 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class DeckRangeWords {

	/**
	 * The rule, as the field says it.
	 *
	 * @since 1.13.0
	 */
	public static function crossed(): string {
		return __( 'The narrowest deck is wider than the widest deck.', 'creative-skateboard-builder' );
	}

	/**
	 * The rule, and what to do on the row the server refused.
	 *
	 * @since 1.13.0
	 */
	public static function onRow(): string {
		/* translators: %s: the rule a row broke, The narrowest deck is wider than the widest deck. */
		return sprintf( __( '%s Check the two figures on this row.', 'creative-skateboard-builder' ), self::crossed() );
	}
}
