<?php
/**
 * The IDs a stored list names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which values of a stored list count as IDs: whole numbers above zero, in order. `IdNames`' rule, which `NamedProducts`
 * and `NamedTerms` each wrote again (the 1.13.0 release audit's ADM-24, D-3899). A class of its own, as the three are
 * 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class PositiveIds {

	/**
	 * The values that are IDs, in order.
	 *
	 * @since 1.13.0
	 *
	 * @param array<mixed> $values The list.
	 * @return list<int>
	 */
	public static function of( array $values ): array {
		$ids = array();
		foreach ( $values as $value ) {
			if ( is_int( $value ) && $value > 0 ) {
				$ids[] = $value;
			}
		}
		return $ids;
	}
}
