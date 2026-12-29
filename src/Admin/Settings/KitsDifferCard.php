<?php
/**
 * The settings tab's card of the kits that differ from the shop's defaults, drawn.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Draws "Kits that set their own features" from the rows `KitsDiffer` gives. The template apart from the rows and
 * the summary, which take plain values and are mutated, as each screen's drawing is apart from its logic (D-2141, the
 * 1.14.0 audit's ADM-102, D-4156).
 *
 * @since 1.14.0
 */
final class KitsDifferCard {

	/**
	 * Draw the card. No kit differs, no card.
	 *
	 * @since 1.14.0
	 *
	 * @param list<array{name: string, edit: string, differs: string}> $rows Each kit: its name, its Build tab's address and how it differs, in words.
	 */
	public static function draw( array $rows ): void {
		if ( array() === $rows ) {
			return;
		}
		$summary = KitsDiffer::summary( count( $rows ) );
		require CBUILD_PATH . 'templates/admin/settings-kits-differ.php';
	}
}
