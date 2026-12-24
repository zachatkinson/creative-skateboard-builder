<?php
/**
 * Which of some products and variations are published.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\PartTypes;
use CreativeBranding\SkateboardBuilder\Support\Primed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Those of some products and variations that are published, a variation's product too: a pack's wheels as the
 * Mixed pack card and the import check them (`WooWheelPacks::wheelParts()`), and as the 3D view checks them on read
 * (`WpWheelPacks`, D-2010).
 *
 * @since 1.8.0
 */
final class PublishedParts {

	/**
	 * Those of these products and variations that are published, a variation's product too, in the order asked: their
	 * posts read in one query, none where they are read already, and the variations' products in one more.
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$parts The products' and variations' IDs.
	 * @return list<int>
	 */
	public static function of( int ...$parts ): array {
		$parts = array_values( array_filter( $parts, static fn( int $part ): bool => $part > 0 ) );
		Primed::posts( $parts, false, false );
		$parents = array();
		foreach ( $parts as $part ) {
			if ( 'product_variation' === get_post_type( $part ) ) {
				$parents[] = (int) wp_get_post_parent_id( $part );
			}
		}
		Primed::posts( array_values( array_filter( $parents, static fn( int $owner ): bool => $owner > 0 ) ), false, false );
		return array_values(
			array_filter(
				$parts,
				static function ( int $part ): bool {
					$type = get_post_type( $part );
					if ( 'publish' !== get_post_status( $part ) || ! in_array( $type, PartTypes::ALL, true ) ) {
						return false;
					}
					return 'product' === $type || 'publish' === get_post_status( (int) wp_get_post_parent_id( $part ) );
				}
			)
		);
	}
}
