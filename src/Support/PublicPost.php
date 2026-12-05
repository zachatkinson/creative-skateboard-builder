<?php
/**
 * Whether a post is one any visitor may see, for a builder's page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one answer to "may a builder's links point at this post?" (the 1.8.0 release audit's SEC-7, D-2032): published,
 * viewable by anyone, and with no password. A password counts whoever has typed it: a build's link is shared, and a
 * page this visitor has unlocked is still locked to the next. The Build tab's page list and the state route ask it.
 *
 * @since 1.8.0
 */
final class PublicPost {

	/**
	 * Whether any visitor may see the post.
	 *
	 * @since 1.8.0
	 *
	 * @param WP_Post $post The post.
	 */
	public static function is( WP_Post $post ): bool {
		return 'publish' === $post->post_status && is_post_publicly_viewable( $post ) && '' === $post->post_password;
	}
}
