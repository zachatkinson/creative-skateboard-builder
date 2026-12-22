<?php
/**
 * Whether the graphic editor offers an upload, with no graphic on the deck yet.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The editor's view not closed and no art shown: the upload link and deck-alone mode both ask it (the 1.13.0 whole
 * read's F5-7). Whether the editor is shown at all stays each caller's. A class of its own, as `UploadLink` shipped
 * (D-1351).
 *
 * @since 1.13.0
 */
final class EditorOpen {

	/**
	 * Whether the editor offers an upload.
	 *
	 * @since 1.13.0
	 *
	 * @param array<string, mixed> $graphic The editor's part of the view.
	 */
	public static function of( array $graphic ): bool {
		return true !== ( $graphic['closed'] ?? null ) && true !== ( Cast::map( $graphic['art'] ?? null )['shown'] ?? null );
	}
}
