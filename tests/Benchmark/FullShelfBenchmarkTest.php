<?php
/**
 * The state route's budget on a step whose shelf is full, and on one whose cheaper parts all fail.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Hooks\CardHooks;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\BenchmarkReport;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Product_Simple;
use WP_REST_Request;

/**
 * The 1.14.0 rotation's ROT-D-1 and ROT-D-2 (D-4127, D-4128). `StateRouteBenchmarkTest`'s trucks fit two of its seven
 * deck widths, so about 143 of its 500 are offered, and its picked truck is a middling one: neither the shelf with
 * every truck on it nor the swaps that try every cheaper truck and find none was ever timed. Here 500 trucks, the
 * picked one the dearest:
 *
 * - on an 8″ deck every truck fits, so the shelf shows all 500, half sold out;
 * - on an 8.5″ deck only the picked truck fits, so the swaps try 499 cheaper trucks and offer none.
 *
 * Each is held to the state route's budget, 80 ms at p95, cold and warm (Spec, Quality bar).
 */
final class FullShelfBenchmarkTest extends IntegrationTestCase {

	use BenchmarkReport;

	/**
	 * The budget, in milliseconds, and how many requests each run times, as the state route's own benchmark has them.
	 */
	private const BUDGET   = 80.0;
	private const REQUESTS = 40;

	/**
	 * The visitor's address before the test gave its own, put back after it.
	 */
	private ?string $address = null;

	public function set_up(): void {
		parent::set_up();
		$this->address = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Kept to be put back as it was.
	}

	public function tear_down(): void {
		if ( null === $this->address ) {
			unset( $_SERVER['REMOTE_ADDR'] );
		} else {
			$_SERVER['REMOTE_ADDR'] = $this->address;
		}
		parent::tear_down();
	}

	/**
	 * A part made, indexed and put in its slot's category.
	 *
	 * @param string                $name     Its name.
	 * @param int                   $category Its category.
	 * @param int                   $price    Its price.
	 * @param array<string, string> $specs    Its specs.
	 * @param bool                  $inStock  Whether it is in stock.
	 */
	private function part( string $name, int $category, int $price, array $specs, bool $inStock = true ): int {
		$product = new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_regular_price( (string) $price );
		$product->set_stock_status( $inStock ? 'instock' : 'outofstock' );
		$product->update_meta_data( Options::META_SPECS, $specs );
		$product->save();
		wp_set_object_terms( $product->get_id(), array( $category ), 'product_cat' );
		wp_set_object_terms( $product->get_id(), array( 'bench-brand-' . ( $product->get_id() % 4 ) ), 'product_brand' );
		$this->service( SpecIndexer::class )->index( $product->get_id() );
		return $product->get_id();
	}

	/**
	 * A truck that takes decks from the narrowest to the widest given.
	 *
	 * @param string $least The narrowest deck.
	 * @param string $most  The widest.
	 * @return array<string, string>
	 */
	private static function truck( string $least, string $most ): array {
		return array(
			'axle_width'    => '8.0000',
			'deck_min'      => $least,
			'deck_max'      => $most,
			'baseplate'     => 'new_school',
			'max_wheel'     => '56.0000',
			'axle_diameter' => '8.0000',
			'set_size'      => '2',
		);
	}

	public function test_a_full_shelf_and_swaps_that_find_nothing_answer_within_the_budget(): void {
		rest_get_server();
		$this->service( StateRoute::class )->register();
		$this->service( CardHooks::class )->register();
		$this->restRoutes();

		$slots      = KitDocuments::slots();
		$categories = array();
		foreach ( $slots['slots'] as $at => $slot ) {
			$categories[ $slot['key'] ]       = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
			$slots['slots'][ $at ]['sources'] = array( 'categories' => array( $categories[ $slot['key'] ] ) );
		}
		$decks = array();
		foreach ( array( '8.0000', '8.5000' ) as $width ) {
			$decks[ $width ] = $this->part(
				'Deck ' . $width,
				$categories['deck'],
				60,
				array(
					'deck_width'   => $width,
					'deck_length'  => '32.0000',
					'hole_pattern' => 'new_school',
				)
			);
		}
		for ( $n = 0; $n < 499; $n++ ) {
			$this->part( 'Truck ' . $n, $categories['trucks'], 20 + $n % 60, self::truck( '7.8750', '8.1250' ), 0 === $n % 2 );
		}
		$picked = $this->part( 'Truck wide', $categories['trucks'], 200, self::truck( '7.5000', '9.0000' ) );
		$kit    = KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) )->get_id();

		$ask = static function ( string $width ) use ( $kit, $decks, $picked ): array {
			$request = new WP_REST_Request( 'GET', "/cbuild/v1/kits/{$kit}/state" );
			$request->set_query_params(
				array(
					'cbuild' => array(
						'deck'   => (string) $decks[ $width ],
						'trucks' => (string) $picked,
						'step'   => 'trucks',
					),
				)
			);
			$start    = hrtime( true );
			$response = rest_get_server()->dispatch( $request );
			$took     = ( hrtime( true ) - $start ) / 1e6;
			self::assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
			return array( $took, $response->get_data() );
		};

		$shapes = array(
			'full'    => array( '8.0000', '203.0.113.41', 'the trucks step with all 500 trucks offered, half sold out' ),
			'nothing' => array( '8.5000', '203.0.113.43', 'the trucks step whose 499 cheaper trucks are all hidden, so no swap' ),
		);
		$_SERVER['REMOTE_ADDR'] = $shapes['full'][1];
		$full                   = $ask( '8.0000' )[1];
		self::assertSame( 500, $full['steps'][1]['offered'], 'every truck on the shelf (ROT-D-2)' );
		$_SERVER['REMOTE_ADDR'] = $shapes['nothing'][1];
		$nothing                = $ask( '8.5000' )[1];
		self::assertSame( array( 1, 499 ), array( $nothing['steps'][1]['offered'], $nothing['steps'][1]['hidden'] ), 'the picked truck alone fits' );
		self::assertSame( array(), $nothing['swaps'], 'and no cheaper one is a swap, each tried (ROT-D-1)' );

		foreach ( $shapes as [ $width, $address, $name ] ) {
			$_SERVER['REMOTE_ADDR'] = $address;
			foreach ( array( 'cold' => true, 'warm' => false ) as $run => $flush ) {
				$times = array();
				for ( $request = 0; $request < self::REQUESTS; $request++ ) {
					if ( $flush ) {
						wp_cache_flush();
					}
					$times[] = $ask( $width )[0];
					self::beside();
				}
				$p95 = self::p95( $times );
				self::say( sprintf( 'state route, %s, %s: p95 %.1f ms, median %.1f ms, slowest %.1f ms', $name, $run, $p95, self::median( $times ), max( $times ) ) );
				self::assertLessThan( self::limit( self::BUDGET ), $p95, "The state route, {$name}, {$run}." );
			}
		}
	}
}
