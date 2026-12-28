<?php
/**
 * How many notes a check run found: its other findings, less the parts kept out on purpose.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one home of "a part kept out on purpose is no note" (the 1.11.0 release audit's ALL-K2-4), which chose the run's
 * result while the notice's count of notes still held the parts kept out, so a run with one note and two parts kept
 * out said it found three notes that keep no part out (the 1.14.0 rotation read's ROT-A-202). Both read it here. A
 * class of its own, as `FoundResult` shipped in 1.11.0 (D-1351).
 *
 * @since 1.14.0
 */
final class NoteCount {

	/**
	 * How many notes, from the lists the tab shows: each list's rows and how many more it holds, so a kept-out part the
	 * page does not list is still left out.
	 *
	 * @since 1.14.0
	 *
	 * @param int                                                $others How many of the findings are not things to fix.
	 * @param array<string, array{rows: list<mixed>, more: int}> $lists  Each list by `Findings`' names.
	 */
	public static function of( int $others, array $lists ): int {
		$out = $lists[ Findings::OUT ] ?? array(
			'rows' => array(),
			'more' => 0,
		);
		return $others - count( $out['rows'] ) - $out['more'];
	}
}
