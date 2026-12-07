<?php
/**
 * A kit read from its documents, each checked against its schema.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooKitReading's rule (D-099, S4-5): each document its schema accepts, the picture, the layout and the settings only
 * where the kit has them, and a kit only where the documents agree. WooKitReading reads the documents through the
 * product's CRUD, so the rule is unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, part of `WooKitReading::of()`.
 */
final class KitFromDocuments {

	/**
	 * The kit, or null when a document is refused by its schema or they disagree.
	 *
	 * @since 1.9.0
	 *
	 * @param array<string, array<string, mixed>|null> $documents The kit's documents, each by its meta key, null where it has
	 *                                                            none, as KitProduct::documents() gives them.
	 * @param DocumentSchemas                          $schemas   The documents' schemas.
	 */
	public static function of( array $documents, DocumentSchemas $schemas ): ?Kit {
		foreach ( Options::kitDocumentNames() as $name => $key ) {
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
