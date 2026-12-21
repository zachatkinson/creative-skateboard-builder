<?php
/**
 * The byte-order mark an exported sheet starts with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The mark a written sheet starts with, so a spreadsheet reads the names' accents as UTF-8 and not another alphabet:
 * one place for the screen's download and `wp cbuild specs export`, so a file reads the same from either, and the
 * mark `SheetReader` takes off a sheet sent back (the 1.13.0 whole read's W6-4, D-3920). A new class, as `SpecExport`
 * shipped and may gain no static (D-1351).
 *
 * @since 1.13.0
 */
final class SheetMark {

	/**
	 * UTF-8's byte-order mark.
	 *
	 * @since 1.13.0
	 */
	public const string BOM = "\xEF\xBB\xBF";

	/**
	 * A sheet's text as it is written to a file: the mark, then the text.
	 *
	 * @since 1.13.0
	 *
	 * @param string $text The sheet's text.
	 */
	public static function on( string $text ): string {
		return self::BOM . $text;
	}
}
