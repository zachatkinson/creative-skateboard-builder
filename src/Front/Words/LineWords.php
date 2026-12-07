<?php
/**
 * `Words\LineWords`, kept at its 1.7.0 name.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\Words;

use CreativeBranding\SkateboardBuilder\Words\LineWords as Moved;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `Words\LineWords` at the name 1.7.0 gave it.
 *
 * @since 1.7.0
 *
 * @deprecated 1.8.0 Use `Words\LineWords` (SPEC-12, D-2001). It stays, each method asking the moved class,
 *             for 1.7.0's callers (`tests/Fixtures/previous-release/reaches.json`): a request that began on
 *             1.7.0 can still reach it while the files are replaced (D-208). 1.11.0 removes it.
 */
final class LineWords {

	/**
	 * `Words\LineWords::named()`.
	 *
	 * @since 1.7.0 From `Cart\BuildLine::named()`.
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param string $label The slot's label.
	 * @param string $name  The part's name, which may be a link.
	 */
	public static function named( string $label, string $name ): string {
		return Moved::named( $label, $name );
	}

	/**
	 * `Words\LineWords::assembly()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param 'unsaid'|'none'|'free'|'fee' $said What the kit's rule says of the build's assembly.
	 * @param string                       $fee  The fee, as HTML.
	 */
	public static function assembly( string $said, string $fee ): string {
		return Moved::assembly( $said, $fee );
	}

	/**
	 * `Words\LineWords::assemblyLine()`.
	 *
	 * @since 1.7.0
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param 'unsaid'|'none'|'free'|'fee' $said What the kit's rule says of the build's assembly.
	 * @param string                       $fee  The fee, as HTML.
	 */
	public static function assemblyLine( string $said, string $fee ): string {
		return Moved::assemblyLine( $said, $fee );
	}

	/**
	 * `Words\LineWords::assemblyText()`.
	 *
	 * @since 1.7.0 From `Front\BuilderView\SummaryView::assembly()`.
	 * @api 1.7.0's classes reach it (reaches.json, D-2001).
	 *
	 * @param 'unsaid'|'none'|'free'|'fee' $said What the kit's rule says of the build's assembly.
	 * @param string                       $fee  The fee, as text.
	 */
	public static function assemblyText( string $said, string $fee ): string {
		return Moved::assemblyText( $said, $fee );
	}
}
