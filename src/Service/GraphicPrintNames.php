<?php
/**
 * A graphic's print files, where the folder can list them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicPrints;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The print files made for a graphic's order lines, each named by its line too (A4's audit, F1, D-2685), so that the
 * graphic's removal and a record deleted by another path take them with it. 1.9.0's services hold the folder as
 * `GraphicFiles`, which gains no member (D-1351): they ask here, and the folder answers through `GraphicPrints` where it
 * does, as 1.10.0's does. A folder that doesn't, as 1.9.0's loaded in the request that updates the plugin, lists none,
 * and the day's sweep deletes them later, once their record is gone.
 *
 * @since 1.10.0
 */
final class GraphicPrintNames {

	/**
	 * The print files' names, or none where the folder can't list them.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicFiles $files The private folder.
	 * @param string       $token The graphic's token.
	 * @return list<string>
	 */
	public static function of( GraphicFiles $files, string $token ): array {
		return $files instanceof GraphicPrints ? self::listed( $files, $token ) : array();
	}

	/**
	 * The names, from a folder that lists them.
	 *
	 * @param GraphicPrints $prints The folder.
	 * @param string        $token  The graphic's token.
	 * @return list<string>
	 */
	private static function listed( GraphicPrints $prints, string $token ): array {
		return $prints->prints( $token );
	}
}
