<?php
/**
 * The meta of builds' parts, read at once.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The meta of saved builds' parts, read in one query. A class of its own, as 1.6.0's `MyBuildsView::prime()` was
 * private, and a request that began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class BuildPartsMeta {

	/**
	 * Read the meta of the builds' parts and of the parts their kits name, with their products, in one query. Each
	 * row reads its slots' parts one slot at a time, so "Not offered in the builder" would otherwise ask a query a
	 * part (#116, D-351). The compare reads its builds through it too (S3-12).
	 *
	 * @since 1.7.0
	 *
	 * @param ProductMeta|null $meta   Reads meta in one query, or none where the page has none.
	 * @param list<SavedBuild> $builds The page's builds.
	 */
	public static function prime( ?ProductMeta $meta, array $builds ): void {
		if ( null === $meta ) {
			return;
		}
		$products = array();
		foreach ( $builds as $build ) {
			$products = array( ...$products, $build->kit, ...array_values( $build->picks ) );
		}
		$meta->primeWithParents( ...$products );
	}
}
