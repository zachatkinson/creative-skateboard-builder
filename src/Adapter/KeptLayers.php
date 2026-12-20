<?php
/**
 * The layer images the parts' kept cards hold.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each part's layer image, its own or its variable product's, as its card keeps it (`WooPartCards`), where the object
 * cache holds the card while the part's stamp holds. The deck step's boards read their decks' layer images here, from
 * the cards the same request has just kept, where they built a product a deck again to read one (D-3785).
 *
 * The layer image is the same in every price context, so a card kept in any of them gives it. Nothing is read from the
 * parts table or the shop, and nothing is kept: a part with no card held is left out, for its reader to read as before.
 *
 * @since 1.12.0
 */
final class KeptLayers {

	/**
	 * These parts' layer images, 0 for a part drawn with none, by ID, for the parts whose cards the object cache holds:
	 * one read of the cache for them all.
	 *
	 * @since 1.12.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return array<int, int>
	 */
	public function of( int ...$parts ): array {
		$stamps = array_map( PartPosts::stamp( ... ), PartPosts::of( array_values( $parts ) ) );
		if ( array() === $stamps ) {
			return array();
		}
		$entries = wp_cache_get_multiple( array_map( static fn( int $part ): string => KeptByStamp::key( 'card', $part ), array_keys( $stamps ) ), Options::CACHE_GROUP );
		$layers  = array();
		foreach ( $stamps as $part => $stamp ) {
			$layer = self::layer( $entries[ KeptByStamp::key( 'card', $part ) ] ?? null, $stamp );
			if ( null !== $layer ) {
				$layers[ $part ] = $layer;
			}
		}
		return $layers;
	}

	/**
	 * The layer image a part's cache entry keeps in any price context, while the entry's stamp is the part's.
	 *
	 * @param mixed  $entry The part's entry, as the cache holds it: its stamp and its cards by price context.
	 * @param string $stamp The part's stamp now.
	 */
	private static function layer( mixed $entry, string $stamp ): ?int {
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
