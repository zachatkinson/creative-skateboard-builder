<?php
/**
 * The upkeep jobs' group and names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Install\QueueGroups;
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): the lists uninstall and the update read, which only the integration suite read until
 * --with-uncovered.
 */
final class UpkeepTest extends TestCase {

	public function test_the_upkeep_runs_the_import_expiry_the_parts_refill_and_purge_and_the_graphics_purge(): void {
		self::assertSame( array( 'cbuild_import_expiry', 'cbuild_refill_parts', 'cbuild_purge_parts', 'cbuild_purge_graphics' ), Upkeep::jobs() );
	}

	public function test_uninstall_clears_the_plugins_queue_group_and_the_upkeeps(): void {
		// The print files' group too, from 1.10.0 (the release audit's UPD-6, D-2835).
		self::assertSame( array( Options::QUEUE_GROUP, 'creative-skateboard-builder-upkeep', 'creative-skateboard-builder-print' ), QueueGroups::all() );
	}
}
