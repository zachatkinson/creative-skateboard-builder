<?php
/**
 * Which stored names are a record's stem.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicRecordNames;
use CreativeBranding\SkateboardBuilder\Port\GraphicStems;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From 1.10.0 a graphic's files are stored under its token's stem, keyed by the site's secret (A4's audit, Routes F7,
 * D-2700), which can't be turned back into the token. So the day's sweep, before it deletes a file no record names by
 * token, asks here whether its name is a record's stem: the records' tokens are read a page at a time, and each one's
 * stem made, until every name is found or the records end. 1.9.0's services hold the records and the folder by ports
 * that gain no member (D-1351); where either can't answer, as 1.9.0's loaded in the request that updates the plugin,
 * or the site has no key, no name can be said to be no record's, and every one is kept.
 *
 * @since 1.10.0
 */
final class GraphicStemsFound {

	/**
	 * Of the names' 32-digit prefixes that no record has as its token, those that are a record's stem, asked of the
	 * records in one query (D-2706). Every prefix is kept where the records can't say, as 1.9.0's loaded in the request
	 * that updates the plugin (D-1351).
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore $store    The records.
	 * @param list<string> $prefixes The names' prefixes.
	 * @return list<string>
	 */
	public static function of( GraphicStore $store, array $prefixes ): array {
		if ( array() === $prefixes ) {
			return array();
		}
		return $store instanceof GraphicRecordNames ? self::stemmed( $store, $prefixes ) : $prefixes;
	}

	/**
	 * Asked through the port that has it (D-1351).
	 *
	 * @param GraphicRecordNames $records  The records.
	 * @param list<string>       $prefixes The names' prefixes.
	 * @return list<string>
	 */
	private static function stemmed( GraphicRecordNames $records, array $prefixes ): array {
		return $records->stemmed( $prefixes );
	}

	/**
	 * Whether the site's key is the one the folder's files were stored under: true where the folder can't tell, as a
	 * port of 1.9.0's (A4's lane audit, F2, D-2705).
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicFiles $files The graphics' folder.
	 */
	public static function keyHolds( GraphicFiles $files ): bool {
		return ! $files instanceof GraphicStems || self::held( $files );
	}

	/**
	 * Whether the folder says its key holds, asked through the port that has it (D-1351).
	 *
	 * @param GraphicStems $stems The folder.
	 */
	private static function held( GraphicStems $stems ): bool {
		return $stems->keyHolds();
	}
}
