<?php
/**
 * The Media Library's images by many file names at once.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Media Library's images by many file names at once, for the specs CSV's `layer_image` column (the 1.6.0 audit's
 * S2-4). An interface of its own, beside `PartLayers`, as 1.6.0's `PartLayers` has no such method, and a request that
 * began on 1.6.0 can hold that interface or its adapter (D-1352). `WooPartLayers` implements both.
 *
 * @since 1.7.0
 */
interface NamedLayers {

	/**
	 * The images with each of these names, as `PartLayers::named()` finds them, looked up together: a sheet of 2,000
	 * names asks a few queries, not one a name.
	 *
	 * @since 1.7.0
	 *
	 * @param string ...$files Files' names, without a folder.
	 * @return array<string, list<int>> By each name asked, its attachment IDs, lowest first.
	 */
	public function allNamed( string ...$files ): array;
}
