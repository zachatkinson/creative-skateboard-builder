<?php
/**
 * Port: the build a customer saved last.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one build the deck step's question asks for (`Front\RememberedWidth`), read alone: `SavedBuildStore::of()` reads
 * up to a hundred builds, each with its picks' document, for the first of them (the release audit's ALL-D-4, D-3026).
 * A port of its own, as `SavedBuildStore`, which 1.9.0 shipped, gains no method (D-1351).
 *
 * @since 1.10.0
 */
interface LastSavedBuild {

	/**
	 * The customer's build saved last, or null where they have none.
	 *
	 * @since 1.10.0
	 *
	 * @param int $user The customer's user ID.
	 */
	public function last( int $user ): ?SavedBuild;
}
