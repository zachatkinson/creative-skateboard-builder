<?php
/**
 * Port: a graphic's print files in the private folder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The print files made for a graphic's order lines, each named by its line as well as the graphic's token (A4's audit,
 * F1, D-2685), so they are found by the token rather than listed. The graphics' folder answers it beside
 * `GraphicFiles`, which 1.9.0 shipped and which gains no member (D-1351): a 1.9.0 service asks whether its folder
 * answers this too.
 *
 * @since 1.10.0
 */
interface GraphicPrints {

	/**
	 * The names of a graphic's print files in the folder, one a line it was made for, in no order.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @return list<string>
	 */
	public function prints( string $token ): array;
}
