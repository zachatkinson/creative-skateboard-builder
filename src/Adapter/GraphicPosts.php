<?php
/**
 * The shoppers' graphics' posts, as a query finds them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use WP_Post;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One query for the graphics' posts, the oldest first, for `PostGraphics` and `PostGraphicHolds` (A4's audit, Routes
 * F8, D-2698): private posts of the graphics' type, found whoever asks, with their meta in one more query.
 *
 * @since 1.10.0
 */
final class GraphicPosts {

	/**
	 * The posts a query finds.
	 *
	 * @since 1.10.0
	 *
	 * @param array<string, mixed> $query What to find, over the defaults.
	 * @return list<WP_Post>
	 */
	public static function found( array $query ): array {
		$found = new WP_Query(
			$query + array(
				'post_type'              => GraphicKeys::POST_TYPE,
				// Named, so the query finds them whoever asks: the type's capabilities are staff's alone.
				'post_status'            => 'private',
				'posts_per_page'         => 1,
				'orderby'                => array(
					'date' => 'ASC',
					'ID'   => 'ASC',
				),
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
			)
		);
		$posts = array();
		foreach ( is_array( $found->posts ) ? $found->posts : array() as $post ) {
			if ( $post instanceof WP_Post ) {
				$posts[] = $post;
			}
		}
		return $posts;
	}
}
