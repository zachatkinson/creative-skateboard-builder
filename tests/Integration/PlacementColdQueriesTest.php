<?php
/**
 * The first placement's queries with nothing kept, with and without a persistent object cache.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Support\VariationTitleTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\SendsPlacements;

/**
 * Lane T's Redis run for 1.11.0 (D-3606, D-3630): under Redis the first placement with nothing kept asked 27 queries on
 * the kit of 2,000 parts, against its cap of 25, the count without a persistent cache. The two more are WordPress's and
 * WooCommerce's, not the plugin's: where a persistent cache keeps posts, WP_Query asks the graphic's ID and then the
 * post by it (wp-includes/class-wp-query.php:3401), and WooCommerce's term counts, a transient kept in the persistent
 * cache alone, are worked out again from the terms' meta once the cache is emptied (woocommerce/includes/
 * wc-term-functions.php:659 and 666), where without one the transient stays in the options table. This test holds the
 * placement to a cap under each, and holds what it asks beside those two to one count under both, so a read of the
 * plugin's own added on the cold path fails it whichever cache the site has. The `:object-cache` leg runs it under Redis.
 *
 * Neither count holds what WooCommerce asks for itself on a request's first load of a data store, whatever loads it:
 * its fulfillments feature reads its options there (D-3691), one on 11.2 and 11.3, two from 11.4. And the visitor's
 * session is in storage before the placement, as a visitor with a graphic's is, so its save costs one query whatever an
 * earlier test left in the process's session handler.
 */
final class PlacementColdQueriesTest extends CartTestCase {

	use SendsPlacements;

	/**
	 * The most queries the first placement asks with every cache empty and no persistent cache, WooCommerce's data store
	 * options left out: 24 on this kit, on WooCommerce 11.2.0, 11.3.1 and 11.4.0 (D-3691). 25 with them on 11.3.1, as
	 * on the kit of 2,000 parts (StateRouteBenchmarkTest, D-3630).
	 */
	private const COLD = 24;

	/**
	 * What an emptied persistent cache adds to it: the graphic's post asked by its ID apart from the query that found it,
	 * and WooCommerce's term counts read from the terms' meta in place of its transient's one row. 26 on this kit, 27 on
	 * the kit of 2,000 parts, where the counts take two reads of the meta.
	 */
	private const PERSISTENT = 2;

	/**
	 * What the placement asks beside WordPress's posts fetched by ID and WooCommerce's term counts: the same under both.
	 * 23 with WooCommerce's fulfillments option on 11.3.1 (D-3630); 22 without it.
	 */
	private const OWN = 22;

	/**
	 * The most queries WooCommerce asks for itself when the placement first loads a data store: its fulfillments
	 * feature's two options, read on `woocommerce_data_stores` (FulfillmentsController::register_data_stores(),
	 * src/Admin/Features/Fulfillments/FulfillmentsController.php:64 and :68 in 11.4.0; :55 alone before it, D-3691).
	 */
	private const STORES = 2;

	/**
	 * What WooCommerce before 11.3 moves to the plugin's side: one query, not one more. Before 11.3 `Products::load()`
	 * reads a batch's posts itself to find its variations' parents (src/Adapter/Products.php:123, through
	 * `Primed::posts()` at :79, D-1110), so the deck's post is asked by the plugin before WooCommerce's WP_Query asks it,
	 * and that query then finds it cached. The total is the same, 25 on WordPress 7.0 with WooCommerce 11.2.0 as on 7.2
	 * with 11.3.1; the plugin's share is 24 (the oldest leg of run 49526034996, D-3648).
	 */
	private const OWN_BEFORE_WC_11_3 = 1;

