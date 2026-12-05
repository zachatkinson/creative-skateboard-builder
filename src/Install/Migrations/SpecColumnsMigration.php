<?php
/**
 * The specs index without its source columns.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use CreativeBranding\SkateboardBuilder\Install\RetiredColumns;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use CreativeBranding\SkateboardBuilder\Support\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Drops the specs index's `source` and `source_ref` columns, the contract half of D-1344's expand and contract (Zach's
 * answer of 3 Dec): 1.7.0 stopped reading and writing them and gave each an empty default (`SpecSourcesMigration`), so
 * a 1.7.0 queue runner still at work after the update writes rows that name neither, before the drop and after. The
 * index is derived, so every row keeps its value and nothing is lost. A site installed on 1.8.0 never had them, and
 * the step finds nothing to do (L3-6, D-1955).
 *
 * @since 1.8.0
 */
final class SpecColumnsMigration implements Migration {

	/**
	 * The columns it drops.
	 *
	 * @since 1.8.0
	 */
	public const array COLUMNS = array( 'source', 'source_ref' );

	/**
	 * The key.
	 *
	 * @since 1.8.0
	 */
	public function key(): string {
		return 'schema_5';
	}

	/**
	 * Drop the columns, in one statement.
	 *
	 * @since 1.8.0
	 *
	 * @param Cursor $cursor Ignored: one statement.
	 * @throws PluginException When a column is still there afterwards, so the runner logs it and tries again.
	 */
	public function run( Cursor $cursor ): Cursor {
		unset( $cursor );
		$left = RetiredColumns::drop( Tables::specs(), ...self::COLUMNS );
		if ( array() !== $left ) {
			// The message goes to the migration's state in `cbuild_migrations`, never to a page; the log has the
			// exception's class and code alone (`MigrationRunner::failed()`, D-1111).
			throw new PluginException( esc_html( sprintf( 'The specs index still has %s.', implode( ', ', $left ) ) ) );
		}
		return Cursor::done();
	}
}
