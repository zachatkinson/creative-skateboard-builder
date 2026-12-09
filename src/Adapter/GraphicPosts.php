<?php
/**
 * The shoppers' graphics' posts, as a query finds them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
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
	 * The graphics whose records keep one of the stems given, their meta cache primed: one query for the posts and one for
	 * their meta, however many graphics the shop keeps (A4's lane audit, F4, D-2706).
	 *
	 * @since 1.10.0
	 *
	 * @param list<string> $stems The stems.
	 * @return list<WP_Post>
	 */
	public static function stemmed( array $stems ): array {
		if ( array() === $stems ) {
			return array();
		}
		return self::found(
			array(
				'posts_per_page'         => count( $stems ),
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One indexed meta_key, a list of values: the sweep's one lookup, past the retention alone.
				'meta_query'             => array(
					array(
						'key'     => GraphicNameKey::STEM,
						'value'   => $stems,
						'compare' => 'IN',
					),
				),
				'update_post_meta_cache' => true,
			)
		);
	}

	/**
	 * The stem a graphic's record keeps, or null where it keeps none (1.9.0's, D-2706) or there is no record. A graphic's
	 * files are read and deleted by it first, so a changed key neither hides nor strands them (the lane audit of A4's
	 * fixes, should-fixes 2 and 3, D-2715).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public static function stemOf( string $token ): ?string {
		$posts = self::found(
			array(
				'name'                   => $token,
				'update_post_meta_cache' => true,
			)
		);
		$stem  = array() === $posts ? null : get_post_meta( $posts[0]->ID, GraphicNameKey::STEM, true );
		return is_string( $stem ) && 1 === preg_match( '/\A' . GraphicKeys::TOKEN . '\z/', $stem ) ? $stem : null;
	}
}
