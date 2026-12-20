<?php
/**
 * The state route's queries.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments as StoredDocuments;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartCards;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;

/**
 * Spec, Performance: the route asks the same number of queries however many parts a step has, a guest's
 * geolocation is looked up once, and a saved photo is read by the index job, never decoded by the route.
 *
 * Through the route, {@see StateRoute}; from StateRouteTest, split by job (D-3466).
 */
final class StateRouteQueriesTest extends StateRouteCase {

	/**
	 * With the kit's 3D view off and on: with it on, each answer to a build with a deck also measures its scene and
	 * looks up its textures (M14's audit, F12).
	 *
	 * @return array<string, array{bool}>
	 */
	public static function threeViews(): array {
		return array(
			'3D view off' => array( false ),
			'3D view on'  => array( true ),
		);
	}

	/**
	 * A cold review's queries with more read from photos: as many more as measured with no persistent object cache;
	 * with one, "cold" empties the whole cache, so at most that many, the photos' posts and meta among them.
	 *
	 * @param int    $before The cold review's queries before.
	 * @param int    $after  Its queries after.
	 * @param int    $more   How many more, measured.
	 * @param string $what   What was added.
	 */
	private static function photoCold( int $before, int $after, int $more, string $what, int $cached = 0 ): void {
		// An emptied persistent cache reads the photos' posts and meta, two queries where the plain site's kept
		// readings take one: `$cached` is that extra (D-2070, Zach's call on 6 Dec).
		if ( wp_using_ext_object_cache() ) {
			self::assertLessThanOrEqual( $before + $more + $cached, $after, $what );
			return;
		}
		self::assertSame( $before + $more, $after, $what );
	}

