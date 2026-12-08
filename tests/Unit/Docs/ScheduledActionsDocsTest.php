<?php
/**
 * PRIVACY.md has an Action Scheduler row for each job the plugin queues.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's UPD-11 (D-2444): PRIVACY.md had a row for each upkeep job but `cbuild_purge_graphics`,
 * which its narrative named alone. Each action in the API snapshot's `scheduled_actions` is named in a row of the
 * inventory whose store is Action Scheduler, so a job added later cannot leave the table behind.
 */
final class ScheduledActionsDocsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_privacy_has_an_action_scheduler_row_for_each_scheduled_action(): void {
		$snapshot = json_decode( (string) file_get_contents( self::ROOT . 'tests/Fixtures/api-surface.json' ), true );
		self::assertIsArray( $snapshot );
		self::assertIsArray( $snapshot['scheduled_actions'] );
		self::assertNotSame( array(), $snapshot['scheduled_actions'] );
		preg_match_all( '/^\| Action Scheduler \|[^\n]*$/m', (string) file_get_contents( self::ROOT . 'docs/PRIVACY.md' ), $rows );
		$table   = implode( "\n", $rows[0] );
		$missing = array();
		foreach ( $snapshot['scheduled_actions'] as $action ) {
			self::assertIsString( $action );
			if ( ! str_contains( $table, '`' . $action . '`' ) ) {
				$missing[] = $action;
			}
		}
		self::assertSame( array(), $missing );
	}
}
