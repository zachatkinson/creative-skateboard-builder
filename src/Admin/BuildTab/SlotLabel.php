<?php
/**
 * A kit's slot by its label.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit's slot as its notices name it: the label the kit gives it, or its key where it has none. `Cards`' sentence is
 * the names, IDs and value helpers more than one card reads (D-1061), which this is not (the 1.13.0 release audit's
 * ADM-7, D-3899). A class of its own, as `Cards` is 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class SlotLabel {

	/**
	 * A slot's label, or its key where it has none.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, array<mixed>|null> $shown The kit's documents as the tab will show them.
	 * @param string                           $key   The slot's key.
	 */
	public static function of( array $shown, string $key ): string {
		foreach ( Cards::rows( $shown[ Codes::SLOTS ] ?? null, 'slots' ) as $slot ) {
			if ( Cards::text( $slot, 'key' ) === $key && '' !== Cards::text( $slot, 'label' ) ) {
				return Cards::text( $slot, 'label' );
			}
		}
		return $key;
	}
}
