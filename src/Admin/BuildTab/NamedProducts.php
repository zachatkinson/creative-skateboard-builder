<?php
/**
 * The products the Build tab names, read together.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every product the Slots and Presets cards will name, for the tab to read in one go before either draws. A preset's
 * pick and a slot's default are each one product, so `Cards::products()`, which reads a list together, read each of
 * them alone: a query or more a pick, up to six presets of every slot (the 1.10.0 audit's ALL-A-2, D-2970). A class
 * of its own, `Cards` being 1.9.0's (D-1351).
 *
 * @since 1.10.0
 */
final class NamedProducts {

	/**
	 * The products the two documents name, each once: each slot's own products and its default, and each preset's
	 * picks. Only what `ChosenNames::products()` names: a whole number above 0, so nothing typed and refused.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $slots   The slots document as the tab shows it.
	 * @param mixed $presets The presets document as the tab shows it.
	 * @return list<int>
	 */
	public static function ids( mixed $slots, mixed $presets ): array {
		$ids = array();
		foreach ( Cards::rows( $slots, 'slots' ) as $slot ) {
			$sources = is_array( $slot['sources'] ?? null ) ? $slot['sources'] : array();
			$listed  = is_array( $sources['products'] ?? null ) ? $sources['products'] : array();
			$ids     = array( ...$ids, ...array_values( $listed ), $slot['default'] ?? null );
		}
		foreach ( Cards::rows( $presets, 'presets' ) as $preset ) {
			$ids = array( ...$ids, ...array_values( is_array( $preset['picks'] ?? null ) ? $preset['picks'] : array() ) );
		}
		return array_values( array_unique( array_filter( $ids, static fn( mixed $id ): bool => is_int( $id ) && $id > 0 ) ) );
	}
}
