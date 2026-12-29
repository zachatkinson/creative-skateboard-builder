<?php
/**
 * A kit as its product holds it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A kit loaded and read from its product, or null where there is no such product. `WooKits`' held kits and
 * `WooKitOffers::reading()` each wrote it (the 1.14.0 whole read's SRV-42); a class of its own, as both are earlier
 * releases' (D-1351).
 *
 * @since 1.14.0
 */
final class LoadedKit {

	/**
	 * The kit.
	 *
	 * @since 1.14.0
	 *
	 * @param Products        $products What loads the product.
	 * @param DocumentSchemas $schemas  What checks its documents.
	 * @param int             $id       The kit product's ID.
	 */
	public static function of( Products $products, DocumentSchemas $schemas, int $id ): ?Kit {
		$product = $products->load( $id )[ $id ] ?? null;
		return null === $product ? null : WooKitReading::of( $product, $schemas );
	}
}
