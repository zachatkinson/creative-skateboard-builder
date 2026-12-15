<?php
/**
 * The names a list of IDs holds, from plain values.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rule `ChosenNames` reads names by: which IDs count, when they are read together, and what one that is gone shows.
 * It takes the reading as callables, so it is mutated with a unit test of its own, and `ChosenNames`, which hands it
 * WordPress's and WooCommerce's reads, is left out of Infection with `Cards`, which held both (D-2141, D-3647).
 *
 * @since 1.11.0
 */
final class IdNames {

	/**
	 * The names a list of IDs holds, by ID: the IDs that are whole and above 0, read together where there are several,
	 * so a slot's long list asks no query an ID (the M9 audit's minor 11), and one that is gone shown by its number (the
	 * 1.11.0 release audit's D-7, D-3566).
	 *
	 * @since 1.11.0
	 *
	 * @param mixed                        $ids   The IDs.
	 * @param callable(list<int>): void    $prime Reads them together.
	 * @param callable(int): (string|null) $name  One's name, or null where it is gone.
	 * @return array<int, string>
	 */
	public static function of( mixed $ids, callable $prime, callable $name ): array {
		$names = array();
		$ids   = is_array( $ids ) ? array_values( array_filter( $ids, static fn( mixed $id ): bool => is_int( $id ) && $id > 0 ) ) : array();
		if ( count( $ids ) > 1 ) {
			$prime( $ids );
		}
		foreach ( $ids as $id ) {
			$names[ $id ] = $name( $id ) ?? '#' . $id;
		}
		return $names;
	}
}
