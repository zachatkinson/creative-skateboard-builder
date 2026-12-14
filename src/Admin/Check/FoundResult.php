<?php
/**
 * What a check run found, worked out from the lists the tab shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one home of "the notes are the other findings, less the parts kept out on purpose", which the screen and the
 * tab's template each wrote (the 1.11.0 release audit's ALL-K2-4); both ask it from the lists the template is given. The template's copy counted the kept-out rows
 * the page lists, which `Findings::listed()` cuts at the most a list shows, so past that a run of kept-out parts alone
 * was said to have notes. A class of its own, as a release adds no static method to a class the previous release
 * shipped (D-1351).
 *
 * @since 1.11.0
 */
final class FoundResult {

	/**
	 * What a run found, from the lists the tab shows: each list's rows and how many more it holds, so a kept-out
	 * part the page does not list still counts.
	 *
	 * @since 1.11.0
	 *
	 * @param int                                                $fixes  How many things to fix the run found.
	 * @param int                                                $others How many of its findings are not things to fix.
	 * @param array<string, array{rows: list<mixed>, more: int}> $lists  Each list by `Findings`' names.
	 * @return RunResult::FIXES|RunResult::NOTES|RunResult::NOTHING
	 */
	public static function of( int $fixes, int $others, array $lists ): string {
		$out = $lists[ Findings::OUT ] ?? array(
			'rows' => array(),
			'more' => 0,
		);
		// A part kept out on purpose is no note.
		return RunResult::of( $fixes, $others - count( $out['rows'] ) - $out['more'] );
	}
}
