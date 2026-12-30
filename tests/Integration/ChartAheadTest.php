<?php
/**
 * The sizing chart asked for ahead, and its answer kept by the shopper's browser (#434).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\ChartAhead;
use CreativeBranding\SkateboardBuilder\Front\ChartRoute;
use CreativeBranding\SkateboardBuilder\Rest\ChartAnswer;
use CreativeBranding\SkateboardBuilder\Rest\PrivateAnswers;
use CreativeBranding\SkateboardBuilder\Tests\Support\ChartViews;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WP_REST_Request;
use WP_REST_Response;

/**
 * #434 (D-4231): the chart was asked for at every open, 3 to 5 s the first time on the demo and 0.6 to 0.7 s after.
 * The route's answer for it open may be kept by the shopper's browser, and the page asks for it ahead, at the address
 * the store will ask.
 */
final class ChartAheadTest extends IntegrationTestCase {

	/**
	 * Where a page's store asks, with pretty permalinks.
	 *
	 * @param string $endpoint The state route's address.
	 * @return array{endpoint: string, page: int, locale: string}
	 */
	private static function where( string $endpoint = 'https://shop.example/wp-json/cbuild/v1/kits/7/state' ): array {
		return array(
			'endpoint' => $endpoint,
			'page'     => 25,
			'locale'   => 'fr_CA',
		);
	}


	public function test_the_answer_for_the_chart_open_is_kept_by_the_browser_and_every_other_is_not(): void {
		wp_set_current_user( 0 );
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

	/**
	 * The 1.15.0 audit's X-1: a signed-in customer's answer at the chart's address carries the width remembered from
	 * their saved builds (Builder::remembering()), so it is theirs, and a browser that kept it would give it to the next
	 * person at a shared computer once they had signed out.
	 */
	public function test_a_signed_in_shoppers_answer_for_the_chart_is_not_kept(): void {
		wp_set_current_user( self::factory()->user->create() );
		$request = new WP_REST_Request( 'GET', '/cbuild/v1/kits/12/state' );
		$request->set_param(
			'cbuild',
			array(
				'step' => 'deck',
				'_fit' => 'open',
			)
		);
		$answer = PrivateAnswers::headers( new WP_REST_Response( null, 200 ), rest_get_server(), $request );
		self::assertInstanceOf( WP_REST_Response::class, $answer );
		self::assertSame( 'no-store', $answer->get_headers()['Cache-Control'] ?? null );
	}

	public function test_the_page_asks_ahead_only_where_the_step_offers_the_chart_closed_to_a_visitor(): void {
		wp_set_current_user( 0 );
		$route = ChartRoute::of( 'https://shop.example/wp-json/cbuild/v1/kits/7/state', 25, 'fr_CA', ChartViews::OPEN );
		self::assertSame( '<link rel="prefetch" href="' . esc_url( $route ) . '">', ChartAhead::link( ChartViews::view(), self::where() ) );
		self::assertSame( '', ChartAhead::link( ChartViews::view( false ), self::where() ), 'not offered' );
		self::assertSame( '', ChartAhead::link( ChartViews::view( true, true ), self::where() ), 'already open' );
		self::assertSame( '', ChartAhead::link( ChartViews::view( true, false, '' ), self::where() ), 'no address' );
		self::assertSame( '', ChartAhead::link( array(), self::where() ), 'no step' );
		self::assertSame( '', ChartAhead::link( ChartViews::view( true, false, ChartViews::OPEN . '&cbuild%5Bdeck%5D=12' ), self::where() ), 'a deck picked' );
		wp_set_current_user( self::factory()->user->create() );
		self::assertSame( '', ChartAhead::link( ChartViews::view(), self::where() ), 'signed in: the store asks with a nonce' );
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
