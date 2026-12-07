<?php
/**
 * A kit product's kit, read from its documents.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a kit product's documents into its kit, each checked against its schema (D-099, S4-5).
 *
 * @since 1.7.0
 */
final class WooKitReading {
	/**
	 * A kit product's kit, or null when it is no kit, a document is refused by its schema, or they disagree.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product      $product A product.
	 * @param DocumentSchemas $schemas The documents' schemas.
	 */
	public static function of( WC_Product $product, DocumentSchemas $schemas ): ?Kit {
		if ( ! $product instanceof KitProduct ) {
			return null;
		}
		return KitFromDocuments::of( $product->documents(), $schemas );
	}
}
