<?php
/**
 * The sizing chart asked for ahead, and its answer kept by the shopper's browser (#434).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\ChartAhead;
use CreativeBranding\SkateboardBuilder\Rest\ChartAnswer;
use CreativeBranding\SkateboardBuilder\Rest\PrivateAnswers;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WP_REST_Request;
use WP_REST_Response;

/**
 * #434 (D-4231): the chart was asked for at every open, 3 to 5 s the first time on the demo and 0.6 to 0.7 s after.
 * The route's answer for it open may be kept by the shopper's browser, and the page asks for it ahead, at the address
 * the store will ask.
 */
final class ChartAheadTest extends IntegrationTestCase {

	private const OPEN = 'https://shop.example/build/?cbuild%5Bstep%5D=deck&page_id=9&cbuild%5B_fit%5D=open';

	/**
	 * Where a page's store asks, with pretty permalinks.
	 *
	 * @return array{endpoint: string, page: int, locale: string}
	 */
	private static function where( string $endpoint = 'https://shop.example/wp-json/cbuild/v1/kits/7/state' ): array {
		return array(
			'endpoint' => $endpoint,
			'page'     => 25,
			'locale'   => 'fr_CA',
		);
	}

	/**
	 * The deck step's view, the chart offered closed or open.
	 *
	 * @return array<string, mixed>
	 */
	private static function view( bool $shown = true, bool $open = false, string $url = self::OPEN ): array {
		return array(
			'step' => array(
				'shelf' => array(
					'width' => array(
						'guide' => array(
							'open' => $open,
							'ask'  => array(
								'shown' => $shown,
								'url'   => $url,
							),
						),
					),
				),
			),
		);
	}

	public function test_the_answer_for_the_chart_open_is_kept_by_the_browser_and_every_other_is_not(): void {
		$say = static function ( array $fields, int $status = 200 ): ?string {
			$request = new WP_REST_Request( 'GET', '/cbuild/v1/kits/12/state' );
			$request->set_param( 'cbuild', $fields );
			$answer = PrivateAnswers::headers( new WP_REST_Response( null, $status ), rest_get_server(), $request );
			self::assertInstanceOf( WP_REST_Response::class, $answer );
			return $answer->get_headers()['Cache-Control'] ?? null;
		};
		self::assertSame( 'private, max-age=60', ChartAnswer::CACHE );
		self::assertSame( ChartAnswer::CACHE, $say( array( 'step' => 'deck', '_fit' => 'open' ) ) );
		self::assertSame( 'no-store', $say( array( 'step' => 'deck', '_fit' => 'open' ), 429 ), 'the rate limit' );
		self::assertSame( 'no-store', $say( array( 'step' => 'deck', '_fit' => 'shoe-2' ) ), 'a size asked' );
		self::assertSame( 'no-store', $say( array( 'step' => 'deck' ) ), 'the chart closed' );
		self::assertSame( 'no-store', $say( array() ), 'no build' );
		self::assertSame( ChartAnswer::CACHE, $say( array( 'step' => 'deck', '_fit' => 'open', '_on' => 'deck' ) ), 'the step it was on' );
		// Anything the address holds past the step and the chart open may draw what the shopper has: a deck picked shows
		// its picture and any graphic placed in the session, a saved build or an undo brings picks back.
		foreach ( array( 'deck' => '12', '_saved' => 'abc', '_undo' => 'x', '_width' => '8', '_q' => 'pro' ) as $key => $value ) {
			self::assertSame( 'no-store', $say( array( 'step' => 'deck', '_fit' => 'open', $key => $value ) ), $key );
		}
	}

	public function test_the_address_is_the_one_the_store_asks(): void {
		// route-client.ts: the build's fields in the link's order, then the page, the language and `_fields`, written
		// as URLSearchParams writes them.
		self::assertSame(
			'https://shop.example/wp-json/cbuild/v1/kits/7/state?cbuild%5Bstep%5D=deck&cbuild%5B_fit%5D=open&page=25&locale=fr_CA&_fields=view',
			ChartAhead::route( self::where(), self::OPEN )
		);
		// Plain permalinks: the endpoint's own query first, written again as the store's URL writes it.
		self::assertSame(
			'https://shop.example/?rest_route=%2Fcbuild%2Fv1%2Fkits%2F7%2Fstate&cbuild%5Bq%5D=a+b*%7E%2B&page=25&locale=fr_CA&_fields=view',
			ChartAhead::route( self::where( 'https://shop.example/?rest_route=/cbuild/v1/kits/7/state' ), 'https://shop.example/?cbuild[q]=a%20b*~%2B&other=1' )
		);
		// A link with no build's field asks for the clean page, as the store does; no page leaves it out.
		self::assertSame(
			'https://shop.example/wp-json/cbuild/v1/kits/7/state?cbuild=&locale=fr_CA&_fields=view',
			ChartAhead::route( array( 'page' => 0 ) + self::where(), 'https://shop.example/build/' )
		);
	}

	public function test_the_page_asks_ahead_only_where_the_step_offers_the_chart_closed_to_a_visitor(): void {
		wp_set_current_user( 0 );
		$route = ChartAhead::route( self::where(), self::OPEN );
		self::assertSame( '<link rel="prefetch" href="' . esc_url( $route ) . '">', ChartAhead::link( self::view(), self::where() ) );
		self::assertSame( '', ChartAhead::link( self::view( false ), self::where() ), 'not offered' );
		self::assertSame( '', ChartAhead::link( self::view( true, true ), self::where() ), 'already open' );
		self::assertSame( '', ChartAhead::link( self::view( true, false, '' ), self::where() ), 'no address' );
		self::assertSame( '', ChartAhead::link( array(), self::where() ), 'no step' );
		self::assertSame( '', ChartAhead::link( self::view( true, false, self::OPEN . '&cbuild%5Bdeck%5D=12' ), self::where() ), 'a deck picked' );
		wp_set_current_user( self::factory()->user->create() );
		self::assertSame( '', ChartAhead::link( self::view(), self::where() ), 'signed in: the store asks with a nonce' );
	}

	public function test_where_the_store_asks_is_the_kits_route_for_the_page_in_its_language(): void {
		self::assertSame(
			array(
				'endpoint' => rest_url( 'cbuild/v1/kits/7/state' ),
				'page'     => 0,
				'locale'   => determine_locale(),
			),
			ChartAhead::where( 7 )
		);
	}
}
