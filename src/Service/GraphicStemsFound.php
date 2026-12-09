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
	 * Of the names' 32-digit prefixes that no record has as its token, those that are a record's stem.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore $store    The records.
	 * @param GraphicFiles $files    The private folder.
	 * @param list<string> $prefixes The prefixes.
	 * @return list<string>
	 */
	public static function of( GraphicStore $store, GraphicFiles $files, array $prefixes ): array {
		if ( array() === $prefixes || ! $store instanceof GraphicRecordNames || ! $files instanceof GraphicStems ) {
			return $prefixes;
		}
		return self::matched( $store, $files, $prefixes );
	}

	/**
	 * The prefixes that are a record's stem, from records and a folder that can say.
	 *
	 * @param GraphicRecordNames $records  The records.
	 * @param GraphicStems       $stems    The folder.
	 * @param list<string>       $prefixes The prefixes.
	 * @return list<string>
	 */
	private static function matched( GraphicRecordNames $records, GraphicStems $stems, array $prefixes ): array {
		$left  = array_fill_keys( $prefixes, true );
		$found = array();
		foreach ( $records->tokens() as $token ) {
			$stem = $stems->stem( $token );
			if ( null === $stem ) {
				return $prefixes;
			}
			if ( isset( $left[ $stem ] ) ) {
				unset( $left[ $stem ] );
				$found[] = $stem;
			}
			if ( array() === $left ) {
				break;
			}
		}
		return $found;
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
