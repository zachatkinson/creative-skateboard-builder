<?php
/**
 * The kit the queried post shows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The queried post and the kit it shows, by `BuilderPlace::kit()`'s rule, for the SEO, share and title hooks, which each
 * test the request in their own way first (the 1.13.0 whole read's F6-2). A class of its own, as `BuilderPlace` shipped
 * and gains no method (D-1352).
 *
 * @since 1.13.0
 */
final class QueriedKit {

	/**
	 * The queried post with the kit it shows, or null where it is no post or shows none.
	 *
	 * @since 1.13.0
	 *
	 * @param BuilderPlace $place Where the builder is.
	 * @return array{post: WP_Post, kit: int}|null
	 */
	public static function of( BuilderPlace $place ): ?array {
		$post = get_queried_object();
		$kit  = $post instanceof WP_Post ? $place->kit( $post->ID, $post->post_type ) : 0;
		return $post instanceof WP_Post && $kit > 0 ? array(
			'post' => $post,
			'kit'  => $kit,
		) : null;
	}
}
