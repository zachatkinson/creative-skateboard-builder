<?php
/**
 * A kit's documents as its product holds them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of a kit's documents is JSON text in one of the product's meta keys. The kit's own class and the Build
 * tab both read and write them here, through the product's CRUD, so there is one way a document is stored.
 *
 * @since 0.4.0
 *
 * @deprecated 1.7.0 Read through `Adapter\KitDocuments` and `Domain\Kit\StoredDocument` (the 1.6.0 audit's S2-18, D-1631). It stays,
 *             unchanged, while the previous release's container can build it: 1.9.0's `services.json` lists it,
 *             though no 1.9.0 code calls it (`PreviousContainerTest`, D-1631, D-1838), and it has no moved class whose
 *             members match to alias (D-2581). It goes in 1.15.0 if 1.14.0's list no longer names it (D-3686).
 */
final class StoredKit {

	/**
	 * One document, decoded, or null where there is none, the key is not a kit's, or what is stored is not a JSON
	 * object.
	 *
	 * @since 0.4.0
	 * @api 1.13.0's container lists it (`services.json`, PreviousContainerTest, D-1271); 1.6.0's classes reached it (D-1631).
	 *
	 * @param WC_Product $product The kit.
	 * @param string     $key     The document's meta key.
	 * @return array<string, mixed>|null
	 */
	public static function read( WC_Product $product, string $key ): ?array {
		if ( ! in_array( $key, Options::kitDocuments(), true ) ) {
			return null;
		}
		$stored  = $product->get_meta( $key, true );
		$decoded = is_string( $stored ) ? json_decode( $stored, true ) : null;
		if ( ! is_array( $decoded ) || array_is_list( $decoded ) ) {
			return null;
		}
		/** @var array<string, mixed> $decoded */
		return $decoded;
	}

	/**
	 * The documents by the name the kit's services know each by.
	 *
	 * @since 0.4.0
	 * @api 1.13.0's container lists it (`services.json`, PreviousContainerTest, D-1271); 1.6.0's classes reached it (D-1631).
	 *
	 * @param WC_Product $product The kit.
	 * @return array<string, array<string, mixed>|null>
	 */
	public static function named( WC_Product $product ): array {
		$documents = array();
		foreach ( Options::kitDocumentNames() as $name => $key ) {
			$documents[ $name ] = self::read( $product, $key );
		}
		return $documents;
	}

	/**
	 * Put a document on the product, to be stored when the product is saved. A key that is not a kit's is left.
	 *
	 * @since 0.4.0
	 * @api 1.13.0's container lists it (`services.json`, PreviousContainerTest, D-1271); 1.6.0's classes reached it (D-1631).
	 *
	 * @param WC_Product           $product  The kit.
	 * @param string               $key      The document's meta key.
	 * @param array<string, mixed> $document The document.
	 */
	public static function write( WC_Product $product, string $key, array $document ): void {
		if ( ! in_array( $key, Options::kitDocuments(), true ) ) {
			return;
		}
		$text = wp_json_encode( $document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false !== $text ) {
			$product->update_meta_data( $key, $text );
		}
	}
}
