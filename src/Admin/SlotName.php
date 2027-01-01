<?php
/**
 * A slot as the admin names it.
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
 * The 1.14.0 audit's ADM-207: the Build tab's cards, the Catalogue check's rows and its sentences each named a slot by
 * its label, else its key, with their own test. `BuildTab\SlotLabel` finds the label in the kit's documents and reads
 * this too.
 *
 * @since 1.14.0
 */
final class SlotName {

	/**
	 * The slot's label, or its key where it has none. A label left as the plugin's own name for its kind is said as
	 * the kind, as the shopper reads it (#448, D-4293).
	 *
	 * @since 1.14.0
	 * @since 1.16.0 Through `Words\SlotKindWords`.
	 *
	 * @param string|null $label The label the kit gives it, or none.
	 * @param string      $key   The slot's key.
	 */
	public static function of( ?string $label, string $key ): string {
		return null === $label || '' === $label ? $key : SlotKindWords::said( $label, $key );
	}
}
