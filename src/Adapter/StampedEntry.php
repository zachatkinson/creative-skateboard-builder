<?php
/**
 * What a part's kept entry holds while its stamp is the part's.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's entry in the object cache holds its stamp and, under `<kind>s`, its cards or looks by price context. Each
 * is good while the stamp is the part's now. `StampedKeep` and `KeptCardLayer` each wrote the test (the 1.14.0 whole
 * read's SRV-38); a class of its own, as both are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class StampedEntry {

	/**
	 * What the entry holds of a kind, by price context, or none where its stamp is another or it holds none.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed         $entry The entry as the cache holds it.
	 * @param string        $stamp The part's stamp now (`PartPosts::stamp()`).
	 * @param 'card'|'look' $kind  What is kept.
	 * @return array<mixed>
	 */
	public static function held( mixed $entry, string $stamp, string $kind ): array {
		return is_array( $entry ) && ( $entry['stamp'] ?? null ) === $stamp && is_array( $entry[ $kind . 's' ] ?? null ) ? $entry[ $kind . 's' ] : array();
	}
}
