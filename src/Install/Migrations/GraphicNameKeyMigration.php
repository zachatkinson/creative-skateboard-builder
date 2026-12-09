<?php
/**
 * Migration: the key graphics' stored names are made with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The site's `cbuild_graphic_name_key`, made once, under the migrations' lock, so two requests never make two (A4's
 * audit, Routes F7, D-2700). No file is renamed: a graphic uploaded before keeps its token's name until it expires
 * (Zach, 9 Dec). Run again, it keeps the key. No table changes.
 *
 * @since 1.10.0
 */
final class GraphicNameKeyMigration implements Migration {

	/**
	 * The key.
	 *
	 * @since 1.10.0
	 */
	public function key(): string {
		return 'graphic_name_key_1';
	}

	/**
	 * Make the key, once.
	 *
	 * @since 1.10.0
	 *
	 * @param Cursor $cursor Where it got to; it runs whole.
	 */
	public function run( Cursor $cursor ): Cursor {
		GraphicNameKey::ensure();
		unset( $cursor );
		return Cursor::done();
	}
}
