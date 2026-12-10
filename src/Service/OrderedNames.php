<?php
/**
 * A graphic uploaded before 1.10.0 renamed to its stem when an order takes it.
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
 * A graphic uploaded before 1.10.0 keeps its token's name (D-2700), and an ordered one is never taken by the retention,
 * so it would keep it for good. When an order takes it, its files are renamed to its stem and its record keeps the
 * stem: renamed on use, within "new uploads only", with no migration (A4's lane audit, F5, D-2707). A graphic already
 * stored under its stem is left as it is, its stem kept again.
 *
 * @since 1.10.0
 */
final class OrderedNames {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore $store The records.
	 * @param GraphicFiles $files The private folder.
	 */
	public function __construct( private GraphicStore $store, private GraphicFiles $files ) {}

	/**
	 * Name a graphic's files by its stem, as an order takes it.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function taken( string $token ): void {
		if ( ! $this->files instanceof GraphicStems || ! $this->store instanceof GraphicRecordNames ) {
			return;
		}
		self::rename( $this->files, $this->store, $token );
	}

	/**
	 * Through the ports that have it (D-1351).
	 *
	 * @param GraphicStems       $stems   The folder.
	 * @param GraphicRecordNames $records The records.
	 * @param string             $token   The graphic's token.
	 */
	private static function rename( GraphicStems $stems, GraphicRecordNames $records, string $token ): void {
		$stem = $stems->stemOf( $token );
		// The record first: a file renamed to a stem no record names is one the day's sweep deletes, though an order holds
		// it. Where the record can't keep it, the file keeps its token's name, which the record does name (the lane audit
		// of A4's fixes, should-fix 1, D-2714).
		if ( null !== $stem && $records->keep( $token, $stem ) ) {
			$stems->keyed( $token, $stem );
		}
	}
}
