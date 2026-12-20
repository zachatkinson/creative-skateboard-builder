<?php
/**
 * The layer image a part's kept card holds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What `KeptLayers` reads of one part's object cache entry, from plain values, so it is mutated with the unit suite
 * while `KeptLayers` makes WordPress's calls (D-2141, D-3785).
 *
 * @since 1.12.0
 */
final class KeptCardLayer {

	/**
	 * The layer image a part's entry keeps in any price context, its own or its variable product's, 0 for none, while
	 * the entry's stamp is the part's; null where it keeps none: another stamp, no cards, or only cards an earlier
	 * release kept without one.
	 *
	 * @since 1.12.0
	 *
	 * @param mixed  $entry The part's entry as the cache holds it: its stamp and its cards by price context.
	 * @param string $stamp The part's stamp now (`PartPosts::stamp()`).
	 */
	public static function of( mixed $entry, string $stamp ): ?int {
		if ( ! is_array( $entry ) || ( $entry['stamp'] ?? null ) !== $stamp || ! is_array( $entry['cards'] ?? null ) ) {
			return null;
		}
		foreach ( $entry['cards'] as $card ) {
			if ( is_array( $card ) && is_int( $card['layer'] ?? null ) ) {
				return $card['layer'];
			}
		}
		return null;
	}
}
