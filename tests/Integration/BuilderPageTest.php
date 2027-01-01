<?php
/**
 * The builder, rendered on the server: the page as a whole.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\OwnTitle;
use CreativeBranding\SkateboardBuilder\Front\PageTitle;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WP_Interactivity_API;

/**
 * Spec, The builder: the kit's page renders one builder, on the server (Speed), each piece a region of its own, its
 * store given what it needs, every text printed as text and every state's link kept from search engines, in the same
 * number of queries however many parts a step has.
 */
final class BuilderPageTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\RendersTheBuilder;

	/**
	 * D-296: the root is no region and each piece is one of its own, so the browser hydrates the builder a piece at a
	 * task and no one task blocks the page for long (CI's Lighthouse found 206 to 228 ms of blocking time with the
	 * builder one region). What the root shows is the kit's, written by the server.
	 */
	public function test_each_piece_of_the_builder_is_a_region_of_its_own_and_the_root_none(): void {
		$dom  = self::dom( $this->kitPage() );
		$root = $dom->query( '//div[contains(concat(" ", normalize-space(@class), " "), " cbuild ")]' )->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $root );
		self::assertFalse( $root->hasAttribute( 'data-wp-interactive' ), 'the root is no region' );
		self::assertSame( 'false', $root->getAttribute( 'aria-busy' ) );
		self::assertNotSame( '', $root->getAttribute( 'data-kit' ) );
		$regions = array();
		$inner   = array();
		foreach ( $dom->query( './/*[@data-wp-interactive="creative-skateboard-builder"]', $root ) ?: array() as $region ) {
			self::assertInstanceOf( \DOMElement::class, $region );
			$name = strtok( $region->getAttribute( 'class' ), ' ' );
			// From 1.13.0 the editor is drawn in the stage (#375, D-3880): the one piece inside another, hydrated with it.
			if ( 0 !== $dom->query( 'ancestor::*[@data-wp-interactive]', $region )->length ) {
				$inner[] = $name . ' in ' . strtok( (string) $dom->query( 'ancestor::*[@data-wp-interactive][1]', $region )->item( 0 )?->getAttribute( 'class' ), ' ' );
				continue;
			}
			$regions[] = $name;
		}
		self::assertSame( array( 'cbuild-graphic in cbuild__stage' ), $inner, 'no other region inside another' );
		// From 1.3.0 the smart swap's notice is a piece of its own, before the step (#135, D-397); from 1.9.0 the editor of
		// the shopper's own graphic follows the step (D-2154), after the line that says a graphic waits for a deck that
		// takes one (D-2267), and the line a saved build opens with where its graphic is gone sits after the errors (D-2268).
		// From 1.13.0 the editor is in the stage, and the kept line stays after the step (#375, D-3880); the ready builds
		// are drawn only where they show, and this kit has none (D-4002). From 1.15.0 the guided start follows the step and
		// the ready builds, named for what it gives (#428, D-4241). From 1.16.0 the lead is the step's (#444, D-4291).
		self::assertSame(
			array( 'cbuild__status', 'cbuild-progress', 'cbuild__stage', 'cbuild-errors', 'cbuild-graphic-gone', 'cbuild__heading', 'cbuild-swapped', 'cbuild-step', 'cbuild-graphic-kept', 'cbuild-guide', 'cbuild-changes', 'cbuild-review', 'cbuild-bar' ),
			$regions
		);
		// No directive is left outside a region, where nothing would run it.
		foreach ( $dom->query( './/*', $root ) ?: array() as $node ) {
			self::assertInstanceOf( \DOMElement::class, $node );
			if ( 0 !== $dom->query( 'ancestor-or-self::*[@data-wp-interactive]', $node )->length ) {
				continue;
			}
			foreach ( $node->attributes ?? array() as $attribute ) {
				self::assertStringStartsNotWith( 'data-wp-', $attribute->name, $node->getNodePath() ?? '' );
			}
		}
	}

	public function test_the_kits_page_gives_the_store_its_route_page_and_language_and_loads_it(): void {
		$this->go_to( (string) get_permalink( $this->kit ) );
		$this->kitPage();
		self::assertSame(
			array(
				'cart'     => rest_url( 'wc/store/v1/cart' ),
				'endpoint' => rest_url( 'cbuild/v1/kits/' . $this->kit . '/state' ),
				'page'     => $this->kit,
				'locale'   => determine_locale(),
				'title'    => PageTitle::around( ( new OwnTitle() )->read() ),
				// What the step says when the route has not answered in time (D-364).
				'late'     => 'The shop did not answer in time. Try again in a moment.',
				// No REST nonce for a visitor: the page may be cached, and the routes read a visitor by the session.
				'rest'     => '',
			),
			wp_interactivity_config( BuilderPage::STORE )
		);
		self::assertFalse( wp_interactivity_state( BuilderPage::STORE )['pending'] );
		self::assertFalse( wp_interactivity_state( BuilderPage::STORE )['added'], 'Nothing is added on load.' );
		self::assertFalse( wp_interactivity_state( BuilderPage::STORE )['canCopy'], 'The store says whether the browser can copy.' );
		self::assertContains( BuilderPage::MODULE, wp_script_modules()->get_queue(), 'the kit\'s page has no block to load it' );
		self::assertTrue( wp_style_is( BuilderPage::STYLE ), 'nor its styles (D-159)' );
		self::assertStringEndsWith( 'build/builder/style-index.css', (string) wp_styles()->registered[ BuilderPage::STYLE ]->src, 'the block\'s own stylesheet, from its block.json' );
		self::assertNotNull( wp_script_modules()->get_registered( BuilderPage::MODULE ), 'the block registers it, from build/builder/view.js' );
	}

	public function test_a_signed_in_shoppers_page_gives_the_store_their_rest_nonce_so_the_routes_read_them_as_themselves(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+1@example.com' ) );
		wp_set_current_user( $shopper );
		$this->go_to( (string) get_permalink( $this->kit ) );
		$this->kitPage();
		$nonce = wp_interactivity_config( BuilderPage::STORE )['rest'] ?? null;
		self::assertIsString( $nonce );
		self::assertSame( 1, wp_verify_nonce( $nonce, 'wp_rest' ), 'WordPress reads the shopper from the cookie only with this nonce (D-2158)' );
		wp_set_current_user( 0 );
	}

	// Audit 13, milestone 6: the plan's risk 8 promised a query count on the page's render, as the route has one. The
	// count is of a render that draws deck cards (D-3462): with no picks the page opens on the width question and lists
	// no deck, so a query a card asked could not show. At the added decks' width, 10 are drawn whole, under a page of
	// the shelf's 30 (`BuildLink::PAGE`, D-244), and 30 and 60 fill it: a query a drawn card asked would make 30 cost
	// more than 10, where 30 against 60, both a full page, would hide it.
	public function test_the_page_renders_with_the_same_number_of_queries_however_many_parts_a_step_has(): void {
		$decks = (int) wp_get_object_terms( $this->parts['deck 8.0'], 'product_cat', array( 'fields' => 'ids' ) )[0];
		$sent  = array( '_width' => '8.25in' );
		$added = 0;
		$count = function ( bool $cold ) use ( $sent ): array {
			// Once for whatever is read the first time a part is met, then the render that is counted.
			$this->kitPage( $sent );
			if ( $cold ) {
				wp_cache_flush();
			}
			$GLOBALS['wp_interactivity'] = new WP_Interactivity_API();
			$before                      = get_num_queries();
			$html                        = $this->kitPage( $sent );
			$asked                       = get_num_queries() - $before;
			return array( $asked, self::dom( $html )->query( '//input[@type="radio" and @name="cbuild[deck]"][not(@value="0")]' )->length );
		};
		$more  = function ( int $upTo ) use ( $decks, &$added ): void {
			for ( ; $added < $upTo; $added++ ) {
				$this->parts[ 'deck 8.25 ' . $added ] = $this->part( 'Deck 8.25 ' . $added, '65', array( 'deck_width' => '8.2500' ), $decks );
			}
		};

		// Fewer decks than a step lists, all of them drawn; then more than it lists, and twice as many again.
		$more( 10 );
		[ $warm, $cards ] = $count( false );
		self::assertSame( 10, $cards, 'every deck at the width is drawn' );
		[ $cold, $cards ] = $count( true );
		self::assertSame( 10, $cards, 'every deck at the width is drawn, cold' );
		foreach ( array( 30, 60 ) as $upTo ) {
			$more( $upTo );
			self::assertSame( array( $warm, BuildLink::PAGE ), $count( false ), "warm, {$upTo} decks: as many queries as for 10, the step's cards drawn" );
			self::assertSame( array( $cold, BuildLink::PAGE ), $count( true ), "cold, {$upTo} decks: as many queries as for 10, the step's cards drawn" );
		}
		self::assertLessThanOrEqual( 15, $warm, 'warm, as the state route' );
		self::assertLessThanOrEqual( 60, $cold, 'cold, as the state route' );
	}

	// Audit, spec review S12 (plan risk 3): markup sent through every text the builder shows is text, never a tag.
	public function test_markup_in_every_text_the_builder_shows_is_printed_as_text(): void {
		$evil = '<img src=x onerror=alert(1)>';
		foreach ( array( 'cbuild_slot_label', 'cbuild_preset_label', 'cbuild_kit_text', 'cbuild_arrival_estimate', 'cbuild_delivery_line' ) as $filter ) {
			add_filter( $filter, static fn(): string => $evil );
		}
		add_filter( 'cbuild_summary_notes', static fn(): array => array( $evil ) );
		$deck = wc_get_product( $this->parts['deck 8.5'] );
		$deck->set_name( $evil );
		$deck->save();
		do_action( 'cbuild_parts_changed', array( $this->parts['deck 8.5'] ) );

		$states = array(
			'the blank start' => array(),
			'a step'          => array(
				'deck' => (string) $this->parts['deck 8.5'],
				'step' => 'trucks',
			),
			'the review'      => array(
				'deck'     => (string) $this->parts['deck 8.5'],
				'assembly' => '1',
				'step'     => 'review',
			),
		);
		foreach ( $states as $state => $build ) {
			$html = $this->kitPage( $build );
			self::assertStringNotContainsStringIgnoringCase( '<img src=x', $html, $state . ': no tag of the answer is live.' );
			self::assertSame( 0, self::dom( $html )->query( '//*[@onerror]' )->length, $state );
			self::assertStringContainsString( '&lt;img src=x onerror=alert(1)&gt;', $html, $state . ': the answer is still shown, as text.' );
		}
	}

	public function test_every_link_into_a_state_carries_nofollow_on_every_state(): void {
		// The kit's deck and trucks alone required, so a build of the two reaches the review; and a truck for less that
		// fits the 8.0 deck as the 139 does, so the review offers a swap (#135).
		$category = static fn( int $part ): int => (int) wp_get_object_terms( $part, 'product_cat', array( 'fields' => 'ids' ) )[0];
		$slots    = KitDocuments::slots();
		foreach ( $slots['slots'] as $at => $slot ) {
			$slots['slots'][ $at ]['required'] = $at < 2;
		}
		$slots['slots'][0]['sources'] = array( 'categories' => array( $category( $this->parts['deck 8.0'] ) ) );
		$slots['slots'][1]['sources'] = array( 'categories' => array( $category( $this->parts['truck 139'] ) ) );
		$this->kit                    = KitFactory::kit( 'Complete', array( Options::META_KIT_SLOTS => $slots ) )->get_id();
		$less   = $this->part(
			'Truck 139 for less',
			'20',
			array(
				'axle_width'    => '8.0000',
				'deck_min'      => '7.8000',
				'deck_max'      => '8.2000',
				'baseplate'     => 'new_school',
				'max_wheel'     => '56.0000',
				'axle_diameter' => '8.0000',
				'set_size'      => '2',
			),
			$category( $this->parts['truck 139'] )
		);
		$swaps  = array(
			'deck'   => (string) $this->parts['deck 8.0'],
			'trucks' => (string) $this->parts['truck 139'],
			'step'   => 'review',
		);
		$states = array(
			'the blank start'                    => array(),
			'a step'                             => array( 'deck' => (string) $this->parts['deck 8.5'] ),
			'the error summary'                  => array( 'step' => 'review' ),
			'the review'                         => array(
				'deck' => (string) $this->parts['deck 8.5'],
				'step' => 'review',
			),
			// The guided start with its answers sent: its builds, and "Build your own at" a width (#134).
			'a guided start with answers'        => array(
				'_guide' => array(
					'shoe'  => '2',
					'asked' => '1',
				),
			),
			'a review with swaps'                => $swaps,
			// After a swap: its notice and Undo, a link back to the picks before it.
			'a page after a swap'                => array(
				'trucks' => (string) $less,
				'_undo'  => array( 'trucks' => (string) $this->parts['truck 139'] ),
			) + $swaps,
		);
		$expect = array(
			'a guided start with answers' => 'cbuild-guide__width',
			'a review with swaps'         => 'cbuild-swap',
			'a page after a swap'         => 'cbuild-swapped__undo',
		);
		foreach ( $states as $state => $build ) {
			$dom   = self::dom( $this->kitPage( $build ) );
			$links = $dom->query( '//div[contains(concat(" ",@class," ")," cbuild ")]//a[contains(@href,"cbuild%5B") or contains(@href,"cbuild[")]' );
			self::assertGreaterThan( 0, $links->length, $state . ' has links into states to check.' );
			if ( isset( $expect[ $state ] ) ) {
				self::assertGreaterThan( 0, $dom->query( '//div[contains(concat(" ",@class," ")," cbuild ")]//a[contains(concat(" ",@class," ")," ' . $expect[ $state ] . ' ")][contains(@href,"cbuild%5B") or contains(@href,"cbuild[")]' )->length, $state . ': its own link, ' . $expect[ $state ] . ', is among them.' );
			}
			foreach ( $links as $link ) {
				self::assertSame( 'nofollow', $link->getAttribute( 'rel' ), $state . ': ' . trim( $link->textContent ) . ' leads into a state, so crawlers are asked not to follow it (spec: SEO and sharing).' );
			}
		}
	}
}
