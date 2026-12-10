<?php
/**
 * The stem a new graphic's record keeps, as its file was stored.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicRecordNames;
use CreativeBranding\SkateboardBuilder\Port\GraphicStems;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A graphic's files are found by the stem its record keeps first (D-2715). The record is written after the file, and
 * makes its stem from the key the table holds then; where another request overwrote the key in between, as when two
 * make it in the same instant (D-2704), the record is given the stem the file was stored under, so the file is still
 * read and deleted with its graphic (the lane audit of A4's fixes, minor 6, D-2719). Asked through the port typed to it,
 * as `GraphicStore`, which 1.9.0 shipped, gains no member (D-1351).
 *
 * @since 1.10.0
 */
final class RecordStem {

	/**
	 * Keep the stem of the stored file on the graphic's record, where the file is named by one the site's key no longer
	 * makes.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore $store The records.
	 * @param GraphicFiles $files The graphics' folder.
	 * @param string       $token The graphic's token.
	 * @param string       $path  Where its file was stored.
	 */
	public static function of( GraphicStore $store, GraphicFiles $files, string $token, string $path ): void {
		$stem = substr( basename( $path ), 0, strlen( $token ) );
		// Under the key the table holds, the record made the same stem, so nothing is asked of it: every upload but a
		// lost race's.
		if ( $store instanceof GraphicRecordNames && $stem !== $token && GraphicToken::is( $stem ) && self::current( $files, $token ) !== $stem ) {
			self::kept( $store, $token, $stem );
		}
	}

	/**
	 * Say a new graphic's token has no record yet, so storing its files looks for none (D-2726).
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicFiles $files The graphics' folder.
	 * @param string       $token The new graphic's token.
	 */
	public static function fresh( GraphicFiles $files, string $token ): void {
		if ( $files instanceof GraphicStems ) {
			self::freshly( $files, $token );
		}
	}

	/**
	 * Through the port that has it (D-1351).
	 *
	 * @param GraphicStems $stems The folder.
	 * @param string       $token The new graphic's token.
	 */
	private static function freshly( GraphicStems $stems, string $token ): void {
		$stems->fresh( $token );
	}

	/**
	 * The stem under the site's key, through the port that has it (D-1351), or null.
	 *
	 * @param GraphicFiles $files The graphics' folder.
	 * @param string       $token The graphic's token.
	 */
	private static function current( GraphicFiles $files, string $token ): ?string {
		return $files instanceof GraphicStems ? self::stemmed( $files, $token ) : null;
	}

	/**
	 * Through the port that has it (D-1351).
	 *
	 * @param GraphicStems $stems The folder.
	 * @param string       $token The graphic's token.
	 */
	private static function stemmed( GraphicStems $stems, string $token ): ?string {
		return $stems->stemOf( $token );
	}

	/**
	 * Through the port that has it (D-1351).
	 *
	 * @param GraphicRecordNames $records The records.
	 * @param string             $token   The graphic's token.
	 * @param string             $stem    The stem.
	 */
	private static function kept( GraphicRecordNames $records, string $token, string $stem ): void {
		$records->keep( $token, $stem );
	}
}
