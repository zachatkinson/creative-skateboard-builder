<?php
/**
 * The state route's answer to a build link, with its view and its shelf.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderUrl;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\WidthHelpView;
use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;

/**
 * Spec, SEO and sharing: a build link is answered with the view the page would show, its shelf as the route's
 * arguments ask, and the kit's own width guide.
 *
 * Through the route, {@see StateRoute}; from StateRouteTest, split by job (D-3466).
 */
final class StateRouteBuildLinkTest extends StateRouteCase {

	public function test_a_build_link_is_answered_with_the_view_the_page_would_show(): void {
		// Plain permalinks, where a form must carry the page's own ID: a multisite's site may have others.
		$this->set_permalink_structure( '' );
		$deck = $this->parts['deck 8.5'];
		$page = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . '} /-->',
			)
		);
		$build = array(
			'deck' => (string) $deck,
			'step' => 'trucks',
		);

		$answer = $this->answer(
			array(
				'cbuild' => $build,
				'page'   => $page,
			)
		);
		$view = function ( string $base ) use ( $build ): mixed {
			$shown = Plugin::container()->get( Builder::class )->show( $this->kit, BuildLink::read( $build ), $base );
			self::assertNotNull( $shown );
			return json_decode( (string) wp_json_encode( $shown['view'] ), true );
		};
		self::assertSame( 'trucks', $answer['step'] );
		self::assertSame( $view( (string) get_permalink( $page ) ), $answer['view'], 'the page\'s own view, for the page it is on' );
		self::assertContains( array( 'name' => 'page_id', 'value' => (string) $page ), $answer['view']['carry'], 'its forms go back to that page' );

		// A page that holds no builder is not where the builder is: its links go to the kit's builder.
		$plain = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$there = $this->answer(
			array(
				'cbuild' => $build,
				'page'   => $plain,
			)
		);
		self::assertSame( $view( BuilderUrl::of( $this->kit ) ), $there['view'] );
		self::assertSame( $view( BuilderUrl::of( $this->kit ) ), $this->answer( array( 'cbuild' => $build ) )['view'] );
		// Nor is a page whose block sells another kit.
		$other = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:group --><div><!-- wp:creative-skateboard-builder/builder {"kit":' . ( $this->kit + 1000 ) . '} /--></div><!-- /wp:group -->',
			)
		);
		self::assertSame(
			$view( BuilderUrl::of( $this->kit ) ),
			$this->answer(
				array(
					'cbuild' => $build,
					'page'   => $other,
				)
			)['view']
		);
		// A block inside another is found.
		$nested = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:group --><div><!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . '} /--></div><!-- /wp:group -->',
			)
		);
		self::assertSame(
			$view( (string) get_permalink( $nested ) ),
			$this->answer(
				array(
					'cbuild' => $build,
					'page'   => $nested,
				)
			)['view']
		);

		self::assertArrayNotHasKey( 'view', $this->answer( array( 'picks' => array( 'deck' => $deck ) ) ), 'asked by its five arguments, the answer is 0.4.0\'s' );
	}

	public function test_a_build_link_takes_the_place_of_the_five_arguments_and_is_refused_beside_them(): void {
		foreach ( array( 'picks', 'previous', 'step', 'assembly' ) as $argument ) {
			$query = array(
				'cbuild'  => array( 'deck' => (string) $this->parts['deck 8.5'] ),
				$argument => 'step' === $argument ? 'deck' : ( 'assembly' === $argument ? 'true' : array( 'deck' => $this->parts['deck 8.0'] ) ),
			);
			$response = $this->ask( $query );
			self::assertSame( 400, $response->get_status(), $argument );
			self::assertSame( 'rest_invalid_param', $response->get_data()['code'] ?? null, $argument );
		}
	}

	public function test_an_empty_build_link_is_the_clean_page_with_its_view(): void {
		$answer = $this->answer( array( 'cbuild' => '' ) );
		self::assertSame( 'deck', $answer['step'] );
		self::assertArrayHasKey( 'view', $answer );
	}

	/**
	 * #89: the store asks for `_fields=view`, and WordPress trims the answer to the view it draws; the raw shelf and
	 * options, which repeated the step's cards, stay in the answer for anyone who asks without it.
	 */
	public function test_an_answer_asked_for_its_view_alone_is_that_view_and_no_more(): void {
		$query   = array(
			'cbuild' => array( 'step' => 'deck' ),
			'page'   => $this->kit,
		);
		$whole   = self::body( $this->ask( $query ) );
		$trimmed = self::body( $this->ask( $query + array( '_fields' => 'view' ) ) );
		self::assertSame( array( 'view' ), array_keys( $trimmed ) );
		self::assertSame( $whole['view'], $trimmed['view'] );
		self::assertArrayHasKey( 'shelf', $whole );
		self::assertArrayHasKey( 'options', $whole );
	}

	public function test_a_build_link_the_kit_cannot_read_is_still_answered(): void {
		$answer = $this->answer( array( 'cbuild' => array( 'nope' => 'x', 'deck' => '999999' ) ) );
		self::assertSame( 'deck', $answer['step'], 'a link is read as the page reads it: what is no part of it is dropped' );
		self::assertArrayHasKey( 'view', $answer );
		// The 1.13.0 audit's T4-13: the unknown deck is no pick and no price, so the answer is the empty build's.
		$empty = $this->answer( array( 'cbuild' => array( 'step' => 'deck' ) ) );
		self::assertSame( array(), $answer['total']['lines'], 'nothing priced' );
		self::assertSame( $empty['total'], $answer['total'], 'the empty build\'s total' );
		self::assertSame( $empty['steps'], $answer['steps'], 'and no step says a deck is picked' );
	}

	public function test_the_shelf_lists_the_step_as_its_arguments_ask(): void {
		$asking = $this->answer();
		self::assertSame( array(), $asking['shelf']['looks'], 'the deck step asks its width first' );
		self::assertSame( array( '8in', '8.5in' ), array_column( $asking['shelf']['widths'], 'value' ) );
		self::assertSame( array( '8″', '8.5″' ), array_column( $asking['shelf']['widths'], 'text' ) );

		$wide = $this->answer( array( 'width' => '8.5in' ) );
		self::assertSame( array( $this->parts['deck 8.5'] ), array_column( array_column( $wide['shelf']['looks'], 'part' ), 'id' ) );
		self::assertSame( 'Deck 8.5', $wide['shelf']['looks'][0]['part']['card']['name'], 'each card\'s part with its card' );
		self::assertSame( array( false, true ), array_column( $wide['shelf']['widths'], 'selected' ) );

		$trucks = array(
			'picks' => array( 'deck' => $this->parts['deck 8.0'] ),
			'step'  => 'trucks',
		);
		self::assertSame( array( $this->parts['truck 139'] ), array_column( array_column( $this->answer( $trucks )['shelf']['looks'], 'part' ), 'id' ) );
		$none = $this->answer( $trucks + array( 'q' => '  nothing like it ', 'sort' => 'newest' ) );
		self::assertSame( array( array(), 0, 'nothing like it', 'newest' ), array( $none['shelf']['looks'], $none['shelf']['matching'], $none['shelf']['query'], $none['shelf']['sort'] ) );
		self::assertSame( array(), $this->answer( $trucks + array( 'from' => '1' ) )['shelf']['looks'], 'a page past the last lists none' );
		self::assertSame( 1, $this->answer( $trucks + array( 'chips' => array( 'brand' => array( 'nobody' ) ) ) )['shelf']['offered'], 'a chip no look has narrows nothing it does not know' );
	}

	public function test_a_build_link_carries_the_shelf_and_the_routes_arguments_change_it(): void {
		$linked = $this->answer( array( 'cbuild' => array( '_width' => '8.5in' ) ) );
		self::assertSame( array( $this->parts['deck 8.5'] ), array_column( array_column( $linked['shelf']['looks'], 'part' ), 'id' ) );
		$changed = $this->answer(
			array(
				'cbuild' => array( '_width' => '8.5in' ),
				'width'  => '8in',
			)
		);
		self::assertSame( array( $this->parts['deck 8.0'] ), array_column( array_column( $changed['shelf']['looks'], 'part' ), 'id' ) );
		self::assertStringContainsString( rawurlencode( 'cbuild[_width]' ) . '=8in', $changed['view']['url'], 'the view\'s address is the build as now listed' );
	}

	// #114, on the route: a kit saved before 1.2.0 answers the plugin's rows; the shop's own rows are answered with
	// their shoe sizes through `cbuild_kit_text`, and a hidden guide carries no rows and no words.
	public function test_the_width_guide_is_the_kits_own_through_the_text_filter_and_a_hidden_one_is_not_in_the_answer(): void {
		$guide = static fn( array $answer ): mixed => $answer['view']['step']['shelf']['width']['guide'] ?? null;
		// Open, as its link asks: closed, the answer carries none of its table (D-4000).
		$deck  = array( 'cbuild' => array( 'step' => 'deck', '_fit' => 'open' ) );
		$plain = $guide( $this->answer( $deck ) );
		self::assertIsArray( $plain );
		self::assertTrue( $plain['shown'] );
		self::assertSame( 'Shoe size (US)', $plain['shoe'] );
		self::assertSame( array( '6.5 or smaller', '7 to 8', '8.5 to 9', '9.5 and larger' ), array_column( $plain['rows'], 'shoe' ) );

		$rows      = array(
			array(
				'shoe' => 'EU 38 to 40',
				'from' => '7.75',
				'to'   => '8',
			),
			array(
				'shoe' => 'EU 41 and up',
				'from' => '8.25',
			),
		);
		$this->whole( null, null, array( 'schema_version' => 1, 'width_guide' => array( 'rows' => $rows ) ) );
		$kit       = $this->kit;
		add_filter( 'cbuild_kit_text', static fn( string $text, string $field, int $id, string $of ): string => 'width_guide_shoe' === $field && $kit === $id && '1' === $of ? 'EU 41 et plus' : $text, 10, 4 );
		$own = $guide( $this->answer( $deck ) );
		self::assertIsArray( $own );
		self::assertSame( 'Shoe size', $own['shoe'], 'not the plugin\'s US sizes' );
		self::assertSame(
			array(
				array( 'shoe' => 'EU 38 to 40', 'width' => '7.75″ to 8″' ),
				array( 'shoe' => 'EU 41 et plus', 'width' => '8.25″ and wider' ),
			),
			$own['rows']
		);

		$this->whole( null, null, array( 'schema_version' => 1, 'width_guide' => array( 'shown' => false, 'rows' => $rows ) ) );
		$body      = (string) wp_json_encode( $this->answer( $deck ) );
		self::assertSame( array( 'open' => false, 'shown' => false, 'ask' => array( 'shown' => false, 'url' => '' ), 'summary' => '', 'caption' => '', 'shoe' => '', 'width' => '', 'rows' => array(), 'help' => json_decode( (string) wp_json_encode( WidthHelpView::none() ), true ) ), $guide( json_decode( $body, true ) ) );
		self::assertStringNotContainsString( 'EU 38', $body, 'nothing of the rows in the answer' );
		self::assertStringNotContainsString( 'Not sure? Help me pick a width', $body );
	}
}
