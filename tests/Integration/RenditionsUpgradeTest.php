<?php
/**
 * Missing layer renditions made with nobody saving a part: by the update to 0.8.0, and by "Read every part again".
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WpLayerRenditions;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRunner;
use CreativeBranding\SkateboardBuilder\Install\Migrations\RunResult;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Service\LayerNeeds;
use CreativeBranding\SkateboardBuilder\Service\PartRenditions;
use CreativeBranding\SkateboardBuilder\Service\RenditionBatch;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

/**
 * Cowork's recheck of 0.7.0, N1 (D-214): six layer images set under 0.7.0-rc.1 had no resized copies on the demo, and
 * nothing made them but saving each part. Run through the container, as on a site.
 */
final class RenditionsUpgradeTest extends CartTestCase {

	public function set_up(): void {
		parent::set_up();
		$deck = wc_get_product( $this->parts['deck'] );
		$deck->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( 420, 1626 ) );
		$deck->save();
		self::work();
		self::assertSame( 0, count( $this->service( PartRenditions::class )->unrenderedParts() ), 'the save made them' );
		// What 0.7.0-rc.1 left: the copies gone.
		foreach ( (array) glob( wp_get_upload_dir()['basedir'] . '/' . WpLayerRenditions::FOLDER . '/*' ) as $file ) {
			wp_delete_file( (string) $file );
		}
		self::assertSame( array( $this->parts['deck'] ), $this->service( PartRenditions::class )->unrenderedParts() );
	}

	public function tear_down(): void {
		as_unschedule_all_actions( Options::JOB_INDEX_PART, array(), Options::QUEUE_GROUP );
		as_unschedule_all_actions( Options::JOB_REINDEX, array(), Options::QUEUE_GROUP );
		parent::tear_down();
	}

	// The release audit's PERF-4 and PERF-12 (D-1774, D-1775): Site Health's pictures test loaded each layered part on
	// its own to learn its slots, a product query a part, so its cost grew with the catalogue.
	public function test_the_pictures_test_asks_no_more_of_the_database_however_many_drawn_parts_have_no_copies(): void {
		global $wpdb;
		$deck     = wc_get_product( $this->parts['deck'] );
		$image    = (int) $deck->get_meta( Options::META_LAYER );
		$category = wp_get_object_terms( $this->parts['deck'], 'product_cat', array( 'fields' => 'ids' ) );
		$more     = function ( int $count ) use ( $image, $category ): void {
			for ( $made = 0; $made < $count; $made++ ) {
				$copy = new \WC_Product_Simple();
				$copy->set_name( 'Deck ' . $made );
				$copy->set_status( 'publish' );
				$copy->set_regular_price( '70' );
				$copy->update_meta_data( Options::META_SPECS, array( 'deck_width' => '8.5000', 'deck_length' => '32.0000', 'hole_pattern' => 'new_school' ) );
				$copy->update_meta_data( Options::META_LAYER, (string) $image );
				$copy->save();
				wp_set_object_terms( $copy->get_id(), $category, 'product_cat' );
				$this->service( SpecIndexer::class )->index( $copy->get_id() );
			}
		};
		$asked    = function () use ( $wpdb ): array {
			// WooCommerce keeps the product terms' counts in a transient it fills as terms are read, and saving a product
			// empties it. Filled here, as on a shop anyone has visited, so the count is this plugin's reads alone and not
			// WooCommerce's write, whose timeout is written again only when the clock has passed a second (D-1665).
			get_terms(
				array(
					'taxonomy'   => array( 'product_cat', 'product_tag', 'product_brand' ),
					'hide_empty' => false,
				)
			);
			wp_cache_flush();
			$before = $wpdb->num_queries;
			$parts  = $this->service( PartRenditions::class )->unrenderedParts();
			$counts = array( count( $parts ), $wpdb->num_queries - $before );
			// The import's plan asks what each part's layer image must be: every part's slots from one read of the products,
			// not a read a part (PERF-12). The specs' sources read on their own terms, so the reads of products are counted.
			$loads = 0;
			$load  = static function ( $query ) use ( &$loads ) {
				++$loads;
				return $query;
			};
			add_filter( 'woocommerce_product_data_store_cpt_get_products_query', $load );
			$this->service( LayerNeeds::class )->of( ...$parts );
			remove_filter( 'woocommerce_product_data_store_cpt_get_products_query', $load );
			$counts[] = $loads;
			// The renditions' update step reads two parts a run here, the deck and the trucks: only those are loaded, as
			// posts WordPress reads whole, not every drawn product (PERF-7, D-1774).
			wp_cache_flush();
			$read = 0;
			$spy  = static function ( $posts ) use ( &$read ) {
				$read += is_array( $posts ) ? count( $posts ) : 0;
				return $posts;
			};
			add_filter( 'posts_results', $spy );
			$run = $this->service( RenditionBatch::class )->after( 0, 2 );
			remove_filter( 'posts_results', $spy );
			as_unschedule_all_actions( Options::JOB_INDEX_PART, array(), Options::QUEUE_GROUP );
			return array( ...$counts, $run['queued'], $read );
		};
		$more( 4 );
		[ $five, $few, $needs, $two, $batch ] = $asked();
		$more( 45 );
		[ $fifty, $many, $needs_again, $two_again, $batch_again ] = $asked();
		self::assertSame( array( 5, 50 ), array( $five, $fifty ) );
		self::assertSame( array( 1, 1 ), array( $two, $two_again ), 'of the first two drawn parts, the deck has no copies' );
		self::assertSame( $few, $many, 'the same queries for 5 drawn parts and for 50' );
		self::assertSame( $needs, $needs_again, 'the import\'s plan reads the products as often for 5 parts as for 50' );
		self::assertSame( $batch, $batch_again, 'a run of the update loads as many posts for 5 drawn parts as for 50' );
	}

	public function test_the_update_from_0_7_0_makes_the_missing_copies_in_the_background(): void {
		$runner = $this->service( MigrationRunner::class );
		// A site at 0.7.0: every migration done but this release's.
		update_option( Options::DB_VERSION, '0', true );
		self::assertSame( RunResult::Finished, $runner->run() );
		self::work();
		foreach ( (array) glob( wp_get_upload_dir()['basedir'] . '/' . WpLayerRenditions::FOLDER . '/*' ) as $file ) {
			wp_delete_file( (string) $file );
		}
		$states = get_option( Options::MIGRATIONS );
		self::assertIsArray( $states );
		unset( $states['layer_renditions_1'] );
		update_option( Options::MIGRATIONS, $states, false );
		update_option( Options::DB_VERSION, '5', true );

		self::assertTrue( $runner->needed() );
		self::assertSame( RunResult::Finished, $runner->run() );
		self::assertSame( array( array( 'part' => $this->parts['deck'] ) ), self::waiting( Options::JOB_INDEX_PART ), 'the deck\'s own job, queued by the update' );

		self::assertSame( 0, self::work(), 'not due in the update\'s request (D-378)' );
		self::workAll();
		self::assertSame( 0, count( $this->service( PartRenditions::class )->unrenderedParts() ), 'made, with nobody saving the part' );
	}

	public function test_read_every_part_again_makes_the_missing_copies(): void {
		$this->service( Reindex::class )->requestReindex();
		self::work();
		self::assertSame( 0, count( $this->service( PartRenditions::class )->unrenderedParts() ) );
	}
}
