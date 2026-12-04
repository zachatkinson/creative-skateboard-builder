<?php
/**
 * A kit product's kit, read from its documents.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Support\Options;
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
		$documents = $product->documents();
		foreach ( Options::kitDocumentNames() as $name => $key ) {
			// A kit saved before 0.7.0 has no picture document, and is drawn as it always was (D-192); one saved before
			// 1.0.0 has no layout, and is laid out with the defaults (D-255); one saved before 1.2.0 has no settings, and
			// has the defaults too (D-354).
			$optional = in_array( $key, array( Options::META_KIT_PICTURE, Options::META_KIT_LAYOUT, Options::META_KIT_SETTINGS ), true );
			if ( ( ! $optional || null !== $documents[ $key ] ) && null !== $schemas->refusal( $name, $documents[ $key ] ) ) {
				return null;
			}
		}
		try {
			return Kit::fromDocuments(
				$documents[ Options::META_KIT_SLOTS ],
				$documents[ Options::META_KIT_RULES ],
				$documents[ Options::META_KIT_PRESETS ],
				$documents[ Options::META_KIT_ASSEMBLY ],
				$documents[ Options::META_KIT_PICTURE ],
				$documents[ Options::META_KIT_LAYOUT ],
				$documents[ Options::META_KIT_SETTINGS ]
			);
		} catch ( InvalidDocument ) {
			return null;
		}
	}
}
