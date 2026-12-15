<?php
/**
 * The terms the Build tab names, read together.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every term the Slots card will name, for the tab to read in one go before it draws. A slot's categories, brands and
 * each attribute's values are often one term each, which `Cards::terms()` read alone: a query a term, growing with the
 * slots (the 1.11.0 audit's ALL-A-6, D-3313). A class of its own, as `NamedProducts` is, `Cards` being 1.9.0's
 * (D-1351).
 *
 * @since 1.11.0
 */
final class NamedTerms {

	/**
	 * The terms the slots document names, each once: each slot's categories, brands and attribute values. Only what
	 * `ChosenNames::terms()` names: a whole number above 0, so nothing typed and refused.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $slots The slots document as the tab shows it.
	 * @return list<int>
	 */
	public static function ids( mixed $slots ): array {
		$ids = array();
		foreach ( Cards::rows( $slots, 'slots' ) as $slot ) {
			foreach ( self::lists( is_array( $slot['sources'] ?? null ) ? $slot['sources'] : array() ) as $list ) {
				$ids = array( ...$ids, ...array_values( is_array( $list ) ? $list : array() ) );
			}
		}
		return array_values( array_unique( array_filter( $ids, static fn( mixed $id ): bool => is_int( $id ) && $id > 0 ) ) );
	}

	/**
	 * A slot's lists of terms: its categories, its brands and each attribute's values, as stored.
	 *
	 * @param array<mixed> $sources The slot's sources.
	 * @return list<mixed>
	 */
	private static function lists( array $sources ): array {
		$lists = array( $sources['categories'] ?? null, $sources['brands'] ?? null );
		foreach ( is_array( $sources['attributes'] ?? null ) ? $sources['attributes'] : array() as $attribute ) {
			$lists[] = is_array( $attribute ) ? ( $attribute['terms'] ?? null ) : null;
		}
		return $lists;
	}
}
