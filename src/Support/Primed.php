<?php
/**
 * Posts and terms read into the object cache together.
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
 * Reads many posts or terms into the object cache in one query, ahead of a loop that reads each, through WordPress's
 * `_prime_post_caches()` and `_prime_term_caches()`. Their names still carry the underscore of a private function,
 * though WordPress 6.1.0 unmarked both (WordPress 7.2, wp-includes/post.php:8736 and wp-includes/taxonomy.php:4291),
 * so they are called from here alone, and where either is gone the same caches are filled through the public
 * functions, a query a post or term (the 1.11.0 release audit's after-fixes AP-2, D-3627).
 *
 * @since 1.11.0
 */
final class Primed {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param string $posts The function that primes posts: WordPress's, unless a test names one that is missing.
	 * @param string $terms The function that primes terms, likewise.
	 */
	public function __construct( private string $posts = '_prime_post_caches', private string $terms = '_prime_term_caches' ) {}

	/**
	 * Read posts into the cache, with their terms and their meta where asked.
	 *
	 * @since 1.11.0
	 *
	 * @param array<int> $ids   The posts' IDs.
	 * @param bool       $terms Whether their terms are read too.
	 * @param bool       $meta  Whether their meta is read too.
	 */
	public static function posts( array $ids, bool $terms, bool $meta ): void {
		( new self() )->primePosts( $ids, $terms, $meta );
	}

	/**
	 * Read terms into the cache, with their meta.
	 *
	 * @since 1.11.0
	 *
	 * @param array<int> $ids The terms' IDs.
	 */
	public static function terms( array $ids ): void {
		( new self() )->primeTerms( $ids );
	}

	/**
	 * As `posts()`, through this primer's function.
	 *
	 * @since 1.11.0
	 *
	 * @param array<int> $ids   The posts' IDs.
	 * @param bool       $terms Whether their terms are read too.
	 * @param bool       $meta  Whether their meta is read too.
	 */
	public function primePosts( array $ids, bool $terms, bool $meta ): void {
		if ( function_exists( $this->posts ) ) {
			( $this->posts )( $ids, $terms, $meta );
			return;
		}
		$found = array_values( array_filter( array_map( 'get_post', $ids ), static fn( mixed $post ): bool => $post instanceof WP_Post ) );
		// WordPress 7.2, wp-includes/post.php:8240.
		update_post_caches( $found, 'any', $terms, $meta );
	}

	/**
	 * As `terms()`, through this primer's function.
	 *
	 * @since 1.11.0
	 *
	 * @param array<int> $ids The terms' IDs.
	 */
	public function primeTerms( array $ids ): void {
		if ( function_exists( $this->terms ) ) {
			( $this->terms )( $ids );
			return;
		}
		foreach ( $ids as $id ) {
			get_term( $id );
		}
		// WordPress 7.2, wp-includes/taxonomy.php:1561.
		update_termmeta_cache( $ids );
	}
}
