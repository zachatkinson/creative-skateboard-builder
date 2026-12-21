<?php
/**
 * The Builder page's address.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Builder page's address, a tab of it and the arguments after, built once for the tabs' list and each tab's
 * `url()`, which built it four times (the 1.13.0 release audit's ADM-11, D-3898). A class of its own, as `BuilderHooks`
 * is 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class BuilderPage {

	/**
	 * The page's address: its tab, '' for Spec tables, then the arguments given.
	 *
	 * @since 1.13.0
	 *
	 * @param string                    $tab  The tab, one of `BuilderHooks`' `TAB_*`, or '' for Spec tables.
	 * @param array<string, int|string> $args Query arguments after it.
	 */
	public static function url( string $tab = '', array $args = array() ): string {
		$page = array( 'page' => BuilderHooks::PAGE );
		if ( '' !== $tab ) {
			$page['tab'] = $tab;
		}
		return add_query_arg( array_merge( $page, $args ), admin_url( 'admin.php' ) );
	}
}
