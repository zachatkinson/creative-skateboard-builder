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
 * member (D-1351): the day's sweep asks whether its folder answers this too, to match a stored name to a record.
 *
 * @since 1.10.0
 */
interface GraphicStems {

	/**
	 * The stem a token's files are stored under from 1.10.0, or null where the site has no key.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function stem( string $token ): ?string;

	/**
	 * Whether the site's key is the one the folder's files were stored under: true where the folder keeps no mark yet,
	 * false where the key is missing or another (A4's lane audit, F2, D-2705).
	 *
	 * @since 1.10.0
	 */
	public function keyHolds(): bool;
}