	// The auditor's should-fix 8, milestone 4: the plan promised a query count on the route, and only the benchmark's
	// time would have noticed a query for each option.
	/**
	 * @dataProvider threeViews
	 *
	 * @param bool $three Whether the kits' 3D view is on.
	 */
	public function test_the_route_asks_the_same_number_of_queries_however_many_parts_a_step_has( bool $three ): void {
		// The most requests a minute the shop may allow: past it, the setting falls back to the default, 120.
		$this->terms( BuildTerms::RATE_MAX );
		$settings = $three ? array(
			'schema_version' => 1,
			'view_3d'        => true,
		) : null;
		if ( $three ) {
			$kit = wc_get_product( $this->kit );
			StoredDocuments::write( $kit, Options::META_KIT_SETTINGS, $settings );
			$kit->save();
		}
		$decks = (int) wp_get_object_terms( $this->parts['deck 8.0'], 'product_cat', array( 'fields' => 'ids' ) )[0];
		$count = function ( bool $cold, array $query = array() ): int {
			// Once for whatever is read the first time a part is met, then the request that is counted.
			$this->ask( $query );
			if ( $cold ) {
				// As on a site with no persistent object cache: nothing of the last request is in memory.
				wp_cache_flush();
			}
			// All but the limit's own count, which is two writes or four by whether its row's end moved a second on.
			$asked = 0;
			$watch = static function ( string $query ) use ( &$asked ): string {
				if ( ! str_contains( $query, 'cbuild_rate_' ) ) {
					++$asked;
				}
				return $query;
			};
			add_filter( 'query', $watch );
			self::assertSame( 200, $this->ask( $query )->get_status() );
			remove_filter( 'query', $watch );
			return $asked;
		};
		// What the store sends on every move: the build's own fields and the page, which add the view, its brand
		// lookup, the presets and the page's blocks (audit 13, milestone 6).
		$moved = fn( bool $cold ): int => $count(
			$cold,
			array(
				'cbuild' => array( 'step' => 'deck' ),
				'page'   => $this->kit,
			)
		);
		// Each deck with a layer image of its own, so the deck step draws a board for each card it lists (D-308): the
		// interim audit of milestone 11 found the decks here had none, so that path never ran.
		$layered = static function ( int $deck ): void {
			$product = wc_get_product( $deck );
			$product->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( 54, 204 ) );
			$product->save();
		};
		// The saves' own request ends, and forgets the cards they moved, before a shopper's comes: in one process, the
		// first read of a card would forget them, and the looks read beside it, part way through the request counted.
		$settled = function (): void {
			$cards = $this->service( PartCards::class );
			self::assertInstanceOf( WooPartCards::class, $cards );
			$cards->settle();
		};
		$more = function ( int $upTo ) use ( $decks, $layered, $settled ): void {
			for ( $at = count( $this->parts ); $at < $upTo; $at++ ) {
				$this->parts[ 'deck ' . $at ] = $this->part( 'Deck ' . $at, '65', array( 'deck_width' => '8.2500' ), $decks );
				$layered( $this->parts[ 'deck ' . $at ] );
				// Each with a review, so each card has a rating, read with the products the cards already load (#137).
				self::review( $this->parts[ 'deck ' . $at ], 4, $at );
			}
			$settled();
		};
		$layered( $this->parts['deck 8.0'] );
		$layered( $this->parts['deck 8.5'] );
		// A deck made in two widths, picked in 8.0: asking for 8.25 moves it to its 8.25 (#81), which builds a second
		// shelf and a second state (the auditor's 1.1.0 minor 6).
		$parent = new \WC_Product_Variable();
		$parent->set_name( 'Two widths' );
		$parent->set_status( 'publish' );
		$parent->save();
		// One board for both widths, on the parent: the two are one look, as variations sharing a picture are.
		$layered( $parent->get_id() );
		wp_set_object_terms( $parent->get_id(), array( $decks ), 'product_cat' );
		$widths = array();
		foreach ( array( '8.0000', '8.2500' ) as $width ) {
			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $parent->get_id() );
			$variation->set_status( 'publish' );
			$variation->set_regular_price( '65' );
			$variation->set_attributes( array( 'width' => $width ) );
			$variation->update_meta_data( Options::META_SPECS, array( 'deck_width' => $width ) );
			$variation->save();
			$this->service( SpecIndexer::class )->index( $variation->get_id() );
			$widths[ $width ] = $variation->get_id();
		}
		$widen   = array(
			'cbuild' => array(
				'deck'   => (string) $widths['8.0000'],
				'step'   => 'deck',
				'_width' => '8.25in',
			),
			'page'   => $this->kit,
		);
		$widened = fn( bool $cold ): int => $count( $cold, $widen );

		// Fewer decks than a step lists, so each one added is another card and another board.
		$more( 10 );
		self::assertSame( array( $widths['8.2500'] ), array_column( array_filter( $this->answer( $widen )['steps'], static fn( array $step ): bool => 'deck' === $step['slot'] ), 'picked' ), 'the width moves the deck' );
		$few = array( $count( false ), $count( true ), $moved( false ), $moved( true ), $widened( false ), $widened( true ) );
		self::assertNotNull( $this->answer()['options'][0]['board'] ?? null, 'a deck\'s card draws its board' );
		self::assertSame( $three, null !== ( $this->answer( $widen )['view']['scene'] ?? null ), 'the scene is measured where the 3D view is on' );
		$rated = array_filter( array_column( array_column( array_column( $this->answer( array( 'width' => '8.25in' ) )['shelf']['looks'], 'part' ), 'card' ), 'rating' ) );
		self::assertNotSame( array(), $rated, 'the cards counted have their ratings' );

		// More parts than a step lists, and then twice as many.
		$more( 30 );
		$warm      = $count( false );
		$cold      = $count( true );
		$movedWarm = $moved( false );
		$movedCold = $moved( true );
		$widenWarm = $widened( false );
		$widenCold = $widened( true );
		// A step lists 30 looks at most, so past that the boards drawn stop growing: it is eight decks against thirty
		// that shows a query for each board.
		self::assertSame( $few, array( $warm, $cold, $movedWarm, $movedCold, $widenWarm, $widenCold ), 'eight decks or thirty, each with its board' );
		$more( 60 );
		self::assertSame( $warm, $count( false ), 'warm' );
		self::assertSame( $cold, $count( true ), 'cold' );
		self::assertSame( $movedWarm, $moved( false ), 'a move, warm' );
		self::assertSame( $movedCold, $moved( true ), 'a move, cold' );
		self::assertSame( $widenWarm, $widened( false ), 'a deck moved to a new width, warm' );
		self::assertSame( $widenCold, $widened( true ), 'a deck moved to a new width, cold' );
		self::assertLessThanOrEqual( 15, $warm, 'warm' );
		self::assertLessThanOrEqual( 60, $cold, 'cold' );
		self::assertLessThanOrEqual( 15, $movedWarm, 'a move, warm' );
		self::assertLessThanOrEqual( 60, $movedCold, 'a move, cold' );

		// The review with every slot picked, where smart swaps are worked out (the auditor's 1.3.0 should-fix 2 and 7):
		// the wheels' parts to try grow, some ranked, and the review asks as many queries at each size, warm and cold.
		$whole     = $this->whole( null, null, $settings );
		$this->kit = $whole['kit'];
		$review    = array( 'cbuild' => array_map( 'strval', $whole['picks'] ) + array( 'step' => 'review' ) );
		// Each size asked once before it is counted: the parts just saved move WooCommerce's term counts, whose transient
		// the first cold request after writes with its timeout, two queries that are WooCommerce's and not the review's.
		$reviewed  = function ( bool $cold ) use ( $count, $review ): int {
			$count( $cold, $review );
			return $count( $cold, $review );
		};
		$added     = 0;
		$wheels    = function ( int $upTo ) use ( &$added, $settled ): void {
			for ( ; $added < $upTo; $added++ ) {
				// For less and dearer than the 10 picked, every third ranked.
				$wheel = $this->wheels( 'Wheels ' . $added, 0 === $added % 2 ? '8' : '12' );
				if ( 0 === $added % 3 ) {
					$product = wc_get_product( $wheel );
					$product->update_meta_data( Options::META_RANK, (string) ( $added + 1 ) );
					$product->save();
				}
			}
			$settled();
		};
		$wheels( 3 );
		self::assertNotSame( array(), $this->answer( $review )['swaps'], 'the review offers swaps' );
		self::assertSame( $three, null !== ( $this->answer( $review )['view']['scene'] ?? null ), 'and on the review' );
		$sizes = array( $reviewed( false ), $reviewed( true ) );
		$wheels( 15 );
		self::assertSame( $sizes, array( $reviewed( false ), $reviewed( true ) ), 'the review, 4 wheels or 16' );
		$wheels( 45 );
		self::assertSame( $sizes, array( $reviewed( false ), $reviewed( true ) ), 'the review, 4 wheels or 46' );
		if ( ! $three ) {
			return;
		}
		// The release audit's PERF-6 (D-1778): the wheels picked with a photo of their face, as a shop's are. The
		// scene's face is read from the photo: warm, that costs the answer nothing; cold, one query for the face kept for
		// the photo, where its post, its meta and the reading were three; none with an object cache.
		$photo   = LayerFiles::wheel();
		$product = wc_get_product( $whole['picks']['wheels'] );
		$product->set_image_id( $photo );
		$product->save();
		$settled();
		self::assertNotNull( $this->answer( $review )['view']['scene']['wheels']['face'] ?? null, 'the wheels\' face is drawn from their photo' );
		$without = array( $reviewed( false ), $reviewed( true ) );
		$product = wc_get_product( $whole['picks']['wheels'] );
		$product->set_image_id( 0 );
		$product->save();
		$settled();
		self::assertNull( $this->answer( $review )['view']['scene']['wheels']['face'] ?? null, 'no photo, no face' );
		[ $warm, $cold ] = array( $reviewed( false ), $reviewed( true ) );
		self::assertSame( $warm, $without[0], 'the face costs a warm review no query' );
		if ( wp_using_ext_object_cache() ) {
			// With a persistent object cache, "cold" empties the whole cache, the kept face with it: at most the photo's
			// post and meta are read again, which a shop's cache holds between requests.
			self::assertLessThanOrEqual( $cold + 2, $without[1], 'and a cold one, its cache emptied, the photo\'s post and meta at most' );
		} else {
			self::assertSame( $cold + 1, $without[1], 'and a cold one the face kept for its photo alone' );
		}

		// The 1.8.0 release audit's PERF-1: 1.8.0 reads more of the scene from photos, the colours of the trucks, the
		// bolts and the bearings (D-1953), and a pack's four faces, from the wheels it lists or its own photo split two
		// by two (D-1954). Warm, each costs the review nothing; cold, the readings kept for each photo.
		// The readings are read together, so the cold review asks as many queries for one photo as for three (the
		// coordinator's call on PERF-1: primed, not a cap moved).
		$photographed = function ( array $slots ) use ( $whole, $settled, $reviewed ): int {
			foreach ( $slots as $slot ) {
				$product = wc_get_product( $whole['picks'][ $slot ] );
				$product->set_image_id( LayerFiles::attachment( 400, 400, false ) );
				$product->save();
			}
			$settled();
			return $reviewed( true );
		};
		$one = $photographed( array( 'trucks' ) );
		self::assertSame( $one, $photographed( array( 'hardware', 'bearings' ) ), 'three photos\' colours cost a cold review what one costs' );
		$scene = $this->answer( $review )['view']['scene'];
		self::assertSame( array( true, true, true ), array( isset( $scene['trucks']['color'] ), isset( $scene['bolts']['color'] ), isset( $scene['bearings']['color'] ) ), 'each coloured from its photo' );
		$coloured = array( $reviewed( false ), $reviewed( true ) );
		self::assertSame( $warm, $coloured[0], 'the colours cost a warm review no query' );
		self::photoCold( $cold, $coloured[1], 1, 'the colours, the readings kept for the three photos, read together', 1 );

		$listed = array();
		foreach ( array( array( 200, 30, 40 ), array( 30, 90, 200 ), array( 40, 160, 60 ), array( 230, 200, 30 ) ) as $at => $tread ) {
			$listed[] = $this->wheels( 'Listed ' . $at, '10' );
			$product  = wc_get_product( $listed[ $at ] );
			$product->set_image_id( LayerFiles::wheels( array( $tread ) ) );
			$product->save();
		}
		$listing = function ( array $wheels ) use ( $whole, $settled, $reviewed ): array {
			$pack = wc_get_product( $whole['picks']['wheels'] );
			$pack->update_meta_data( PackMeta::KEY, array( 'wheels' => $wheels, 'mixed' => true ) );
			$pack->save();
			$settled();
			return array( $reviewed( false ), $reviewed( true ) );
		};
		$single  = $listing( array_slice( $listed, 0, 1 ) );
		$listing = $listing( $listed );
		self::assertCount( 4, $this->answer( $review )['view']['scene']['wheels']['faces'], 'the pack\'s four faces, from its listed wheels' );
		self::assertSame( $single, $listing, 'four listed wheels cost a review what one costs, warm and cold' );
		self::assertSame( $warm, $listing[0], 'a listed pack costs a warm review no query' );
		// One more from 1.9.0: the kit asked whether its wheels slot takes each listed wheel (D-2077, D-2193).
		self::photoCold( $coloured[1], $listing[1], 5, 'the listed wheels\' faces: their posts, meta, terms and kept faces, read together, and the kit\'s wheels', 1 );

		$pack = wc_get_product( $whole['picks']['wheels'] );
		$pack->update_meta_data( PackMeta::KEY, array( 'wheels' => array(), 'mixed' => true ) );
		$pack->set_image_id( LayerFiles::wheels( array( array( 200, 30, 40 ), array( 30, 90, 200 ), array( 40, 160, 60 ), array( 230, 200, 30 ) ), 2, 2 ) );
		$pack->save();
		$settled();
		self::assertCount( 4, $this->answer( $review )['view']['scene']['wheels']['faces'], 'the pack\'s four faces, split from its photo' );
		$split = array( $reviewed( false ), $reviewed( true ) );
		self::assertSame( $warm, $split[0], 'a split photo costs a warm review no query' );
		self::photoCold( $coloured[1], $split[1], 2, 'the split photo: its attachment and its kept split' );
	}

	/**
	 * The deck step's boards read each deck's layer image from its kept card, not from a product built again for it:
	 * the 1.12.0 performance read found the boards built one WooCommerce product a deck listed, warm and cold, beside
	 * the cards kept for the same decks, the step's largest cost past the others' (D-3785). WooCommerce filters the
	 * class of each product it builds (`woocommerce_product_class`, includes/class-wc-product-factory.php:91).
	 */
	public function test_the_deck_steps_boards_build_no_product_a_deck(): void {
		$decks = $this->categories['deck'];
		$built = 0;
		$count = static function ( string $class ) use ( &$built ): string {
			++$built;
			return $class;
		};
		$query = array(
			'cbuild' => array( 'step' => 'deck' ),
			'page'   => $this->kit,
		);
		$more  = function ( int $upTo ) use ( $decks ): void {
			for ( $at = count( $this->parts ); $at < $upTo; $at++ ) {
				$this->parts[ 'deck ' . $at ] = $this->part( 'Deck ' . $at, '65', array( 'deck_width' => '8.2500' ), $decks );
				$product                      = wc_get_product( $this->parts[ 'deck ' . $at ] );
				$product->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( 54, 204 ) );
				$product->save();
			}
			$cards = $this->service( PartCards::class );
			self::assertInstanceOf( WooPartCards::class, $cards );
			$cards->settle();
		};
		$builds = function () use ( $query, $count, &$built ): array {
			// Once for whatever is read the first time a part is met, then each request counted.
			$this->ask( $query );
			$counted = array();
			foreach ( array( 'warm' => false, 'cold' => true ) as $cold ) {
				if ( $cold ) {
					wp_cache_flush();
				}
				$built = 0;
				add_filter( 'woocommerce_product_class', $count );
				$boards = count( array_filter( array_column( $this->answer( $query )['options'], 'board' ) ) );
				remove_filter( 'woocommerce_product_class', $count );
				$counted[] = $built;
			}
			return array( $counted, $boards );
		};
		$more( 10 );
		[ $few, $drawn ] = $builds();
		$more( 30 );
		[ $many, $more ] = $builds();
		self::assertGreaterThan( $drawn, $more, 'more decks, more boards drawn' );
		self::assertSame( $few, $many, 'the products built for the deck step, warm and cold, with fewer decks and more' );
	}

	/**
	 * A guest on a shop that geolocates its customers, with prices shown by address: what the route costs beside
	 * WooCommerce's own lookup (D-139, D-164). WooCommerce geolocates a shopper from MaxMind's database, through
	 * `woocommerce_geolocate_ip`, or a CDN's country header, never from a country service
	 * (`wc_get_customer_geolocation()` asks with no API fallback). Without either, it asks services for the server's
	 * own public address, one after another with 2 seconds each, and keeps the answer a day for that guest's address.
	 * Those services are answered here, with no network.
	 */
	public function test_a_guests_geolocation_is_woocommerces_own_lookup_once_and_kept_after(): void {
		$options = array( 'woocommerce_calc_taxes', 'woocommerce_tax_display_shop', 'woocommerce_default_customer_address' );
		$was     = array_map( 'get_option', array_combine( $options, $options ) );
		$wc      = array( WC()->customer, WC()->session );
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_default_customer_address', 'geolocation' );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
		$asked                  = array();
		$answer                 = static function ( $preempt, array $args, string $url ) use ( &$asked ): array {
			$asked[] = (string) wp_parse_url( $url, PHP_URL_HOST );
			return array(
				'headers'  => array(),
				'body'     => '198.51.100.20',
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
			);
		};
		add_filter( 'pre_http_request', $answer, 10, 3 );
		// Each ask a request of its own: no customer or session carried from the last.
		$fresh = static function (): void {
			WC()->customer = null;
			WC()->session  = null;
		};
		// Timed no more: the three timings went to STDERR on every run and held nothing (the 1.11.0 audit's ALL-L3-20).
		$timed = function () use ( $fresh ): void {
			$fresh();
			self::assertSame( 200, $this->ask()->get_status() );
		};
		$services = array( 'api64.ipify.org', 'ipecho.net', 'ident.me', 'tnedi.me' );
		try {
			// Prices shown without tax go by no address: nobody is looked up.
			update_option( 'woocommerce_tax_display_shop', 'excl' );
			$timed();
			self::assertSame( array(), $asked, 'no address needed, no lookup' );

			// Shown with tax, and no MaxMind database: the first request asks one service, as any page would.
			update_option( 'woocommerce_tax_display_shop', 'incl' );
			delete_transient( 'external_ip_address_203.0.113.7' );
			$timed();
			self::assertCount( 1, $asked );
			self::assertContains( $asked[0], $services );

			$asked = array();
			$timed();
			self::assertSame( array(), $asked, "the next: the address WooCommerce kept for this guest's" );

			// With MaxMind's database, which answers WooCommerce's own filter: nothing goes out.
			delete_transient( 'external_ip_address_203.0.113.7' );
			$maxmind = static fn (): string => 'CA';
			add_filter( 'woocommerce_geolocate_ip', $maxmind );
			$timed();
			remove_filter( 'woocommerce_geolocate_ip', $maxmind );
			self::assertSame( array(), $asked, 'MaxMind: no request' );
		} finally {
			remove_filter( 'pre_http_request', $answer, 10 );
			delete_transient( 'external_ip_address_203.0.113.7' );
			foreach ( $was as $option => $value ) {
				update_option( $option, $value );
			}
			// The tests after this one find WooCommerce's customer and session as they were.
			[ WC()->customer, WC()->session ] = $wc;
		}
	}

	/**
	 * A truck's photo, drawn on white: its hanger, axle and baseplate in raw metal, red bushings and a dark kingpin, as
	 * `PartColoursTest` draws one.
	 *
	 * @return int The photo's attachment ID.
	 */
	private static function trucksPhoto(): int {
		$image = imagecreatetruecolor( 800, 800 );
		self::assertNotFalse( $image );
		$metal = (int) imagecolorallocate( $image, 176, 180, 186 );
		imagefill( $image, 0, 0, (int) imagecolorallocate( $image, 255, 255, 255 ) );
		imagefilledpolygon( $image, array( 80, 300, 720, 300, 400, 520 ), $metal );
		imagefilledrectangle( $image, 40, 280, 760, 330, $metal );
		imagefilledrectangle( $image, 250, 540, 550, 600, $metal );
		imagefilledrectangle( $image, 360, 440, 440, 540, (int) imagecolorallocate( $image, 220, 40, 30 ) );
		imagefilledrectangle( $image, 390, 400, 410, 600, (int) imagecolorallocate( $image, 30, 30, 30 ) );
		$path = sys_get_temp_dir() . '/cbuild-trucks-' . wp_generate_password( 8, false ) . '.jpeg';
		imagejpeg( $image, $path, 90 );
		$photo = (int) self::factory()->attachment->create_upload_object( $path );
		unlink( $path );
		return $photo;
	}

	// The 1.8.0 audit (D-2012): a part's colour was read from its photo, by GD or Imagick, inside the state route the
	// first time an answer asked for it, and kept for a day. The index job a save queues reads it now, and keeps it for
	// 30 days, as a wheel's face is kept, so the route reads only what was kept.
	public function test_a_saved_photo_is_read_by_the_index_job_and_the_route_decodes_nothing(): void {
		// The most requests a minute the shop may allow: past it, the setting falls back to the default, 120.
		$this->terms( BuildTerms::RATE_MAX );
		$whole     = $this->whole(
			null,
			null,
			array(
				'schema_version' => 1,
				'view_3d'        => true,
			)
		);
		$this->kit = $whole['kit'];
		$photo     = self::trucksPhoto();
		$trucks    = wc_get_product( $whole['picks']['trucks'] );
		$trucks->set_image_id( $photo );
		$trucks->save();
		self::workAll();

		$kept = get_transient( 'cbuild_part_colour_' . $photo );
		self::assertIsArray( $kept, 'the save\'s index job read the photo' );
		self::assertSame( 'raw', $kept['answer']['finish'] ?? null );
		if ( ! wp_using_ext_object_cache() ) {
			self::assertGreaterThan( $this->now() + 29 * DAY_IN_SECONDS, (int) get_option( '_transient_timeout_cbuild_part_colour_' . $photo ), 'kept as long as a wheel\'s face' );
		}

		// The photo's bytes made black, the file's time kept: a decode would now read the trucks black.
		self::assertIsString( $kept['file'] );
		LayerFiles::blacken( $kept['file'] );
		touch( $kept['file'], (int) $kept['at'] );
		clearstatcache();
		$review = array( 'cbuild' => array_map( 'strval', $whole['picks'] ) + array( 'step' => 'review' ) );
		self::assertSame( 'raw', $this->answer( $review )['view']['scene']['trucks']['finish'] ?? null, 'the kept colour: nothing decoded in the route' );
	}
}
