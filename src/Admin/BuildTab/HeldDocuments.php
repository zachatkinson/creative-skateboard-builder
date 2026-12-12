<?php
/**
 * A kit's documents on the product WooCommerce hands the Build tab.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Kit\StoredDocument;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Build tab shows the kit WooCommerce hands it and puts what it saves on that same product, which WooCommerce
 * then writes. Each document is the JSON text of an object in one of the product's meta keys; the domain decides
 * what reads as one and how one is written (the 1.6.0 audit's S2-18, D-1631).
 *
 * From 1.10.0 the settings are read and put with the shop's value for each switch that follows it, as every other
 * reader of the kit has them (ALL-A-1, D-2902).
 *
 * @since 1.7.0
 */
final class HeldDocuments {

	/**
	 * The documents by the name the kit's services know each by, null where one is not stored or does not read; the
	 * settings with the shop's values for the switches that follow it.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The kit.
	 * @return array<string, array<string, mixed>|null>
	 */
	public static function of( WC_Product $product ): array {
		$documents = array();
		foreach ( Options::kitDocumentNames() as $name => $key ) {
			$document           = StoredDocument::decode( $product->get_meta( $key, true ) );
			$documents[ $name ] = null === $document ? null : ShopChoice::followed( $name, $document );
		}
		return $documents;
	}

	/**
	 * Put a document on the product, to be stored when WooCommerce writes it, the settings with the shop's values for
	 * the switches that follow it. A name that is not a document's, or a document JSON cannot write, is left.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product           $product  The kit.
	 * @param string               $name     The document's name, a key of `Options::kitDocumentNames()`.
	 * @param array<string, mixed> $document The document.
	 */
	public static function put( WC_Product $product, string $name, array $document ): void {
		$key  = Options::kitDocumentNames()[ $name ] ?? null;
		$text = StoredDocument::encode( ShopChoice::followed( $name, $document ) );
		if ( null !== $key && null !== $text ) {
			$product->update_meta_data( $key, $text );
		}
	}
}
