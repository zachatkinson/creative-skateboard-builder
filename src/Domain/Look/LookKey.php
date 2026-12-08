<?php
/**
 * What makes two parts one look.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Look;

/**
 * Two parts are one look when they share their product, their photo and their layer image: the shelf groups them
 * (`Looks::of()`), and the Catalogue check names the parts that share one (the 1.9.0 release audit's COH-A6, D-2336).
 * A class of its own, as `Look` and `Looks` shipped in 1.8.0 take no new static method (D-1612).
 *
 * @since 1.9.0
 */
final class LookKey {

	/**
	 * The key two parts of one look share.
	 *
	 * @since 1.9.0
	 *
	 * @param int $product The part's product.
	 * @param int $photo   Its photo's attachment, 0 for none.
	 * @param int $layer   Its layer image's attachment, 0 for none.
	 */
	public static function of( int $product, int $photo, int $layer ): string {
		return $product . ':' . $photo . ':' . $layer;
	}
}
