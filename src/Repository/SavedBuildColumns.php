<?php
/**
 * The saved builds' columns.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The columns `SavedBuildRepository` reads and inserts, named once: every column of `{prefix}cbuild_builds` but its
 * own ID, in the table's order. A class of its own, since 1.6.0 shipped the repository and a request begun on 1.6.0
 * may hold its class without a new constant (the 1.6.0 audit's S2-13; D-1351, D-1821).
 *
 * @since 1.7.0
 */
final class SavedBuildColumns {

	/**
	 * The columns, as a statement lists them.
	 *
	 * @since 1.7.0
	 */
	public const string LIST = 'uuid, user_id, kit_id, picks, assembly, name, created_at, updated_at';
}
