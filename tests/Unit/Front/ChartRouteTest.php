<?php
/**
 * The sizing chart's address on the state route, and which of its answers the browser may keep (#434).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\ChartRoute;
use PHPUnit\Framework\TestCase;

/**
 * #434 (D-4231): the route's answer for the chart open may be kept by the shopper's browser where the build holds
 * nothing of the shopper's past its address, and the page asks for it ahead at the address the store will ask.
 */
final class ChartRouteTest extends TestCase {

	private const ENDPOINT = 'https://shop.example/wp-json/cbuild/v1/kits/7/state';

	private const OPEN = 'https://shop.example/build/?cbuild%5Bstep%5D=deck&page_id=9&cbuild%5B_fit%5D=open';

	public function test_only_a_view_of_the_chart_open_with_the_step_alone_is_kept(): void {
		self::assertTrue( ChartRoute::kept( 200, array( 'step' => 'deck', '_fit' => 'open' ) ) );
		self::assertTrue( ChartRoute::kept( 200, array( '_fit' => 'open' ) ), 'the chart alone' );
		self::assertTrue( ChartRoute::kept( 200, array( 'step' => 'deck', '_fit' => 'open', '_on' => 'deck' ) ), 'the step it was on' );
		self::assertFalse( ChartRoute::kept( 201, array( '_fit' => 'open' ) ), 'not a view' );
		self::assertFalse( ChartRoute::kept( 429, array( '_fit' => 'open' ) ), 'the rate limit' );
		self::assertFalse( ChartRoute::kept( 200, array( 'step' => 'deck', '_fit' => 'shoe-2' ) ), 'a size asked' );
		self::assertFalse( ChartRoute::kept( 200, array( 'step' => 'deck' ) ), 'the chart closed' );
		self::assertFalse( ChartRoute::kept( 200, array() ), 'no build' );
		self::assertFalse( ChartRoute::kept( 200, 'open' ), 'no fields' );
		// Anything past the step and the chart open may draw what the shopper has: a deck picked shows its picture and
		// any graphic placed in the session, a saved build or an undo brings picks back.
		foreach ( array( 'deck' => '12', '_saved' => 'abc', '_undo' => 'x', '_width' => '8', '_q' => 'pro' ) as $key => $value ) {
			self::assertFalse( ChartRoute::kept( 200, array( 'step' => 'deck', '_fit' => 'open', $key => $value ) ), $key );
		}
	}

	public function test_the_chart_is_offered_where_the_view_shows_its_ask_and_not_the_chart(): void {
		self::assertSame( self::OPEN, ChartRoute::offered( self::view() ) );
		self::assertSame( '', ChartRoute::offered( self::view( false ) ), 'not offered' );
		self::assertSame( '', ChartRoute::offered( self::view( 1 ) ), 'shown is true alone' );
		self::assertSame( '', ChartRoute::offered( self::view( true, true ) ), 'already open' );
		self::assertSame( self::OPEN, ChartRoute::offered( self::view( true, 1 ) ), 'open is true alone' );
		self::assertSame( '', ChartRoute::offered( self::view( true, false, null ) ), 'no address' );
		self::assertSame( '', ChartRoute::offered( array() ), 'no step' );
	}

	public function test_a_link_is_kept_with_the_step_the_chart_and_the_step_it_was_on_alone(): void {
		self::assertTrue( ChartRoute::keeps( self::OPEN ) );
		self::assertTrue( ChartRoute::keeps( self::OPEN . '&cbuild%5B_on%5D=deck#top' ), 'the step it was on, and a fragment' );
		self::assertTrue( ChartRoute::keeps( 'https://shop.example/build/' ), 'no query' );
		self::assertTrue( ChartRoute::keeps( 'https://shop.example/build/?cbuildx=1&page_id=9' ), 'no build field' );
		self::assertFalse( ChartRoute::keeps( self::OPEN . '&cbuild%5Bdeck%5D=12' ), 'a deck picked' );
		self::assertFalse( ChartRoute::keeps( self::OPEN . '&cbuild[_saved]=abc' ), 'a saved build' );
		self::assertTrue( ChartRoute::keeps( self::OPEN . '#&cbuild%5Bdeck%5D=12' ), 'the fragment is no field' );
	}

	public function test_the_address_is_the_one_the_store_asks(): void {
		// route-client.ts: the build's fields in the link's order, then the page, the language and `_fields`, written
		// as URLSearchParams writes them.
		self::assertSame(
			self::ENDPOINT . '?cbuild%5Bstep%5D=deck&cbuild%5B_fit%5D=open&page=25&locale=fr_CA&_fields=view',
			ChartRoute::of( self::ENDPOINT, 25, 'fr_CA', self::OPEN )
		);
		// Plain permalinks: the endpoint's own query first, written again as the store's URL writes it; a space, a
		// tilde, a star and a plus as URLSearchParams writes them; a value holding `=` whole; an empty part skipped.
		self::assertSame(
			'https://shop.example/?rest_route=%2Fcbuild%2Fv1%2Fkits%2F7%2Fstate&cbuild%5Bq%5D=a+b*%7E%2B%3Dc&cbuild%5Bv%5D=&page=25&locale=fr_CA&_fields=view',
			ChartRoute::of( 'https://shop.example/?rest_route=/cbuild/v1/kits/7/state', 25, 'fr_CA', 'https://shop.example/?cbuild[q]=a%20b*~%2B=c&&other=1&cbuild[v]#x' )
		);
		// An address holding a `?` past its query's start keeps it, in the endpoint's query and in a value.
		self::assertSame(
			'https://shop.example/?rest_route=%2Fx%3Fy&cbuild%5Bq%5D=a%3Fb&locale=fr_CA&_fields=view',
			ChartRoute::of( 'https://shop.example/?rest_route=/x?y', 0, 'fr_CA', 'https://shop.example/?cbuild[q]=a?b' )
		);
		// A link with no build's field asks for the clean page, as the store does; no page leaves it out.
		self::assertSame(
			self::ENDPOINT . '?cbuild=&locale=fr_CA&_fields=view',
			ChartRoute::of( self::ENDPOINT, 0, 'fr_CA', 'https://shop.example/build/' )
		);
		self::assertSame(
			self::ENDPOINT . '?cbuild=&page=1&locale=en_US&_fields=view',
			ChartRoute::of( self::ENDPOINT, 1, 'en_US', 'https://shop.example/build/?page_id=9' )
		);
	}

	/**
	 * The deck step's view, the chart offered closed or open.
	 *
	 * @param mixed $shown Whether its ask is shown.
	 * @param mixed $open  Whether the chart is open.
	 * @param mixed $url   The ask's address.
	 * @return array<string, mixed>
	 */
	private static function view( mixed $shown = true, mixed $open = false, mixed $url = self::OPEN ): array {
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
}
