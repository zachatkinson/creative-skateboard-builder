<?php
/**
 * What the Catalogue check found that the owner has to fix.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one rule for what the owner has to fix, which the Catalogue check's count, Site Health and WP-CLI's exit share
 * (the 1.6.0 audit's S3-4, D-1168). Not on `Health`, which a request that began on 1.6.0 can hold without it (D-1351).
 *
 * @since 1.7.0
 */
final class ThingsToFix {

	/**
	 * What the Catalogue check found that the owner has to fix: the one rule the Catalogue check's count, Site Health
	 * and WP-CLI's exit share (the 1.6.0 audit's S3-4, D-1168). Background work that failed is a thing to fix: the
	 * check lists it with the way to start it again. Left out: parts with no layer image, which stay in the builder
	 * with their photo drawn (D-211); a size only the 3D view assumes (D-485); variations that share a card, which is
	 * what the builder does (D-281); a part the shop keeps out, which is what it chose (#116); and a mixed pack
	 * whose faces fall back, or a wheel whose photo gives no face, which is offered and drawn with plain faces (D-1903,
	 * D-2197).
	 *
	 * @since 1.7.0
	 *
	 * @param list<CheckFinding> $found The check's findings.
	 * @return list<CheckFinding>
	 */
	public static function among( array $found ): array {
		return array_values(
			array_filter(
				$found,
				static fn( CheckFinding $finding ): bool => ! in_array( $finding->code, array( CatalogueCheck::LAYER_MISSING, CatalogueCheck::LOOK_SHARED, CatalogueCheck::NOT_OFFERED, PackFaces::FALLS_BACK, WheelFaceFindings::REFUSED ), true )
					&& ! SceneOnly::is( $finding )
			)
		);
	}
}
