<?php
/**
 * Port: the keyed names graphics' files are stored under.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From 1.10.0 a graphic's files are stored under a stem keyed by a secret of the site's, not its token (A4's audit,
 * Routes F7, D-2700). The graphics' folder answers it beside `GraphicFiles`, which 1.9.0 shipped and which gains no
 * member (D-1351): the day's sweep and Site Health ask it whether the site's key is the one the files were stored
 * under (D-2705).
 *
 * @since 1.10.0
 */
interface GraphicStems {

	/**
	 * Whether the site's key is the one the folder's files were stored under: true where the folder keeps no mark yet,
	 * false where the key is missing or another (A4's lane audit, F2, D-2705).
	 *
	 * @since 1.10.0
	 */
	public function keyHolds(): bool;

	/**
	 * A graphic's files named by its token, as before 1.10.0, renamed to its stem, and the stem, or null where the site
	 * has no key or the key is not the folder's: an order takes the graphic (A4's lane audit, F5, D-2707). A file whose
	 * stem name is taken keeps its name.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function keyed( string $token ): ?string;
}
