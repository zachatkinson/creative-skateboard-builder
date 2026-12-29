<?php
/**
 * The state route's budget.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Adapter\WooKits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Hooks\CardHooks;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PlacedArts;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Service\IndexJobs;
use CreativeBranding\SkateboardBuilder\Service\PartRenditions;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Support\Tables;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\WooCommerceReads;
use CreativeBranding\SkateboardBuilder\Tests\Support\BenchmarkReport;
use DateTimeImmutable;
use DateTimeZone;
use WC_Product_Simple;
use WP_REST_Request;

/**
 * Spec, Quality bar: p95 server time for the state route under 80 ms with 500 candidate parts. Spec, Testing: on a
 * generated catalogue of 2,000 parts with 500 candidates in one slot, cold and warm (docs/BENCHMARK.md). Run by
 * `composer test:benchmark:integration`, with Xdebug off. CI also runs it with Redis, in its own leg (D-3731), so the
 * caps for a persistent object cache are held.
 *
 * Cold is a request that starts with an empty object cache, as every request does on a site with no persistent
 * one; warm is a request that finds the cache as the last left it. Both find a row kept of each part (D-116).
 */
final class StateRouteBenchmarkTest extends IntegrationTestCase {

	use BenchmarkReport;

	/**
	 * The visitor's address before a test gave its own, restored after it (the 1.11.0 release audit's ALL-K2-13).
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
		// The graphic tests' visitor, as the cart's and the placement's benchmarks forget it.
		if ( null !== WC()->session ) {
			WC()->session->set( GraphicKeys::SESSION, null );
		}
		parent::tear_down();
	}

	/**
	 * The budget, in milliseconds, and how many requests each run times.
	 */
	private const BUDGET   = 80.0;
	private const REQUESTS = 40;

	/**
	 * The queries a request may ask, by run. These do not move with the machine.
	 */
	private const QUERIES = array(
		// Measured at 38 once a build's state read its slots' kept parts in one query (D-3228); held at 40 (D-3461).
		'cold'  => 40,
		// The first warm request for a deck after a flush reads its kept looks and cards, one query each (D-289).
		// Measured at 14 since D-3228; held at 16 (D-3461).
		'warm'  => 16,
		// The first request after a part moves reads the kept looks and cards and keeps the part's again (D-289).
		// Measured at 38 since D-3228, as cold; held at 40, its measure and two (Zach, 14 Dec; D-3609).
		'moved' => 40,
	);

	/**
	 * The queries the review with every slot picked may ask beyond a step's: measured at 15 warm against a step's 14,
	 * and 38 cold as a step's (D-434, D-3228). Its swaps ask none of their own: each part carries its rank.
	 */
	private const REVIEW_QUERIES = 1;

	/**
	 * The round trips to the object cache each shape's request makes after the cache was emptied, each its measure on
	 * lane 3, the same in three runs (D-4197). Round trips and not misses: Redis Object Cache 3.0.1 counts a key a batched
	 * read misses twice, so batching a read raised the misses as it cut the trips (D-3745's measure, amended).
	 */
	private const EMPTIED_TRIPS = array(
		'plain' => 106,
		'move' => 106,
		'narrowed' => 106,
		'review' => 166,
		'truck' => 144,
		'three' => 108,
		'face' => 154,
		'colours' => 198,
		'packs' => 209,
		'split' => 158,
		'graphic' => 506,
		'placed' => 518,
		'placed_later' => 159,
	);

	/**
	 * The cold cap of each of 1.8.0's 3D shapes, each its measured count (Zach's call, D-2045): the review's colours
	 * read three kept readings together, one query, and their attachments; a pack of four listed wheels reads their
	 * posts, meta and terms and their kept faces, a query each, and the wheels' photos; a split pack photo reads its
	 * attachment and its kept split. Warm, each is held to the base kit's cap. From 1.9.0 the pack's listed wheels are
	 * checked as wheels of the kit on read, about one query more cold: 49 (Zach, D-2077; D-2193). From 1.11.0 a build's
	 * state reads its slots' kept parts in one query (D-3228): measured at 41, 43 and 40 cold in CI on 14 Dec, each held
	 * to its measure and two (Zach, 14 Dec; D-3609).
	 */
	private const SCENE_QUERIES = array(
		'colours' => 43,
		'packs'   => 45,
		'split'   => 42,
	);

	/**
	 * The shapes that ask with the page, so the answer carries the view and its scene, on the kit with the 3D view on.
	 */
	private const SCENES = array( 'face', 'colours', 'packs', 'split' );

	/**
	 * The shapes with the shopper's graphic placed, which ask with the page on the kit that offers one: the deck step,
	 * where the editor shows it, and the trucks step after it, where the picture's layer does (the 1.9.0 release audit's
	 * PERF-4, D-2302).
	 */
	private const PLACED = array( 'placed', 'placed_later' );