	public function test_the_first_placement_with_nothing_kept_asks_the_same_of_its_own_under_either_cache(): void {
		$placing = $this->service( ArtPlacing::class );
		// The visitor's session stored, so the handler holds what storage holds. From WooCommerce 11.4 a save writes only
		// what changed since the session was loaded (includes/class-wc-session-handler.php:611); the handler is the
		// process's and the database is rolled back under it, so after an earlier test's save it would remember a row
		// that is gone, and the save would ask three queries in place of one (src/Internal/Session/
		// SessionDataWriter.php:43, :49 and :53, D-3691). A real request loads its session from storage.
		$this->leave_a_session_the_handler_remembers();
		// A save writes nothing while the handler is not dirty, and the plugin's own (SessionKept::keep()) holds the
		// session's cookie before it saves, so this does the same and changes a key, whatever the handler remembers
		// (D-3691, amended 18 December).
		WC()->session->set_customer_session_cookie( true );
		WC()->session->set( 'cbuild_stored_before_the_placement', uniqid( '', true ) );
		WC()->session->save_data();
		wp_cache_flush();
		$asked = array();
		$heard = static function ( string $query ) use ( &$asked ): string {
			// The calls innermost first as WordPress gives them, turned to read from the outermost.
			$asked[] = array( $query, array_reverse( (array) wp_debug_backtrace_summary( null, 0, false ) ) );
			return $query;
		};
		add_filter( 'query', $heard );
		$placed = $placing->place( $this->kit, $this->parts['deck'], self::TOKEN, new Placement( 254, 2540, 50800, 1 ) );
		remove_filter( 'query', $heard );
		self::assertSame( $this->parts['deck'], $placed?->deck, 'placed on the deck' );
		$stores = array_filter( $asked, static fn( array $one ): bool => self::stores( $one[1] ) );
		self::assertLessThanOrEqual( self::STORES, count( $stores ), implode( "\n", array_column( $stores, 0 ) ) );
		$asked = array_filter( $asked, static fn( array $one ): bool => ! self::stores( $one[1] ) );
		$said  = implode( "\n", array_column( $asked, 0 ) );
		$own   = array_filter( $asked, static fn( array $one ): bool => ! self::theirs( $one[1] ) );
		self::assertLessThanOrEqual( self::COLD + ( wp_using_ext_object_cache() ? self::PERSISTENT : 0 ), count( $asked ), $said );
		$cap = self::OWN + ( VariationTitleTerms::asked( WC()->version ) ? self::OWN_BEFORE_WC_11_3 : 0 );
		self::assertLessThanOrEqual( $cap, count( $own ), implode( "\n", array_column( $own, 0 ) ) );
	}

	/**
	 * What an earlier test leaves in the process's handler: a saved session it remembers as loaded, whose row the test's
	 * rollback has since removed (D-3691, amended 18 December). Run in the order CI gave the HPOS-off leg, a save then
	 * has nothing to write, as the handler is not dirty, and the placement's own save asks three queries.
	 */
	private function leave_a_session_the_handler_remembers(): void {
		global $wpdb;
		WC()->session->set_customer_session_cookie( true );
		WC()->session->set( 'cbuild_left_by_an_earlier_test', 'a value that was saved' );
		WC()->session->save_data();
		$wpdb->delete( $wpdb->prefix . 'woocommerce_sessions', array( 'session_key' => (string) WC()->session->get_customer_id() ) );
	}

	/**
	 * Whether a query is WooCommerce's fulfillments feature reading its own option as a data store is first loaded: an
	 * option read straight from its `woocommerce_data_stores` answer, nothing of the plugin's between.
	 *
	 * @param array<int, string> $trace The calls that asked it, the outermost first.
	 */
	private static function stores( array $trace ): bool {
		$at = array_search( 'Automattic\WooCommerce\Admin\Features\Fulfillments\FulfillmentsController->register_data_stores', $trace, true );
		return false !== $at && 'get_option' === ( $trace[ $at + 1 ] ?? '' );
	}

	/**
	 * Whether a query is one a persistent cache changes: the posts a WP_Query found, fetched by their IDs, or
	 * WooCommerce's term counts, from their transient or the terms' meta.
	 *
	 * @param array<int, string> $trace The calls that asked it, the outermost first.
	 */
	private static function theirs( array $trace ): bool {
		$at = array_search( 'WP_Query->get_posts', $trace, true );
		return in_array( 'wc_change_term_counts', $trace, true )
			|| ( false !== $at && '_prime_post_caches' === ( $trace[ $at + 1 ] ?? '' ) && 'wpdb->get_results' === ( $trace[ $at + 2 ] ?? '' ) );
	}
}
