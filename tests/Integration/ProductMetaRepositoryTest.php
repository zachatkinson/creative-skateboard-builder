<?php
/**
 * Products' meta, read in one query into WooCommerce's cache.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Repository\ProductMetaRepository;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * Milestone 7's plan, Performance: "the state answer slowed by reading attachments". The board's parts' layer images
 * are read together: their meta in one query, the images in two, however many parts the board draws (D-202).
 */
final class ProductMetaRepositoryTest extends IntegrationTestCase {

	/**
	 * A product with a meta value, saved.
	 */
	private static function product( string $layer = '' ): int {
		$product = new WC_Product_Simple();
		$product->set_name( 'Part' );
		$product->update_meta_data( 'cbuild_test_note', 'kept' );
		if ( '' !== $layer ) {
			$product->update_meta_data( Options::META_LAYER, $layer );
		}
		$product->save();
		self::$made[] = $product->get_id();
		return $product->get_id();
	}

	/**
	 * The products made, deleted through WooCommerce after each test: `ANALYZE TABLE` ends the test's transaction, so
	 * what the index test made is committed, and WordPress's suite empties none of WooCommerce's tables, where each
	 * product has a lookup row (ALL-Q-3, D-2961).
	 *
	 * @var list<int>
	 */
	private static array $made = array();

	public function tear_down(): void {
		foreach ( self::$made as $id ) {
			$product = wc_get_product( $id );
			if ( $product instanceof \WC_Product ) {
				$product->delete( true );
			}
		}
		self::$made = array();
		parent::tear_down();
	}

	public function test_the_container_gives_the_repository(): void {
		self::assertInstanceOf( ProductMetaRepository::class, $this->service( ProductMeta::class ) );
	}

	public function test_several_products_meta_is_read_in_one_query_and_then_read_through_woocommerce_from_its_cache(): void {
		$ids = array( self::product(), self::product(), self::product() );
		wp_cache_flush();

		$queries = get_num_queries();
		$this->service( ProductMeta::class )->prime( ...$ids );
		self::assertSame( $queries + 1, get_num_queries(), 'one query for the three' );
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			$before  = get_num_queries();
			self::assertSame( 'kept', $product->get_meta( 'cbuild_test_note', true ) );
			self::assertSame( $before, get_num_queries(), 'WooCommerce reads it from its own cache' );
		}

		// Saved through WooCommerce, the product reads what it saved: the primed rows carry their meta IDs.
		$product = wc_get_product( $ids[0] );
		$product->update_meta_data( 'cbuild_test_note', 'changed' );
		$product->save();
		self::assertSame( 'changed', wc_get_product( $ids[0] )->get_meta( 'cbuild_test_note', true ) );
		self::assertCount( 1, get_post_meta( $ids[0], 'cbuild_test_note' ), 'updated in place, not added beside' );

		$queries = get_num_queries();
		$this->service( ProductMeta::class )->prime( ...$ids );
		self::assertSame( $queries, get_num_queries(), 'what WooCommerce already holds is not read again' );
	}

	// #116, D-351: a page of saved builds knows its parts, not their products; their meta comes in the same query.
	public function test_parts_are_read_with_their_variations_products_in_one_query(): void {
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Trucks' );
		$parent->update_meta_data( 'cbuild_test_note', 'parent' );
		$parent->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->update_meta_data( 'cbuild_test_note', 'variation' );
		$variation->save();
		$deck = self::product();
		wp_cache_flush();

		$queries = get_num_queries();
		$this->service( ProductMeta::class )->primeWithParents( $variation->get_id(), $deck );
		self::assertSame( $queries + 1, get_num_queries(), 'one query for the parts and the variation\'s product' );
		foreach ( array( $parent->get_id() => 'parent', $variation->get_id() => 'variation', $deck => 'kept' ) as $id => $note ) {
			$product = wc_get_product( $id );
			$before  = get_num_queries();
			self::assertSame( $note, $product->get_meta( 'cbuild_test_note', true ) );
			self::assertSame( $before, get_num_queries(), 'WooCommerce reads it from its own cache' );
		}

		$queries = get_num_queries();
		$this->service( ProductMeta::class )->primeWithParents( $variation->get_id(), $deck );
		self::assertSame( $queries, get_num_queries(), 'what WooCommerce already holds is not read again' );
	}

	// The auditor's M12 should-fix 3: with the parents under an OR, MySQL read every row of postmeta to find them. Each
	// part of the query must find its rows by an index.
	public function test_the_parts_and_their_products_are_found_by_an_index_not_by_reading_all_of_postmeta(): void {
		global $wpdb;
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Wheels' );
		$parent->save();
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->save();
		array_push( self::$made, $variation->get_id(), $parent->get_id() );
		$deck = self::product();
		// A shop's postmeta, not the test site's few dozen rows, for which MySQL reads the table whole whatever the query.
		$other = self::product();
		for ( $n = 0; $n < 2000; $n++ ) {
			add_post_meta( $other, 'cbuild_test_row', (string) $n );
		}
		$wpdb->query( 'ANALYZE TABLE ' . $wpdb->postmeta ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- The table's statistics, for EXPLAIN.
		wp_cache_flush();

		$read  = '';
		$watch = static function ( string $query ) use ( &$read, $wpdb ): string {
			if ( str_contains( $query, $wpdb->postmeta ) && str_contains( $query, 'meta_id' ) ) {
				$read = $query;
			}
			return $query;
		};
		add_filter( 'query', $watch );
		$this->service( ProductMeta::class )->primeWithParents( $variation->get_id(), $deck );
		remove_filter( 'query', $watch );
		self::assertNotSame( '', $read );

		$plan = $wpdb->get_results( 'EXPLAIN ' . $read, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- The query just made, prepared, explained.
		$meta = array_filter( (array) $plan, static fn( array $row ): bool => in_array( $row['table'], array( $wpdb->postmeta, 'm' ), true ) );
		self::assertNotSame( array(), $meta );
		foreach ( $meta as $row ) {
			self::assertNotContains( $row['type'], array( 'ALL', 'index' ), 'postmeta read whole: ' . wp_json_encode( $row ) );
		}
	}

	public function test_a_boards_layer_images_are_read_in_a_few_queries_however_many_parts_it_draws(): void {
		$images = array( LayerFiles::attachment( 40, 160 ), LayerFiles::attachment( 40, 20 ), LayerFiles::attachment( 20, 30 ) );
		$parts  = array( self::product( (string) $images[0] ), self::product( (string) $images[1] ), self::product( (string) $images[2] ), self::product() );
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Wheels' );
		$parent->update_meta_data( Options::META_LAYER, (string) $images[2] );
		$parent->save();
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );
		$variation->save();
		wp_cache_flush();
		// As the builder has them by then: the products loaded for their cards, their meta not yet read.
		foreach ( array( ...$parts, $variation->get_id(), $parent->get_id() ) as $id ) {
			wc_get_product( $id );
		}

		$queries = get_num_queries();
		$found   = $this->service( LayerImages::class )->attachments( ...$parts, ...array( $variation->get_id() ) );
		self::assertSame( array( $parts[0] => $images[0], $parts[1] => $images[1], $parts[2] => $images[2], $variation->get_id() => $images[2] ), $found, 'a variation with none takes its parent\'s, and a part with none is left out' );
		self::assertSame( 4, get_num_queries() - $queries, 'the parts\' meta, their parent\'s, and the images\' posts and meta, each read together' );
	}
}