	/**
	 * The queries of the shapes with a graphic placed, cold and warm, each measured in CI on 14 Dec, once a build's state
	 * read its slots' kept parts in one query (D-3228), and held to its measure and two (Zach, 14 Dec; D-3609). They were
	 * their lane 2 counts of 8 Dec (D-2302).
	 */
	private const PLACED_QUERIES = array(
		// The deck step, 40 cold, two more than the base kit's 38; warm, 9, as the kit that offers one with none placed.
		'placed'       => array(
			'cold' => 42,
			'warm' => 11,
		),
		// The trucks step after it, the graphic in the picture's layer: 41 cold, three more; warm, the base kit's 14.
		'placed_later' => array(
			'cold' => 43,
			'warm' => 16,
		),
	);

	/**
	 * The queries a placement on the kit that offers a graphic may ask, the first with nothing kept and each after it
	 * in a drag, each its measured count on lane 1, 12 Dec: 25 and 1, where working the build out asked 35 and 8
	 * (PERF-4, D-3055). Under a persistent object cache the first asks two more, WordPress's and WooCommerce's: the
	 * graphic's post fetched by its ID apart from the query that found it, and WooCommerce's term counts read from the
	 * terms' meta once the cache that held their transient is emptied. 27 under Redis on lane 1, 15 Dec (D-3630).
	 * PlacementColdQueriesTest holds the plugin's own queries to one count under both. From WooCommerce 11.4 the first
	 * asks one more, WooCommerce's own (WooCommerceReads, D-3691), 26 on lane 3, 16 Dec.
	 */
	private const PLACING = array(
		'cold'       => 25,
		'persistent' => 2,
		'warm'       => 1,
	);

	/**
	 * How many parts each slot has: 2,000 in all, 500 of them trucks.
	 */
	private const PARTS = array(
		'deck'     => 250,
		'trucks'   => 500,
		'wheels'   => 250,
		'risers'   => 250,
		'bearings' => 250,
		'hardware' => 250,
		'grip'     => 250,
	);

	/**
	 * A slot's parts' specs, the same for each but the size, which goes round a few.
	 *
	 * @return array<string, string>
	 */
	private static function specs( string $slot, int $at ): array {
		$width = number_format( 7.75 + ( $at % 7 ) / 8, 4, '.', '' );
		switch ( $slot ) {
			case 'deck':
				return array(
					'deck_width'   => $width,
					'deck_length'  => '32.0000',
					'hole_pattern' => 'new_school',
				);
			case 'trucks':
				return array(
					'axle_width'    => $width,
					'deck_min'      => number_format( (float) $width - 0.125, 4, '.', '' ),
					'deck_max'      => number_format( (float) $width + 0.125, 4, '.', '' ),
					'baseplate'     => 'new_school',
					'max_wheel'     => '56.0000',
					'axle_diameter' => '8.0000',
					'set_size'      => '2',
				);
			case 'wheels':
				return array(
					'wheel_diameter' => number_format( 50 + $at % 8, 4, '.', '' ),
					'set_size'       => '4',
				);
			case 'risers':
				return array(
					'riser_thickness' => 0 === $at % 2 ? '0.1250' : '0.2500',
					'set_size'        => '2',
				);
			case 'bearings':
				return array(
					'bearing_bore' => '8.0000',
					'set_size'     => '8',
				);
			case 'hardware':
				return array(
					'bolt_length' => 0 === $at % 2 ? '1.0000' : '1.2500',
					'set_size'    => '8',
				);
			default:
				return array(
					'grip_width'  => '9.0000',
					'grip_length' => '33.0000',
				);
		}
	}

	/**
	 * The shop's 2,000 parts, each indexed, and the kit's slots, each fed by its parts' category.
	 *
	 * @return array{0: array<string, mixed>, 1: array<string, list<int>>}
	 */
	private function stocked(): array {
		$slots = KitDocuments::slots();
		$ids   = array();
		foreach ( $slots['slots'] as $at => $slot ) {
			$category                         = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
			$slots['slots'][ $at ]['sources'] = array( 'categories' => array( $category ) );
			for ( $n = 0; $n < self::PARTS[ $slot['key'] ]; $n++ ) {
				$product = new WC_Product_Simple();
				$product->set_name( ucfirst( $slot['key'] ) . ' ' . $n );
				$product->set_status( 'publish' );
				$product->set_regular_price( (string) ( 20 + $n % 60 ) );
				$product->update_meta_data( Options::META_SPECS, self::specs( $slot['key'], $n ) );
				$product->save();
				wp_set_object_terms( $product->get_id(), array( $category ), 'product_cat' );
				// Four brands, so the step has a brand chip to narrow by (milestone 10's shelf).
				wp_set_object_terms( $product->get_id(), array( 'bench-brand-' . ( $n % 4 ) ), 'product_brand' );
				$this->service( SpecIndexer::class )->index( $product->get_id() );
				$ids[ $slot['key'] ][] = $product->get_id();
			}
		}
		return array( $slots, $ids );
	}

