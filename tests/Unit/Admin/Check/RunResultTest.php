<?php
/**
 * What a check run found, as the tab's notice says it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\Findings;
use CreativeBranding\SkateboardBuilder\Admin\Check\RunResult;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's COH-12 (D-2057): the tab's template said what a run found from the lists it counted
 * itself. A run is said by its things to fix and its notes; a part kept out on purpose is no note, as
 * `CheckFindingsTest::test_parts_kept_out_are_said_in_a_list_of_their_own_with_a_link_to_their_box` holds on the tab.
 */
final class RunResultTest extends TestCase {

	public function test_a_run_is_said_by_its_things_to_fix_and_its_notes(): void {
		self::assertSame( RunResult::NOTHING, RunResult::of( 0, 0 ) );
		self::assertSame( RunResult::NOTES, RunResult::of( 0, 1 ) );
		self::assertSame( RunResult::FIXES, RunResult::of( 1, 0 ) );
		self::assertSame( RunResult::FIXES, RunResult::of( 3, 2 ) );
		$out = Findings::of( array( new CheckFinding( CatalogueCheck::NOT_OFFERED, 5 ) ) );
		self::assertSame( RunResult::NOTHING, RunResult::of( count( $out->fixes ), $out->others() - count( $out->out ) ), 'a part kept out on purpose is no note' );
	}
}
