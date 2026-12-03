<?php
/**
 * A kit's documents as its product holds them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\StoredDocument;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of a kit's documents is JSON text in one of the product's meta keys, read and written here through the
 * product's CRUD for the kit's own class and the kits' adapter; the domain decides what reads as a document (the
 * 1.6.0 audit's S2-18, D-1631). `Support\StoredKit` did it until 1.7.0 and stays for 1.6.0's callers.
 *
 * @since 1.7.0
 */
final class KitDocuments {

	/**
	 * One document, decoded, or null where there is none, the key is not a kit's, or what is stored is not a JSON
	 * object.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The kit.
	 * @param string     $key     The document's meta key.
	 * @return array<string, mixed>|null
	 */
	public static function read( WC_Product $product, string $key ): ?array {
		return in_array( $key, Options::kitDocuments(), true ) ? StoredDocument::decode( $product->get_meta( $key, true ) ) : null;
	}

	/**
	 * Put a document on the product, to be stored when the product is saved. A key that is not a kit's is left.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product           $product  The kit.
	 * @param string               $key      The document's meta key.
	 * @param array<string, mixed> $document The document.
	 */
	public static function write( WC_Product $product, string $key, array $document ): void {
		if ( ! in_array( $key, Options::kitDocuments(), true ) ) {
			return;
		}
		$text = StoredDocument::encode( $document );
		if ( null !== $text ) {
			$product->update_meta_data( $key, $text );
		}
	}
}
