<?php
/**
 * A DataViews table's mount, for the admin's templates.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starts a table's mount with the table's description; `Mount::close()` ends it (the cohesion review's C-46, D-1229).
 * Not on `Mount`, which a request that began on 1.6.0 can hold without it while it includes this release's template
 * (D-1351, D-1503).
 *
 * @since 1.7.0
 */
final class TableMount {

	/**
	 * A DataViews table's mount's start, with the table's description.
	 *
	 * @since 1.7.0 From `Table::open()` (1.5.0), by way of `Mount::table()`.
	 * @api Called by name from `templates/admin/check.php` and `templates/admin/import-list.php`, which the dead-code
	 *      detector does not read (D-1196, D-1194).
	 *
	 * @param Table $table The table.
	 */
	public static function open( Table $table ): string {
		return MountShell::open( 'cbuild-table', $table->id, $table->toArray(), '' );
	}
}