	public function test_the_state_route_answers_within_80_ms_at_p95_with_500_candidates_in_a_slot(): void {
		$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
		rest_get_server();
		$this->service( StateRoute::class )->register();
		$this->service( CardHooks::class )->register();
		$this->restRoutes();

		[ $slots, $ids ] = $this->stocked();
		// The most presets a kit has, six, each worked out as a build on every answer (D-151).
		$presets = array();
		for ( $n = 0; $n < 6; $n++ ) {
			$picks = array();
			foreach ( $ids as $slot => $parts ) {
				if ( 'risers' !== $slot ) {
					$picks[ $slot ] = $parts[ $n ];
				}
			}
			$presets[] = array(
				'name'  => 'Preset ' . $n,
				'picks' => $picks,
			);
		}
		$kit = KitFactory::kit(
			'Complete',
			array(
				Options::META_KIT_SLOTS   => $slots,
				Options::META_KIT_PRESETS => array(
					'schema_version' => 1,
					'presets'        => $presets,
				),
			)
		)->get_id();
		// The same kit with its 3D view on, as a kit saved from 1.4.0 has it (D-476): a move's answer to a build with a
		// deck also measures the board's scene and looks up its textures (M14's audit, F12).
		$three = KitFactory::kit(
			'Complete in 3D',
			array(
				Options::META_KIT_SLOTS    => $slots,
				Options::META_KIT_PRESETS  => array(
					'schema_version' => 1,
					'presets'        => $presets,
				),
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'view_3d'        => true,
				),
			)
		)->get_id();
		// 1.9.0: the same kit offering the shopper's own graphic, its decks taking one (Module A, D-2160): the deck step's
		// view then carries the editor, which reads the kit's switch and the deck's.
		$own = KitFactory::kit(
			'Complete with your own graphic',
			array(
				Options::META_KIT_SLOTS    => $slots,
				Options::META_KIT_PRESETS  => array(
					'schema_version' => 1,
					'presets'        => $presets,
				),
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'own_graphic'    => true,
				),
			)
		)->get_id();
		self::assertSame( 2000, array_sum( array_map( 'count', $ids ) ) );
		// Milestone 7's plan: "the route's benchmark with layers held to 80 ms". The decks the runs pick have layer
		// images and their renditions, so each answer draws the board and reads its attachments.
		foreach ( array_slice( $ids['deck'], 0, 7 ) as $deck ) {
			$product = wc_get_product( $deck );
			$product->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( 420, 1626 ) );
			$product->update_meta_data( GraphicKeys::DECK, 'yes' );
			$product->save();
		}
		$this->service( PartRenditions::class )->make( ...array_slice( $ids['deck'], 0, 7 ) );

		// A move asks as the store does (audit 13, milestone 6): the build's own fields and the page, which add the
		// view, its brand lookup, the presets and the page's blocks. The rest ask with picks alone.
		// Milestone 10 (the spec reviewer's B4): a search with a chip and a sort, over the 500, as the shelf asks.
		$narrowed = array(
			'q'     => 'Trucks 1',
			'chips' => array( 'brand' => array( 'bench-brand-1' ) ),
			'sort'  => 'price-asc',
		);
		// Smart swaps (#135, the auditor's 1.3.0 should-fix 2): a review with every slot but the deck picked, each at a
		// middling price, so each has parts for less and dearer to try; and the trucks step with a truck picked.
		$picked = array();
		foreach ( $ids as $slot => $parts ) {
			if ( 'deck' !== $slot ) {
				$picked[ $slot ] = $parts[30];
			}
		}
		$swapping = array(
			'review' => array( $picked, 'review' ),
			'truck'  => array( array( 'trucks' => $ids['trucks'][30] ), 'trucks' ),
			'face'   => array( array( 'wheels' => $ids['wheels'][30] ), 'wheels' ),
			// The 1.8.0 release audit's PERF-1: the review with the trucks', the bolts' and the bearings' colours read from
			// their photos (D-1953), and the wheels step with a pack of listed wheels or a pack's photo split (D-1954).
			'colours' => array( $picked, 'review' ),
			'packs'   => array( array( 'wheels' => $ids['wheels'][31] ), 'wheels' ),
			'split'   => array( array( 'wheels' => $ids['wheels'][36] ), 'wheels' ),
			// The deck step of the base kit, with the page, as the graphic's below asks it: its baseline, logged beside it
			// with no limit of its own (D-2451).
			'base_deck' => array( array(), 'deck' ),
			// The deck step of the kit that offers a graphic, with the page, so the view carries the editor.
			'graphic' => array( array(), 'deck' ),
			// PERF-4 (D-2302): the shopper's graphic placed, on the deck step and on the trucks step after it.
			'placed'       => array( array(), 'deck' ),
			'placed_later' => array( array( 'trucks' => $ids['trucks'][30] ), 'trucks' ),
		);
		// The release audit's PERF-6 (D-1778): with the 3D view on and wheels picked, the scene reads the wheels' face
		// from their photo, as a shop's wheels have one.
		$wheel = wc_get_product( $ids['wheels'][30] );
		$wheel->set_image_id( LayerFiles::wheel() );
		$wheel->save();
		foreach ( array( 'trucks', 'hardware', 'bearings' ) as $slot ) {
			$product = wc_get_product( $ids[ $slot ][30] );
			$product->set_image_id( LayerFiles::attachment( 400, 400, false ) );
			$product->save();
		}
		$treads = array( array( 200, 30, 40 ), array( 30, 90, 200 ), array( 40, 160, 60 ), array( 230, 200, 30 ) );
		$listed = array_slice( $ids['wheels'], 32, 4 );
		foreach ( $listed as $at => $listing ) {
			$product = wc_get_product( $listing );
			$product->set_image_id( LayerFiles::wheels( array( $treads[ $at ] ) ) );
			$product->save();
		}
		$pack = wc_get_product( $ids['wheels'][31] );
		$pack->update_meta_data( PackMeta::KEY, array( 'wheels' => $listed, 'mixed' => true ) );
		$pack->save();
		$split = wc_get_product( $ids['wheels'][36] );
		$split->update_meta_data( PackMeta::KEY, array( 'wheels' => array(), 'mixed' => true ) );
		$split->set_image_id( LayerFiles::wheels( $treads, 2, 2 ) );
		$split->save();
		$ask      = static function ( int $deck, bool $move = false, bool $narrow = false, string $swap = '', ?int $on = null ) use ( $kit, $narrowed, $swapping ): array {
			$on    ??= $kit;
			$request = new WP_REST_Request( 'GET', "/cbuild/v1/kits/{$on}/state" );
			[ $more, $step ] = $swapping[ $swap ] ?? array( array(), '' );
			if ( '' !== $swap ) {
				// As a swap's link or the review's own reaches the route: the build's own fields, every pick and the step.
				// The wheels with their photo ask as a move does, with the page, so the answer carries the view and its scene.
				$request->set_query_params( array( 'cbuild' => array_map( 'strval', array( 'deck' => $deck ) + $more ) + array( 'step' => $step ) ) + ( in_array( $swap, array( 'base_deck', 'graphic', ...self::SCENES, ...self::PLACED ), true ) ? array( 'page' => $on ) : array() ) );
			} else {
				$request->set_query_params(
					( $move ? array(
						'cbuild' => array(
							'deck' => (string) $deck,
							'step' => 'trucks',
						),
						'page'   => $on,
					) : array(
						'picks' => array( 'deck' => $deck ),
						'step'  => 'trucks',
					) ) + ( $narrow ? $narrowed : array() )
				);
			}
			$queries  = get_num_queries();
			$start    = hrtime( true );
			$response = rest_get_server()->dispatch( $request );
			$took     = ( hrtime( true ) - $start ) / 1e6;
			self::assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
			return array( $took, get_num_queries() - $queries, $response->get_data() );
		};

		// The answer is the one the budget is about: 500 trucks judged, some offered and the rest hidden with why.
		$first = $ask( $ids['deck'][0] )[2];
		self::assertSame( 500, $first['steps'][1]['offered'] + $first['steps'][1]['hidden'] );
		self::assertGreaterThan( 24, $first['steps'][1]['offered'] );
		self::assertGreaterThan( 24, $first['steps'][1]['hidden'] );
		self::assertCount( 24, $first['options'] );
		self::assertNotNull( $first['options'][0]['card'] );
		self::assertCount( 6, $first['presets'] );
		self::assertGreaterThan( 0, $first['presets'][0]['total']['amount'] );
		self::assertCount( 1, $first['picture']['layers'], 'the deck drawn as a layer' );
		self::assertNotSame( array(), $first['picture']['layers'][0]['image']['sources'] ?? array(), 'from its renditions' );

		$view = $ask( $ids['deck'][0], true )[2];
		self::assertSame( 'Step 2 of 7: Trucks', $view['view']['title'] ?? null, 'a move answers with the view' );
		self::assertNull( $view['view']['scene'] ?? null, 'no scene where the 3D view is off' );
		self::assertNotNull( $ask( $ids['deck'][0], true, false, '', $three )[2]['view']['scene'] ?? null, 'and the scene where it is on' );
		// #89: a move's answer as JSON, whole and as the store asks for it, its view alone (`_fields=view`): the raw
		// shelf and options repeated the step's cards beside the view's own.
		$sized = static function ( array $query ) use ( $kit ): int {
			$request = new WP_REST_Request( 'GET', "/cbuild/v1/kits/{$kit}/state" );
			$request->set_query_params( $query );
			$server   = rest_get_server();
			$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( $server->dispatch( $request ) ), $server, $request );
			return strlen( (string) wp_json_encode( $server->response_to_data( $response, false ) ) );
		};
		$moving  = array(
			'cbuild' => array(
				'deck' => (string) $ids['deck'][0],
				'step' => 'trucks',
			),
			'page'   => $kit,
		);
		$whole   = $sized( $moving );
		$trimmed = $sized( $moving + array( '_fields' => 'view' ) );
		self::say( sprintf( 'state route, a move\'s answer on a step of 500 candidates: %s bytes whole, %s bytes as the store asks for it (#89)', number_format( $whole ), number_format( $trimmed ) ) );
		self::assertLessThan( $whole, $trimmed, 'the store asks for less than the whole answer' );
		$found = $ask( $ids['deck'][0], false, true )[2];
		self::assertSame( 'Trucks 1', $found['shelf']['query'] ?? null, 'the search is the one asked' );
		self::assertSame( 'price-asc', $found['shelf']['sort'] ?? null );
		self::assertGreaterThan( 0, $found['shelf']['matching'] ?? 0, 'it finds trucks of the brand chosen' );
		self::assertLessThan( $first['shelf']['matching'] ?? 0, $found['shelf']['matching'] ?? 0, 'fewer than the step lists without it' );
		$review = $ask( $ids['deck'][0], false, false, 'review' )[2];
		self::assertSame( 'review', $review['step'] ?? null, 'the review is the step answered' );
		self::assertNotSame( array(), $review['swaps'], 'the review offers swaps' );
		self::assertNotSame( array(), $ask( $ids['deck'][0], false, false, 'truck' )[2]['swaps'], 'the picked truck offers its swaps' );
		self::assertNotNull( $ask( $ids['deck'][0], false, false, 'face', $three )[2]['view']['scene']['wheels']['face'] ?? null, 'the wheels\' face is read from their photo' );
		$coloured = $ask( $ids['deck'][0], false, false, 'colours', $three )[2]['view']['scene'] ?? array();
		self::assertSame( array( true, true, true ), array( isset( $coloured['trucks']['color'] ), isset( $coloured['bolts']['color'] ), isset( $coloured['bearings']['color'] ) ), 'the colours are read from the photos' );
		self::assertCount( 4, $ask( $ids['deck'][0], false, false, 'packs', $three )[2]['view']['scene']['wheels']['faces'] ?? array(), 'the pack\'s faces, from its listed wheels' );
		self::assertCount( 4, $ask( $ids['deck'][0], false, false, 'split', $three )[2]['view']['scene']['wheels']['faces'] ?? array(), 'the pack\'s faces, split from its photo' );
		self::assertTrue( $ask( $ids['deck'][0], false, false, 'graphic', $own )[2]['view']['graphic']['shown'] ?? false, 'the deck step carries the editor' );
		$shapes = array(
			'plain'    => array( false, false, '' ),
			'move'     => array( true, false, '' ),
			'narrowed' => array( false, true, '' ),
			'review'   => array( false, false, 'review' ),
			'truck'    => array( false, false, 'truck' ),
			'three'    => array( true, false, '' ),
			'face'     => array( false, false, 'face' ),
			'colours'  => array( false, false, 'colours' ),
			'packs'    => array( false, false, 'packs' ),
			'split'    => array( false, false, 'split' ),
			'base_deck'    => array( false, false, 'base_deck' ),
			'graphic'  => array( false, false, 'graphic' ),
			'placed'       => array( false, false, 'placed' ),
			'placed_later' => array( false, false, 'placed_later' ),
		);
		foreach ( $shapes as $shape => [ $move, $narrow, $swap ] ) {
			if ( 'placed' === $shape ) {
				// From here on, a visitor's graphic, 2,550 by 9,600 pixels, placed on the kit's deck as the editor's Fit to
				// deck would keep it.
				add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
				WC()->initialize_session();
				WC()->session->set( GraphicKeys::SESSION, '0123456789abcdef0123456789abcdef' );
				$this->service( GraphicStore::class )->add( new Graphic( 'abcdefabcdefabcdefabcdefabcdef34', GraphicOwner::session( '0123456789abcdef0123456789abcdef' )->key, GraphicType::Png, 2550, 9600, 1000, new DateTimeImmutable( '2026-12-08 12:00:00', new DateTimeZone( 'UTC' ) ), 0 ) );
				$this->service( PlacedArts::class )->keep( $own, 'abcdefabcdefabcdefabcdefabcdef34', '0,0,215900,0' );
				self::assertTrue( $ask( $ids['deck'][0], false, false, 'placed', $own )[2]['view']['graphic']['shown'] ?? false, 'the editor shows the placed graphic' );
			}
			$on = in_array( $shape, array( 'three', ...self::SCENES ), true ) ? $three : ( in_array( $shape, array( 'graphic', ...self::PLACED ), true ) ? $own : $kit );
			// Each shape from an address of its own: the runs are as many requests as one address may make in a minute.
			$_SERVER['REMOTE_ADDR'] = array(
				'plain'    => '203.0.113.7',
				'move'     => '203.0.113.9',
				'narrowed' => '203.0.113.11',
				'review'   => '203.0.113.13',
				'truck'    => '203.0.113.15',
				'three'    => '203.0.113.17',
				'face'     => '203.0.113.19',
				'colours'  => '203.0.113.23',
				'packs'    => '203.0.113.25',
				'split'    => '203.0.113.27',
				'base_deck'    => '203.0.113.35',
				'graphic'  => '203.0.113.29',
				'placed'       => '203.0.113.31',
				'placed_later' => '203.0.113.33',
			)[ $shape ];
			// The parts table as a shop's is between changes: each deck's answer asked once, so its looks and cards are
			// kept beside their facts, as the facts were by the first answer (D-289). "Cold" empties the object cache
			// alone; the first request after a change is timed below.
			foreach ( array_slice( $ids['deck'], 0, 7 ) as $deck ) {
				$ask( $deck, $move, $narrow, $swap, $on );
			}
			// A site with a persistent object cache has a third request: the first after its cache was emptied (a flush, a
			// deploy), held by its round trips to the object cache and not by its time (D-3745, D-4197).
			$runs = array( 'cold' => true, 'warm' => false ) + ( wp_using_ext_object_cache() ? array( 'emptied' => true ) : array() );
			foreach ( $runs as $run => $flush ) {
				$times   = array();
				$queries = array();
				$missed  = array();
				$trips   = array();
				for ( $request = 0; $request < self::REQUESTS; $request++ ) {
					if ( $flush ) {
						// A request on a site with no persistent object cache starts with nothing kept. On a site with one, the
						// first request of a PHP process starts with the runtime's cache empty and the persistent cache as the
						// requests before it left it; only an emptied persistent cache is empty too (D-3745). Core's own cache
						// answers wp_cache_flush_runtime() with wp_cache_flush() (wp-includes/cache.php:280), and Redis Object
						// Cache's with `flush_runtime()`, which empties its in-process array alone (object-cache.php:1656).
						'emptied' === $run || ! wp_using_ext_object_cache() ? wp_cache_flush() : wp_cache_flush_runtime();
					}
					$misses           = (int) ( $GLOBALS['wp_object_cache']->cache_misses ?? 0 );
					$calls            = (int) ( $GLOBALS['wp_object_cache']->cache_calls ?? 0 );
					[ $took, $asked ] = $ask( $ids['deck'][ $request % 7 ], $move, $narrow, $swap, $on );
					$missed[]         = (int) ( $GLOBALS['wp_object_cache']->cache_misses ?? 0 ) - $misses;
					$trips[]          = (int) ( $GLOBALS['wp_object_cache']->cache_calls ?? 0 ) - $calls;
					$times[]          = $took;
					$queries[]        = $asked;
					// The runner timed beside each request, so the limit reads it as it was while the series ran (D-3527).
					self::beside();
				}
				$p95 = self::p95( $times );
				$name = array(
					'plain'    => '',
					'move'     => 'a move, ',
					'narrowed' => 'a search with a chip and a sort, ',
					'review'   => 'the review with six slots picked and their swaps, ',
					'truck'    => 'the trucks step with a truck picked and its swaps, ',
					'three'    => 'a move with the 3D view on, ',
					'face'     => 'the wheels step with the 3D view on and wheels with a photo picked, ',
					'colours'  => 'the review with the 3D view on and the trucks, bolts and bearings coloured from their photos, ',
					'packs'    => 'the wheels step with the 3D view on and a pack of four listed wheels picked, ',
					'split'    => 'the wheels step with the 3D view on and a pack whose photo is split picked, ',
					'base_deck'    => 'the deck step of the base kit, the graphic\'s baseline, ',
					'graphic'  => 'the deck step of a kit that offers a graphic, its deck taking one, ',
					'placed'       => 'the deck step with the shopper\'s graphic placed, ',
					'placed_later' => 'the trucks step after the deck with the shopper\'s graphic placed, ',
				)[ $shape ] . $run;
				self::say( sprintf( 'state route, %s, 500 candidates in the step, 2,000 parts in the kit: p95 %.1f ms, median %.1f ms, slowest %.1f ms, %d queries at most, %d cache misses and %d round trips at most', $name, $p95, self::median( $times ), max( $times ), max( $queries ), max( $missed ), max( $trips ) ) );
				if ( 'base_deck' === $shape ) {
					// Logged alone, to read the graphic's deck step against: the base kit's shapes above hold the limits.
					continue;
				}
				$kind = 'emptied' === $run ? 'cold' : $run;
				self::assertLessThanOrEqual( self::PLACED_QUERIES[ $shape ][ $kind ] ?? ( 'cold' === $kind && isset( self::SCENE_QUERIES[ $shape ] ) ? self::SCENE_QUERIES[ $shape ] : self::QUERIES[ $kind ] + ( in_array( $shape, array( 'review', 'colours' ), true ) ? self::REVIEW_QUERIES : 0 ) ), max( $queries ), "The state route's queries, {$name}." );
				if ( 'emptied' === $run ) {
					// Its time is printed: its round trips to the server are what make it slow, and are counted (D-4197).
					self::assertLessThanOrEqual( self::EMPTIED_TRIPS[ $shape ], max( $trips ), "The state route's round trips to the object cache, {$name}." );
					continue;
				}
				self::assertLessThan( self::limit( self::BUDGET ), $p95, "The state route, {$name}." );
			}
		}

		// A part moves, as an order's stock does: its row alone is read again, inside the budget (D-116).
		// Another visitor's address: the three runs together are more requests than one address may make in a minute.
		$_SERVER['REMOTE_ADDR'] = '203.0.113.8';
		$times = array();
		$moved = array();
		// As many requests as the two runs above, so that its 95th percentile is the same statistic as theirs: of 20, it
		// was the second slowest, and one slow request on a shared runner decided it (D-123).
		foreach ( array_slice( $ids['trucks'], 0, self::REQUESTS ) as $truck ) {
			wc_update_product_stock( $truck, 3, 'set' );
			wp_cache_flush();
			[ $took, $asked ] = $ask( $ids['deck'][0] );
			$times[]          = $took;
			$moved[]          = $asked;
			self::beside();
		}
		self::say( sprintf( 'state route, the first request after one part moves: p95 %.1f ms, median %.1f ms, slowest %.1f ms, %d queries at most', self::p95( $times ), self::median( $times ), max( $times ), max( $moved ) ) );
		self::assertLessThanOrEqual( self::QUERIES['moved'], max( $moved ), 'The state route\'s queries, after one part moves.' );
		self::assertLessThan( self::limit( self::BUDGET ), self::p95( $times ), 'The state route, after one part moves.' );

		// Three requests, each with nothing in the object cache: the median's time and the most queries of the three.
		$thrice = static function ( int $deck ) use ( $ask ): array {
			$times = array();
			$most  = 0;
			for ( $n = 0; $n < 3; $n++ ) {
				wp_cache_flush();
				[ $times[], $asked ] = $ask( $deck );
				$most                = max( $most, $asked );
			}
			return array( self::median( $times ), $most );
		};

		// The release audit's PERF-3 (D-1778): a row is believed for one to two hours (D-116), so on a quiet shop the
		// first request into a step after two idle hours reads every candidate again. Not held to the budget, as the
		// request with nothing kept below is not; printed so that it is known, and the request after it is held.
		$_SERVER['REMOTE_ADDR'] = '203.0.113.21';
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The benchmark ages every row by two hours, as an idle spell would.
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET read_at = read_at - %d', Tables::parts(), 2 * HOUR_IN_SECONDS ) );
		wp_cache_flush();
		[ $took, $asked ] = $ask( $ids['deck'][0] );
		self::say( sprintf( 'state route, the first request after two idle hours, every row aged: %.1f ms, %d queries', $took, $asked ) );
		// ALL-L-4 (Zach, 12 Dec, D-3057): the median of three cold requests, where one request was held to a budget
		// set for a 95th percentile and one slow request on a busy runner failed it.
		[ $took, $asked ] = $thrice( $ids['deck'][0] );
		self::assertLessThanOrEqual( self::QUERIES['cold'], $asked, 'The state route\'s queries, the request after the aged rows were read again.' );
		self::assertLessThan( self::limit( self::BUDGET ), $took, 'The state route, the request after the aged rows were read again.' );

		// Not held to the budget, and printed so that it is known: the first request in a price context no one has
		// asked in, or after a plugin says every part changed, reads every part from the shop.
		$this->service( Kits::class )->forget();
		wp_cache_flush();
		[ $took, $asked ] = $ask( $ids['deck'][0] );
		self::say( sprintf( 'state route, with nothing kept, 2,000 parts read from the shop: %.1f ms, %d queries', $took, $asked ) );
		[ $took, $asked ] = $thrice( $ids['deck'][0] );
		self::assertLessThanOrEqual( self::QUERIES['cold'], $asked, 'The state route\'s queries, the request after it.' );
		self::assertLessThan( self::limit( self::BUDGET ), $took, 'The request after it.' );

		// Issue #28: a reindex forgets every part's row, a batch at a time, and writes each batch's rows again itself.
		// The first request after it is held as any other is: it reads rows, and loads no product for a slot's parts.
		$jobs = $this->service( IndexJobs::class );
		$jobs->requestReindex();
		$batches = array();
		do {
			wp_cache_flush();
			$start     = hrtime( true );
			$jobs->runReindex();
			$batches[] = ( hrtime( true ) - $start ) / 1e6;
			$state     = $jobs->state();
		} while ( null !== $state && $state->isRunning() );
		self::assertSame( ReindexState::DONE, $state?->phase );
		// As the request the batch ran in ends.
		$kits = $this->service( Kits::class );
		self::assertInstanceOf( WooKits::class, $kits );
		$kits->settle();
		[ $took, $asked ] = $thrice( $ids['deck'][0] );
		self::say( sprintf( 'state route, cold after a reindex of 2,000 parts, the median of three: %.1f ms, %d queries at most; the reindex wrote the rows in %d batches, %.2f s in all, a batch %.0f ms at its slowest', $took, $asked, count( $batches ), array_sum( $batches ) / 1000, max( $batches ) ) );
		self::assertLessThanOrEqual( self::QUERIES['cold'], $asked, 'The state route\'s queries, first after a reindex.' );
		self::assertLessThan( self::limit( self::BUDGET ), $took, 'The state route, first after a reindex.' );
		// ALL-L-4 (D-2958): scaled on a shared runner as the route's budget is, where a bare second was held before.
		self::assertLessThan( self::limit( 1000 ), max( $batches ), 'a batch is one request of the queue\'s' );
	}

	// The release audit's PERF-4 (D-3055): a placement checks that the deck is one the kit's deck step offers, once
	// for each of a drag's, one every 150 ms. It worked the whole build out to learn it, every slot's parts read and
	// walked; it reads the one deck. Cold, as the first of a drag is, and the ones after it. Held by its queries,
	// which do not move with the machine; the time is printed.
	public function test_a_placement_on_a_kit_of_2000_parts_reads_the_one_deck(): void {
		[ $slots, $ids ] = $this->stocked();
		$own             = KitFactory::kit(
			'Complete with your own graphic',
			array(
				Options::META_KIT_SLOTS    => $slots,
				Options::META_KIT_SETTINGS => array(
					'schema_version' => 1,
					'own_graphic'    => true,
				),
			)
		)->get_id();
		$deck            = wc_get_product( $ids['deck'][0] );
		$deck->update_meta_data( GraphicKeys::DECK, 'yes' );
		$deck->save();
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		WC()->initialize_session();
		WC()->session->set( GraphicKeys::SESSION, '0123456789abcdef0123456789abcdef' );
		$this->service( GraphicStore::class )->add( new Graphic( 'abcdefabcdefabcdefabcdefabcdef34', GraphicOwner::session( '0123456789abcdef0123456789abcdef' )->key, GraphicType::Png, 2550, 9600, 1000, new DateTimeImmutable( '2026-12-08 12:00:00', new DateTimeZone( 'UTC' ) ), 0 ) );
		// The parts' rows as a shop's are between changes, kept by the answer the editor opened on.
		self::assertNotNull( $this->service( BuildState::class )->of( $own, array( 'deck' => $ids['deck'][0] ) ) );
		$placing = $this->service( ArtPlacing::class );
		$place   = static function ( int $step ) use ( $placing, $own, $ids ): array {
			$before  = get_num_queries();
			$started = hrtime( true );
			$placed  = $placing->place( $own, $ids['deck'][0], 'abcdefabcdefabcdefabcdefabcdef34', new Placement( 254 * $step, 2540 * $step, 215900 - 1270 * $step, $step ) );
			$took    = ( hrtime( true ) - $started ) / 1e6;
			self::assertSame( $ids['deck'][0], $placed?->deck, 'placed on the deck' );
			return array( $took, get_num_queries() - $before );
		};
		// The visitor's session stored, as a visitor with a graphic's is, so its save is one query whatever an earlier
		// test left in the process's session handler (PlacementColdQueriesTest, D-3691).
		WC()->session->set_customer_session_cookie( true );
		WC()->session->set( 'cbuild_stored_before_the_placement', uniqid( '', true ) );
		WC()->session->save_data();
		wp_cache_flush();
		[ $first, $cold ] = $place( 1 );
		$times            = array();
		$warm             = array();
		for ( $step = 2; $step <= 31; ++$step ) {
			[ $times[], $warm[] ] = $place( $step );
		}
		self::say( sprintf( 'a placement on the kit of 2,000 parts, the first with nothing kept: %.1f ms, %d queries; the 30 after it: median %.1f ms, slowest %.1f ms, %d queries at most', $first, $cold, self::median( $times ), max( $times ), max( $warm ) ) );
		self::assertNull( $placing->place( $own, $ids['trucks'][0], 'abcdefabcdefabcdefabcdefabcdef34', new Placement( 0, 0, 215900, 0 ) ), 'a truck is no deck of the kit\'s' );
		$cap = self::PLACING['cold'] + ( wp_using_ext_object_cache() ? self::PLACING['persistent'] : 0 ) + WooCommerceReads::on_first_data_store( WC()->version );
		self::assertLessThanOrEqual( $cap, $cold, 'A placement\'s queries, with nothing kept.' );
		self::assertLessThanOrEqual( self::PLACING['warm'], max( $warm ), 'A placement\'s queries, in a drag.' );
	}
}
