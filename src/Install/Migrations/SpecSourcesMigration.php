<?php
/**
 * The specs index's source columns, unused.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives the specs index's `source` column an empty default, as `source_ref` has, so a row 1.7.0 writes names neither.
 * Nothing has read them since the Catalogue check and the Part specs panel read the sources themselves. They stay, so
 * a 1.6.0 queue runner still at work after the update writes rows the table takes (D-378); 1.8.0 drops them, expand
 * and contract (D-1344, Zach's answer of 3 Dec). dbDelta() sets the default and leaves every row as it is.
 *
 * @since 1.7.0
 */
final class SpecSourcesMigration implements Migration {

	/**
	 * The key.
	 *
	 * @since 1.7.0
	 */
	public function key(): string {
		return 'schema_4';
	}

	/**
	 * Run the schema again: dbDelta() sets the default and leaves the rest.
	 *
	 * @since 1.7.0
	 *
	 * @param Cursor $cursor Where it got to; the schema runs whole.
	 */
	public function run( Cursor $cursor ): Cursor {
		return ( new SchemaMigration() )->run( $cursor );
	}
}
