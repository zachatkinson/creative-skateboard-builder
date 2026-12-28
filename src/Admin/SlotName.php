<?php
/**
 * A slot as the admin names it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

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
	 * The slot's label, or its key where it has none.
	 *
	 * @since 1.14.0
	 *
	 * @param string|null $label The label the kit gives it, or none.
	 * @param string      $key   The slot's key.
	 */
	public static function of( ?string $label, string $key ): string {
		return null === $label || '' === $label ? $key : $label;
	}
}
