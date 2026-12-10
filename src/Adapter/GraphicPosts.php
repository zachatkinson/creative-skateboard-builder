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
	 * The stems of the records this request has read, written or knows to be new, by token, or null where one keeps
	 * none: a graphic's files are looked up under its record's stem for each name, so a record read already is not
	 * asked again, and a new upload's files ask nothing (D-2726). Safe to keep for the request: a stem names only its
	 * own token's files, and every write of one passes through `remember()`.
	 *
	 * @var array<string, string|null>
	 */
	private static array $stems = array();

	/**
	 * The posts of the records this request has read, by token, so deleting one doesn't look it up again (D-2727).
	 *
	 * @var array<string, int>
	 */
	private static array $ids = array();

	/**
	 * Remember a record's stem, as read with it, written to it, or none for a token no record has yet (D-2726).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 * @param mixed  $stem  The stem, as its meta holds it, or null.
	 */
	public static function remember( string $token, mixed $stem ): void {
		self::$stems[ $token ] = is_string( $stem ) && 1 === preg_match( '/\A' . GraphicKeys::TOKEN . '\z/', $stem ) ? $stem : null;
	}

	/**
	 * Remember the post a record was read from (D-2727).
	 *
	 * @since 1.10.0
	 *
	 * @param WP_Post $post The record's post.
	 */
	public static function read( WP_Post $post ): void {
		self::$ids[ $post->post_name ] = $post->ID;
	}

	/**
	 * The post of a graphic's record this request read, while it is still that record: the plugin's type, named by the
	 * token. Null where it read none, or the post has gone or changed, so the caller looks it up (D-2727).
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public static function postOf( string $token ): ?int {
		$post = isset( self::$ids[ $token ] ) ? get_post( self::$ids[ $token ] ) : null;
		return $post instanceof WP_Post && GraphicKeys::POST_TYPE === $post->post_type && $post->post_name === $token ? $post->ID : null;
	}

	/**
	 * The stem a graphic's record keeps, or null where it keeps none (1.9.0's, D-2706) or there is no record. A graphic's
	 * files are read and deleted by it first, so a changed key neither hides nor strands them (the lane audit of A4's
	 * fixes, should-fixes 2 and 3, D-2715). Asked of the database once a request, where no read or write said it.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public static function stemOf( string $token ): ?string {
		if ( ! array_key_exists( $token, self::$stems ) ) {
			$posts = self::found(
				array(
					'name'                   => $token,
					'update_post_meta_cache' => true,
				)
			);
			self::remember( $token, array() === $posts ? null : get_post_meta( $posts[0]->ID, GraphicNameKey::STEM, true ) );
		}
		return self::$stems[ $token ] ?? null;
	}
}
