<?php
/**
 * The update's step that queues the upkeep jobs 1.6.0 had none of.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use CreativeBranding\SkateboardBuilder\Install\UpkeepOwed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An import left waiting by 1.6.0, which had no expiry job, is given one, so the sender's ID goes at its hour as
 * PRIVACY.md says (UPD-2, D-1768), and the parts table's daily purge is queued (S12-10, D-1773). No table changes.
 *
 * @since 1.7.0
 */
final class UpkeepMigration implements Migration {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param UpkeepOwed $owed What queues the jobs.
	 */
	public function __construct( private UpkeepOwed $owed ) {}

	/**
	 * The key.
	 *
	 * @since 1.7.0
	 */
	public function key(): string {
		return 'upkeep_1';
	}

	/**
	 * Queue the jobs, once.
	 *
	 * @since 1.7.0
	 *
	 * @param Cursor $cursor Where it got to; it runs whole.
	 */
	public function run( Cursor $cursor ): Cursor {
		$this->owed->ensure();
		unset( $cursor );
		return Cursor::done();
	}
}
