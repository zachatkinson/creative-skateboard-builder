<?php
/**
 * What a check run found, as the tab's notice says it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Things to fix, notes alone, or nothing: said from the run's things to fix and its notes, where the tab's template
 * counted the lists itself (the 1.8.0 release audit's COH-12, D-2057). A part the shop keeps out on purpose is no
 * note: a run that found only those found nothing, above their list. A class of its own, as a release adds no
 * constant or static method to a class the previous release shipped (D-1351).
 *
 * @since 1.8.0
 */
final class RunResult {

	/**
	 * A run that found things to fix.
	 *
	 * @since 1.8.0
	 */
	public const string FIXES = 'fixes';

	/**
	 * A run that found notes alone, such as a part with no layer image, and nothing that keeps a part out.
	 *
	 * @since 1.8.0
	 */
	public const string NOTES = 'notes';

	/**
	 * A run that found nothing at all.
	 *
	 * @since 1.8.0
	 */
	public const string NOTHING = 'nothing';

	/**
	 * What a run found.
	 *
	 * @since 1.8.0
	 *
	 * @param int $fixes  How many things to fix it found.
	 * @param int $notes How many of its findings are notes: neither things to fix nor parts kept out on purpose.
	 * @return self::FIXES|self::NOTES|self::NOTHING
	 */
	public static function of( int $fixes, int $notes ): string {
		if ( $fixes > 0 ) {
			return self::FIXES;
		}
		return $notes > 0 ? self::NOTES : self::NOTHING;
	}
}
