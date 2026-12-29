<?php
/**
 * A graphic's posts, by its token.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The posts that hold a graphic, found by its token, or none for a token that is not one. `PostGraphics` found them
 * so in `remove()` and `keep()`, and `PostGraphicHolds` in `posts()`; `keep()` asked with no guard (the 1.14.0 whole
 * read's SRV-43). A class of its own, as both are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class TokenPosts {

	/**
	 * The posts.
	 *
	 * @since 1.14.0
	 *
	 * @param string $token The graphic's token.
	 * @return list<WP_Post>
	 */
	public static function of( string $token ): array {
		return GraphicToken::is( $token ) ? GraphicPosts::found( array( 'name' => $token ) ) : array();
	}
}
