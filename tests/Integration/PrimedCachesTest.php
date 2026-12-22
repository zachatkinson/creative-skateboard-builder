<?php
/**
 * Support\Primed fills the object cache, through WordPress's primers or without them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Support\Primed;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.11.0 release audit's after-fixes AP-2 (D-3627): where `_prime_post_caches()` or `_prime_term_caches()` is
 * gone, the same caches are filled through the public functions, so a loop after it reads each post, its meta and its
 * terms from the cache, and each term, with the terms' meta in one query at most.
 */
final class PrimedCachesTest extends IntegrationTestCase {

	/**
	 * Each primer, WordPress's and the fallback.
	 *
	 * @return array<string, array{Primed}>
	 */
	public static function primers(): array {
		return array(
			'WordPress\'s primers' => array( new Primed() ),
			'the public functions' => array( new Primed( 'cbuild_no_such_primer', 'cbuild_no_such_primer' ) ),
		);
	}

	/**
	 * @dataProvider primers
	 *
	 * @param Primed $primed The primer.
	 */
	public function test_posts_their_meta_and_their_terms_are_cached( Primed $primed ): void {
		$ids = self::posts();
		$primed->primePosts( $ids, true, true );
		foreach ( $ids as $id ) {
			self::assertIsObject( wp_cache_get( $id, 'posts' ), 'the post' );
			self::assertIsArray( wp_cache_get( $id, 'post_meta' ), 'its meta' );
			self::assertIsArray( wp_cache_get( $id, 'category_relationships' ), 'its terms' );
		}
		// The promise the cache is filled for: a loop after it reads each post, its meta and its terms with no query.
		$before = get_num_queries();
		foreach ( $ids as $id ) {
			get_post( $id );
			get_post_meta( $id, 'cbuild_test', true );
			get_the_terms( $id, 'category' );
		}
		self::assertSame( $before, get_num_queries(), 'the loop after it reads nothing from the tables' );
	}

	/**
	 * The whole-tests read's T3-5: `KeptPartFacts::forget()` and `WooKitCache::warm()` ask for the posts alone. Each
	 * primer reads the posts and leaves their meta and their terms to be read when asked.
	 *
	 * @dataProvider primers
	 *
	 * @param Primed $primed The primer.
	 */
	public function test_posts_alone_are_cached_without_their_meta_or_their_terms( Primed $primed ): void {
		$ids = self::posts();
		$primed->primePosts( $ids, false, false );
		foreach ( $ids as $id ) {
			self::assertIsObject( wp_cache_get( $id, 'posts' ), 'the post' );
			self::assertFalse( wp_cache_get( $id, 'post_meta' ), 'not its meta' );
			self::assertFalse( wp_cache_get( $id, 'category_relationships' ), 'nor its terms' );
		}
	}

	/**
	 * Two posts, each with a meta value and a category, none of them in the cache.
	 *
	 * @return list<int>
	 */
	private static function posts(): array {
		$term = self::factory()->term->create( array( 'taxonomy' => 'category' ) );
		$ids  = array();
		foreach ( array( 'one', 'two' ) as $title ) {
			$id = self::factory()->post->create( array( 'post_title' => $title ) );
			update_post_meta( $id, 'cbuild_test', $title );
			wp_set_object_terms( $id, array( $term ), 'category' );
			$ids[] = $id;
		}
		foreach ( $ids as $id ) {
			clean_post_cache( $id );
		}
		return $ids;
	}

	/**
	 * @dataProvider primers
	 *
	 * @param Primed $primed The primer.
	 */
	public function test_terms_and_their_meta_are_cached( Primed $primed ): void {
		$ids = self::factory()->term->create_many( 2, array( 'taxonomy' => 'category' ) );
		foreach ( $ids as $id ) {
			update_term_meta( $id, 'cbuild_test', 'x' );
		}
		clean_term_cache( $ids, 'category' );
		wp_cache_delete_multiple( $ids, 'term_meta' );
		$primed->primeTerms( $ids );
		foreach ( $ids as $id ) {
			self::assertIsObject( wp_cache_get( $id, 'terms' ), 'the term' );
		}
		$before = get_num_queries();
		foreach ( $ids as $id ) {
			get_term_meta( $id, 'cbuild_test', true );
		}
		// WordPress's primer queues the meta for one query at its first read (wp_lazyload_term_meta()); the public path
		// reads it at once.
		self::assertLessThanOrEqual( $before + 1, get_num_queries(), 'their meta, read in one query at most' );
	}
}
