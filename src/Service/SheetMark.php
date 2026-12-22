<?php
/**
 * The byte-order mark a specs sheet is written with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A specs sheet is written with UTF-8's byte-order mark first, as without it a spreadsheet misreads accents, and read
 * with it taken off. One home, which the reader and the writers ask (the whole service read's W2-11, D-3928). A class of
 * its own, beside `SpecExport`, an earlier release's (D-1351).
 *
 * @since 1.13.0
 */
final class SheetMark {

	/**
	 * The mark.
	 *
	 * @since 1.13.0
	 */
	public const string MARK = "\xEF\xBB\xBF";

	/**
	 * The sheet's text with the mark first, as a spreadsheet reads it.
	 *
	 * @since 1.13.0
	 *
	 * @param string $text The sheet's text.
	 */
	public static function marked( string $text ): string {
		return self::MARK . $text;
	}

	/**
	 * The sheet's text without the mark, where it has one.
	 *
	 * @since 1.13.0
	 *
	 * @param string $text The sheet's text, as read.
	 */
	public static function strip( string $text ): string {
		return str_starts_with( $text, self::MARK ) ? substr( $text, strlen( self::MARK ) ) : $text;
	}
}
