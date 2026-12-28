<?php
/**
 * A part's own layer image, written.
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
 * The 1.14.0 audit's ADM-302: the Layer image field's save and the import each wrote the meta their own way, the same
 * way. D-2056 made the read one home (`PartSettings::layer()`); this is the write's. `LayerMeta` is 1.0.0's deprecated
 * reader, so the writer is a class of its own.
 *
 * @since 1.14.0
 */
final class LayerWrite {

	/**
	 * Keep the image as the part's own layer, or take the part's own away where none is given. The caller saves.
	 *
	 * @since 1.14.0
	 *
	 * @param WC_Product $product    The part.
	 * @param int        $attachment The image's attachment ID, or 0 for none.
	 */
	public static function put( WC_Product $product, int $attachment ): void {
		if ( $attachment > 0 ) {
			$product->update_meta_data( Options::META_LAYER, (string) $attachment );
			return;
		}
		$product->delete_meta_data( Options::META_LAYER );
	}
}
