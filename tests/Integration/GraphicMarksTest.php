<?php
/**
 * The deck step's cards marked for the shopper's graphic, the kit asked once and each deck read once (D-2451).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The 1.9.0 release's benchmark found the deck step of a kit offering a graphic 1.5 times the base step's time, past its
 * budget: each card asked again whether the kit offers a graphic, through the kit's public check, a product query and
 * its settings, and read its own deck (D-2267). The work is counted, not timed: WooCommerce's product queries, and the
 * product objects it makes, whose filters fire on each, cached or not.
 */
final class GraphicMarksTest extends CartTestCase {

	use PlacesGraphics;

	public function set_up(): void {
		parent::set_up();
		$this->offer( true );
	}

	// D-2451: the deck step of 24 cards asks no more of WooCommerce than the step of 12, past reading the 12 more decks
	// once each from the cache, and marks the same cards as before.
	public function test_the_kit_is_asked_once_and_each_deck_read_once_whatever_the_cards(): void {
		$twelve = $this->decks( 11 );
		$fewer  = $this->counted();
		self::assertCount( 12, $fewer['cards'] );
		$this->marks( $twelve, $fewer['cards'] );
		$twenty = $twelve + $this->decks( 12 );
		$more   = $this->counted();
		self::assertCount( 24, $more['cards'] );
		$this->marks( $twenty, $more['cards'] );
		self::assertSame( $fewer['queries'], $more['queries'], 'the product queries: the kit asked a fixed number of times, whatever the cards' );
		// A switch that is off asks the kit once and reads no deck: the step's own reading of its cards is the rest.
		$this->offer( false );
		$plain = $this->counted();
		self::assertSame( array( '' ), array_values( array_unique( $plain['cards'] ) ), 'a kit that offers none marks none' );
		self::assertLessThanOrEqual( $more['queries'], $plain['queries'], 'the switch off asks no more than on (TINT-9)' );
		$this->offer( true );
		$again = $this->counted();
		// One more for each of the 24 decks, from the cache, and one for the deck the editor shows, which a kit that offers
		// none never reads.
		self::assertLessThanOrEqual( 24 + 1, $again['made'] - $plain['made'], 'the 24 decks made once more each at most' );
		// And at least once each: an off path that read every deck too would leave less between the two (TINT-9).
		self::assertGreaterThanOrEqual( 24, $again['made'] - $plain['made'], 'the off path read no deck' );
	}

	/**
	 * More decks in the kit's deck step, every other one taking the shopper's graphic.
	 *
	 * @param int $count How many.
	 * @return array<int, bool> Whether each takes one, by its ID; the kit's own 8.5 in deck first, which takes one.
	 */
	private function decks( int $count ): array {
		$decks = array();
		if ( 11 === $count ) {
			$this->takes( $this->parts['deck'] );
			$decks[ $this->parts['deck'] ] = true;
		}
		for ( $at = 0; $at < $count; $at++ ) {
			$deck = $this->deck( '8.5000' );
			if ( 0 === $at % 2 ) {
				$this->takes( $deck );
			}
			$decks[ $deck ] = 0 === $at % 2;
		}
		return $decks;
	}

	/**
	 * Ask the state route for the deck step, counting WooCommerce's product queries and the product objects it makes.
	 *
	 * @return array{cards: array<int, string>, queries: int, made: int}
	 */
	private function counted(): array {
		$queries = 0;
		$made    = 0;
		$query   = static function ( mixed $args ) use ( &$queries ): mixed {
			++$queries;
			return $args;
		};
		$make    = static function ( mixed $name ) use ( &$made ): mixed {
			++$made;
			return $name;
		};
		$request = new WP_REST_Request( 'GET', '/cbuild/v1/kits/' . $this->kit . '/state' );
		// As a move reaches the route, with the page, so the answer carries the view and its cards.
		$request->set_query_params(
			array(
				'cbuild' => array(
					'deck' => (string) $this->parts['deck'],
					'step' => 'deck',
				),
				'page'   => $this->kit,
			)
		);
		// Asked once first, uncounted: what a first request reads and keeps for the rest is the same for 12 cards and 24,
		// so the second is the one counted, as a shopper's next request would be.
		rest_get_server()->dispatch( $request );
		add_filter( 'woocommerce_product_object_query_args', $query );
		add_filter( 'woocommerce_product_class', $make );
		try {
			$response = rest_get_server()->dispatch( $request );
		} finally {
			remove_filter( 'woocommerce_product_object_query_args', $query );
			remove_filter( 'woocommerce_product_class', $make );
		}
		self::assertInstanceOf( WP_REST_Response::class, $response );
		self::assertSame( 200, $response->get_status() );
		$body = json_decode( (string) wp_json_encode( $response->get_data() ), true );
		self::assertIsArray( $body );
		$cards = array();
		foreach ( $body['view']['step']['options'] ?? array() as $option ) {
			$cards[ (int) $option['id'] ] = (string) $option['graphic'];
		}
		return array(
			'cards'   => $cards,
			'queries' => $queries,
			'made'    => $made,
		);
	}

	/**
	 * The cards say "Takes your own graphic" on the decks that take one, and nothing on the rest.
	 *
	 * @param array<int, bool>   $decks Whether each deck takes one, by its ID.
	 * @param array<int, string> $cards Each card's mark, by its deck's ID.
	 */
	private function marks( array $decks, array $cards ): void {
		ksort( $decks );
		ksort( $cards );
		self::assertSame( array_keys( $decks ), array_keys( $cards ), 'a card for each deck' );
		self::assertSame( array_map( static fn( bool $takes ): string => $takes ? GraphicWords::takes() : '', $decks ), $cards );
	}
}
