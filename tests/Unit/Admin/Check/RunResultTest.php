<?php
/**
 * What a check run found, as the tab's notice says it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\Findings;
use CreativeBranding\SkateboardBuilder\Admin\Check\FoundResult;
use CreativeBranding\SkateboardBuilder\Admin\Check\RunResult;
use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's COH-12 (D-2057): the tab's template said what a run found from the lists it counted
 * itself. A run is said by its things to fix and its notes; a part kept out on purpose is no note, as
 * `CheckFindingsTest::test_parts_kept_out_are_said_in_a_list_of_their_own_with_a_link_to_their_box` holds on the tab.
 * The screen and the template ask `FoundResult` for that rule (the 1.11.0 release audit's ALL-K2-4).
 */
#[CoversClass( RunResult::class )]
#[CoversClass( FoundResult::class )]
final class RunResultTest extends TestCase {

	public function test_a_run_is_said_by_its_things_to_fix_and_its_notes(): void {
		self::assertSame( RunResult::NOTHING, RunResult::of( 0, 0 ) );
		self::assertSame( RunResult::NOTES, RunResult::of( 0, 1 ) );
		self::assertSame( RunResult::FIXES, RunResult::of( 1, 0 ) );
		self::assertSame( RunResult::FIXES, RunResult::of( 3, 2 ) );
	}

	public function test_a_part_kept_out_on_purpose_is_no_note(): void {
		self::assertSame( RunResult::NOTHING, self::said( array( new CheckFinding( CatalogueCheck::NOT_OFFERED, 5 ) ) ) );
		self::assertSame( RunResult::NOTES, self::said( array( new CheckFinding( CatalogueCheck::NOT_OFFERED, 5 ), new CheckFinding( CatalogueCheck::LAYER_MISSING, 6, 1, 'deck' ) ) ) );
		self::assertSame( RunResult::FIXES, self::said( array( new CheckFinding( CatalogueCheck::NOT_OFFERED, 5 ), new CheckFinding( CatalogueCheck::SPEC_MISSING, 7, 1, 'deck' ) ) ) );
	}

	/**
	 * The template's lists hold as many rows as the page shows; the kept-out parts past them are still no notes.
	 */
	public function test_the_lists_shown_say_what_the_findings_say_past_the_most_a_list_shows(): void {
		$out   = array_map( static fn( int $part ): CheckFinding => new CheckFinding( CatalogueCheck::NOT_OFFERED, $part ), range( 1, CheckScreen::SHOWN + 2 ) );
		$found = Findings::of( $out );
		$lists = $found->listed( static fn( array $findings ): array => array_map( static fn( CheckFinding $finding ): int => $finding->part, $findings ), CheckScreen::SHOWN );
		self::assertSame( 2, $lists[ Findings::OUT ]['more'] );
		self::assertSame( RunResult::NOTHING, FoundResult::of( count( $found->fixes ), $found->others(), $lists ) );
		self::assertSame( RunResult::NOTES, FoundResult::of( 0, $found->others() + 1, $lists ), 'a note beside them' );
		self::assertSame( RunResult::NOTHING, FoundResult::of( 0, 0, array() ), 'no lists' );
		self::assertSame( RunResult::NOTES, FoundResult::of( 0, 1, array() ), 'no lists: a note is a note, with none kept out' );
	}

	/**
	 * What a run of these findings found, as the screen asks it.
	 *
	 * @param list<CheckFinding> $findings The run's findings.
	 */
	private static function said( array $findings ): string {
		$found = Findings::of( $findings );
		return FoundResult::of( count( $found->fixes ), $found->others(), $found->listed( static fn( array $listed ): array => $listed, CheckScreen::SHOWN ) );
	}
}
