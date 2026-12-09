<?php
/**
 * The shoppers' graphics' posts, as a query finds them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use Generator;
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

	/**
	 * Every graphic post's name, readable or not, the oldest first, a page at a time. Each page starts at the last
	 * page's date and leaves out the posts of that date already read, so a post deleted meanwhile moves no other past
	 * the next page's start, as an offset would (A4's audit, Routes F7, D-2700).
	 *
	 * @since 1.10.0
	 *
	 * @param int $page How many a page.
	 * @return Generator<int, string>
	 */
	public static function names( int $page = 500 ): Generator {
		$date = null;
		$seen = array();
		do {
			$query = array(
				'posts_per_page'         => $page,
				'update_post_meta_cache' => false,
			);
			if ( null !== $date ) {
				$query['date_query'] = array(
					array(
						'column'    => 'post_date',
						'after'     => $date,
						'inclusive' => true,
					),
				);
				// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- The posts of one date already read: one, but for uploads in the same second.
				$query['post__not_in'] = $seen;
			}
			$posts = self::found( $query );
			$full  = count( $posts ) === $page;
			foreach ( $posts as $post ) {
				if ( $post->post_date !== $date ) {
					$date = $post->post_date;
					$seen = array();
				}
				$seen[] = $post->ID;
				yield $post->post_name;
			}
		} while ( $full );
	}
}
