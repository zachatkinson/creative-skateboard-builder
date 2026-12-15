<?php
/**
 * Parts' posts, primed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Primed;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds which of these IDs are parts, products or variations, with their posts and their parents' read in two queries
 * (D-1119).
 *
 * @since 1.7.0
 */
final class PartPosts {

	/**
	 * The post types a part has.
	 */
	private const array TYPES = array( 'product', 'product_variation' );

	/**
	 * The parts' posts, by ID, in the order asked, each ID once; an ID that is no part has none.
	 *
	 * @since 1.7.0
	 *
	 * @param list<int> $ids Parts' IDs.
	 * @return array<int, WP_Post>
	 */
	public static function of( array $ids ): array {
		$ids = array_values( array_unique( array_filter( $ids, static fn( int $id ): bool => $id > 0 ) ) );
		if ( array() === $ids ) {
			return array();
		}
		Primed::posts( $ids, false, false );
		$posts   = array();
		$parents = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( $post instanceof WP_Post && in_array( $post->post_type, self::TYPES, true ) ) {
				$posts[ $id ] = $post;
				if ( $post->post_parent > 0 ) {
					$parents[] = $post->post_parent;
				}
			}
		}
		Primed::posts( array_values( array_unique( $parents ) ), false, false );
		return $posts;
	}

	/**
	 * When the part and its parent were last saved: what a part's kept card, and its kept look, are checked against.
	 *
	 * @since 1.7.0
	 *
	 * @param WP_Post $post The part's post.
	 */
	public static function stamp( WP_Post $post ): string {
		$parent = $post->post_parent > 0 ? get_post( $post->post_parent ) : null;
		return $post->post_modified_gmt . '|' . ( $parent instanceof WP_Post ? $parent->post_modified_gmt : '' );
	}
}
