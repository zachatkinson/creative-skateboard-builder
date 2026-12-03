<?php
/**
 * The specs index without its source columns.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use CreativeBranding\SkateboardBuilder\Install\Schema;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use CreativeBranding\SkateboardBuilder\Support\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Drops the specs index's `source` and `source_ref` columns, which said where each value came from and what in that
 * source. Nothing has read them since the Catalogue check and the Part specs panel read the sources themselves, and
 * the index is derived, so every row keeps its value and nothing is lost (D-1344, with Zach's approval of 3 Dec). A
 * site installed on 1.7.0 or later never had them, and the step finds nothing to do.
 *
 * @since 1.7.0
 */
final class SpecSourcesMigration implements Migration {

	/**
	 * The columns it drops.
	 */
	public const COLUMNS = array( 'source', 'source_ref' );

	/**
	 * The key.
	 *
	 * @since 1.7.0
	 */
	public function key(): string {
		return 'schema_4';
	}

	/**
	 * Drop the columns, in one statement.
	 *
	 * @since 1.7.0
	 *
	 * @param Cursor $cursor Ignored: one statement.
	 * @throws PluginException When a column is still there afterwards, so the runner logs it and tries again.
	 */
	public function run( Cursor $cursor ): Cursor {
		unset( $cursor );
		$left = Schema::drop( Tables::specs(), ...self::COLUMNS );
		if ( array() !== $left ) {
			// The message goes to the log and the migration's state, never to a page.
			throw new PluginException( esc_html( sprintf( 'The specs index still has %s.', implode( ', ', $left ) ) ) );
		}
		return Cursor::done();
	}
}
