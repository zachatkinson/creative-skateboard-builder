<?php
/**
 * The update's step that queues a waiting import's expiry.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use CreativeBranding\SkateboardBuilder\Install\ImportExpiryOwed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An import left waiting by 1.6.0, which had no expiry job, is given one, so the sender's ID goes at its hour as
 * PRIVACY.md says (UPD-2, D-1768). No table changes.
 *
 * @since 1.7.0
 */
final class ImportExpiryMigration implements Migration {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param ImportExpiryOwed $owed What queues the expiry.
	 */
	public function __construct( private ImportExpiryOwed $owed ) {}

	/**
	 * The key.
	 *
	 * @since 1.7.0
	 */
	public function key(): string {
		return 'import_expiry_1';
	}

	/**
	 * Queue the expiry, once.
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
