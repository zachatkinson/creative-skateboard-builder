<?php
/**
 * Port: every graphic record's token.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A stored name keyed by the site's secret can't be turned back into its token, so each record keeps its stem, and the
 * day's sweep asks which of the names it found are a record's (A4's audit, Routes F7, D-2700; the lane audit's F4,
 * D-2706). The records answer it beside `GraphicStore`, which 1.9.0 shipped and which gains no member (D-1351).
 *
 * @since 1.10.0
 */
interface GraphicRecordNames {

	/**
	 * Of the stems given, those a graphic's record keeps, readable or not, in one query however many records there are.
	 *
	 * @since 1.10.0
	 *
	 * @param list<string> $stems The stems.
	 * @return list<string>
	 */
	public function stemmed( array $stems ): array;

	/**
	 * Keep a graphic's stem on its record, before an order renames its files to it (D-2707): whether the record keeps it,
	 * read back, so a file is renamed only to a stem a record names (D-2714).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param string $stem  The stem its files are to be stored under.
	 */
	public function keep( string $token, string $stem ): bool;
}
