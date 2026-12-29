<?php
/**
 * The Builder page's tabs, by their names in its address.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4073): from 1.14.0 the page opens on its Overview, `admin.php?page=cbuild`, and Spec tables, its first tab
 * until then, moves to `tab=tables`. A class of its own, as `BuilderHooks`, a 1.13.0 class, takes no new constant
 * (D-1351); `BuilderHooks::TAB_IMPORT` and `TAB_CHECK` stay where they are.
 *
 * @since 1.14.0
 */
final class BuilderTabs {

	/**
	 * The Overview: the page's own address, with no tab.
	 *
	 * @since 1.14.0
	 */
	public const string OVERVIEW = '';

	/**
	 * Spec tables: `admin.php?page=cbuild&tab=tables`.
	 *
	 * @since 1.14.0
	 */
	public const string TABLES = 'tables';
}
