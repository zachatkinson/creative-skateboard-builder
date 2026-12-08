<?php
/**
 * A maker's chart's name, whatever its case.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one rule a chart's name is matched by: in one case, with mbstring where the server has it, as WordPress does not
 * ask for it. The Spec tables screen keeps names unique by it, and a specs sheet, typed by hand, names a chart by it
 * (the 1.9.0 audit's ALL-A2-4, D-2376). A class of its own, as 1.8.0's `SpecTableEditor` and `SpecRow` ship without
 * it (D-1612).
 *
 * @since 1.9.0
 */
final class ChartNames {

	/**
	 * Whether two names are one chart's.
	 *
	 * @since 1.9.0
	 *
	 * @param string $one   A name.
	 * @param string $other Another.
	 */
	public static function same( string $one, string $other ): bool {
		return self::folded( $one ) === self::folded( $other );
	}

	/**
	 * A name in one case.
	 *
	 * @param string $name The name.
	 */
	private static function folded( string $name ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $name ) : strtolower( $name );
	}
}
