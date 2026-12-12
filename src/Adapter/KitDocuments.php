<?php
/**
 * A kit's documents as its product holds them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Domain\Kit\StoredDocument;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of a kit's documents is JSON text in one of the product's meta keys, read and written here through the
 * product's CRUD for the kit's own class and the kits' adapter; the domain decides what reads as a document (the
 * 1.6.0 audit's S2-18, D-1631). `Support\StoredKit` did it until 1.7.0 and stays only while 1.9.0's
 * container lists it (D-2584).
 *
 * From 1.10.0 the settings document's switches that follow the shop read the shop's defaults, and are written with
 * them, so every reader of a kit, and 1.9.0 after a rollback, reads what the shop set (D-2492).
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
		$document = in_array( $key, Options::kitDocuments(), true ) ? StoredDocument::decode( $product->get_meta( $key, true ) ) : null;
		return null === $document ? null : self::followed( $key, $document );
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
		$text = StoredDocument::encode( self::followed( $key, $document ) );
		if ( null !== $text ) {
			$product->update_meta_data( $key, $text );
		}
	}

	/**
	 * A document with the shop's defaults in place for each switch it says follows the shop, where it is the settings
	 * (1.10.0, D-2492); any other as it is.
	 *
	 * @param string               $key      The document's meta key.
	 * @param array<string, mixed> $document The document.
	 * @return array<string, mixed>
	 */
	private static function followed( string $key, array $document ): array {
		return Options::META_KIT_SETTINGS === $key ? ShopSwitches::read( get_option( Options::SETTINGS, array() ) )->applied( $document ) : $document;
	}
}
