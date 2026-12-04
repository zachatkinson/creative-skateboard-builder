<?php
/**
 * A finding with nothing to fix.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a finding is a size only the 3D view assumes, for Site Health and the Catalogue check alike (the cohesion
 * review's C-51). A class of its own, as 1.6.0's `CheckFinding` has no such method (D-1352).
 *
 * @since 1.7.0
 */
final class SceneOnly {

	/**
	 * Whether it is a size only the 3D view assumes: the part is still offered and drawn, so there is nothing to fix
	 * (D-485).
	 *
	 * @since 1.7.0
	 *
	 * @param CheckFinding $finding The finding.
	 */
	public static function is( CheckFinding $finding ): bool {
		return CatalogueCheck::ASSUMED === $finding->code && CatalogueCheck::SCENE_ASSUMED === ( $finding->values['note'] ?? '' );
	}
}
