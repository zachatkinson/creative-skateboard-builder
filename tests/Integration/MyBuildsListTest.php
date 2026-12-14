<?php
/**
 * My builds' list: its rows, their pictures and styles, and its queries.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\SaveBuildState;
use CreativeBranding\SkateboardBuilder\Front\SavedBuildHooks;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;

/**
 * Roadmap, milestone 8: "saved builds under My builds" (D-217). The list as drawn: each row's name, total, controls
 * and picture, the page's styles on its own handle, its picture requests as a page's, and its queries, which do not
 * grow with its builds.
 */
final class MyBuildsListTest extends CartTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\PostsSavedBuildForms;

	use \CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;

	/**
	 * The 1.10.0 audit's ALL-I-9: My builds' template says each key of a row it reads. A row as 1.9.0's caller passes
	 * it, with no graphic, as a request begun before the update includes this template (D-1611), draws without one.
	 */
	public function test_a_row_as_the_previous_release_passes_it_draws_with_no_graphic(): void {
		$rows    = array(
			array(
				'uuid'    => '5f0c6a5e-0000-4000-8000-000000000001',
				'name'    => 'Street setup',
				'picture' => null,
				'photo'   => '',
				'total'   => '',
				'ready'   => false,
				'saved'   => 'Saved today',
				'open'    => null,
			),
		);
		$action  = 'https://example.org/my-account/my-builds/';
		$undo    = null;
		$compare = null;
		$said    = null;
		$start   = null;
		ob_start();
		require CBUILD_PATH . 'templates/account/my-builds.php';
		$page = (string) ob_get_clean();
		self::assertStringContainsString( 'Street setup', $page );
		self::assertStringNotContainsString( 'cbuild-my-builds__graphic', $page );
	}

	public function test_my_builds_lists_each_build_with_its_total_today_and_open_carries_its_uuid_for_its_owner_alone(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Mine' ) );
		$uuid = $this->service( SavedBuilds::class )->of( $this->ana )[0]->uuid;

		ob_start();
		$this->service( SavedBuildHooks::class )->page();
		$html = (string) ob_get_clean();
		$dom  = new \DOMXPath( self::html( $html ) );
		self::assertSame( 'Mine', trim( (string) $dom->query( '//*[contains(@class,"cbuild-my-builds__name")]' )->item( 0 )?->textContent ) );
		$open = html_entity_decode( (string) $dom->query( '//a[contains(@class,"cbuild-my-builds__open")]/@href' )->item( 0 )?->nodeValue );
		self::assertStringContainsString( MyBuildsView::PARAM . '=' . $uuid, $open );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=review', $open );
		self::assertSame( 2, $dom->query( '//form[@method="post"]' )->length, 'Rename and Delete' );
		$ids = array_map( static fn( \DOMNode $node ): string => (string) $node->nodeValue, iterator_to_array( $dom->query( '//@id' ) ) );
		self::assertSame( $ids, array_values( array_unique( $ids ) ), 'no id twice' );
		self::assertStringNotContainsString( 'A part has changed', $html );

		// Opened: the page's Save build updates it, for her alone.
		$_GET[ MyBuildsView::PARAM ] = $uuid;
		self::assertSame( $uuid, ( new SaveBuildState( $this->service( SavedBuilds::class ) ) )->of()['saved'] );
		wp_set_current_user( $this->ben );
		self::assertSame( '', ( new SaveBuildState( $this->service( SavedBuilds::class ) ) )->of()['saved'], 'another customer\'s page ignores it' );
		wp_set_current_user( 0 );
		self::assertSame(
			array(
				'signedIn' => false,
				'action'   => '',
				'nonce'    => '',
				'saved'    => '',
			),
			( new SaveBuildState( $this->service( SavedBuilds::class ) ) )->of(),
			'nothing of a customer\'s on a page a cache may keep'
		);

		// A part gone since: listed, and said to have changed (re-checked on opening, by the builder).
		wp_set_current_user( $this->ana );
		wp_trash_post( $this->parts['wheels'] );
		$this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->forget();
		ob_start();
		$this->service( SavedBuildHooks::class )->page();
		self::assertStringContainsString( 'A part has changed since you saved it. Open the build to see which.', (string) ob_get_clean() );
	}

	/**
	 * The milestone 8 walkthrough: a build's picture sat inline with its name, so a two-word name wrapped around it. On
	 * My builds, and there alone, the picture takes its own line above the name, on the plugin's own handle (D-450).
	 */
	public function test_my_builds_sets_each_picture_above_its_name_and_no_other_page_gets_the_rule(): void {
		$styles = static function (): string {
			$after = wp_styles()->get_data( 'cbuild-my-builds', 'after' );
			return is_array( $after ) ? implode( '', $after ) : '';
		};
		// Each page gets styles of its own, and the site's are put back for the tests after this one.
		$kept = $GLOBALS['wp_styles'] ?? null;
		try {
			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A fresh set of styles for the test, restored below.
			$this->go_to( wc_get_account_endpoint_url( SavedBuildHooks::ENDPOINT ) );
			self::assertTrue( is_wc_endpoint_url( SavedBuildHooks::ENDPOINT ), 'on My builds' );
			do_action( 'wp_enqueue_scripts' );
			self::assertStringContainsString( '.cbuild-my-builds__build th img{display:block', $styles() );

			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- As above.
			$this->go_to( wc_get_account_endpoint_url( 'orders' ) );
			do_action( 'wp_enqueue_scripts' );
			self::assertStringNotContainsString( 'cbuild-my-builds', $styles(), 'not on another account page' );
		} finally {
			$GLOBALS['wp_styles'] = $kept; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored.
		}
	}

	/**
	 * Milestone 13's walkthrough: Kadence and Storefront dequeue `woocommerce-general`, and My builds' rules went with
	 * it, so the compare's table lost its scroll region on a phone. The rules print on the plugin's own handle, whatever
	 * a theme does with WooCommerce's (D-450).
	 */
	public function test_my_builds_rules_print_when_the_theme_dequeues_woocommerce_general(): void {
		$dequeue = static function (): void {
			wp_dequeue_style( 'woocommerce-general' );
		};
		add_action( 'wp_enqueue_scripts', $dequeue, 100 );
		$kept = $GLOBALS['wp_styles'] ?? null;
		try {
			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A fresh set of styles for the test, restored below.
			$this->go_to( wc_get_account_endpoint_url( SavedBuildHooks::ENDPOINT ) );
			do_action( 'wp_enqueue_scripts' );
			self::assertFalse( wp_style_is( 'woocommerce-general', 'enqueued' ), 'the theme has dequeued WooCommerce\'s styles' );
			ob_start();
			wp_print_styles();
			$printed = (string) ob_get_clean();
			self::assertStringContainsString( '.cbuild-compare{overflow-x:auto', $printed, 'the compare\'s scroll region' );
			self::assertStringContainsString( '.cbuild-compare__mark{', $printed, 'the Differs mark' );
			self::assertStringContainsString( 'tbody tr th[scope="row"]{display:block', $printed, 'each row\'s name on a phone (D-412)' );

			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- As above.
			$this->go_to( wc_get_account_endpoint_url( 'orders' ) );
			do_action( 'wp_enqueue_scripts' );
			ob_start();
			wp_print_styles();
			self::assertStringNotContainsString( 'cbuild-compare', (string) ob_get_clean(), 'not on another account page' );
		} finally {
			remove_action( 'wp_enqueue_scripts', $dequeue, 100 );
			$GLOBALS['wp_styles'] = $kept; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored.
		}
	}

	/**
	 * The 1.6.0 audit's S11-21: My builds with nothing saved says what to do next, with a link to the builder, the first
	 * a visitor may see by menu order; with no such kit, it says so with no link.
	 */
	public function test_my_builds_with_none_saved_links_to_a_builder_a_visitor_may_see(): void {
		wp_set_current_user( $this->ana );
		$dom  = new \DOMXPath( self::html( $this->page() ) );
		$link = $dom->query( '//p[contains(@class,"cbuild-my-builds__none")]//a/@href' );
		self::assertSame( 1, $link->length, 'one link in the empty state' );
		self::assertSame( $this->service( BuilderAddress::class )->of( $this->kit ), html_entity_decode( (string) $link->item( 0 )?->nodeValue ) );

		wp_update_post(
			array(
				'ID'          => $this->kit,
				'post_status' => 'draft',
			)
		);
		$dom = new \DOMXPath( self::html( $this->page() ) );
		self::assertSame( 1, $dom->query( '//p[contains(@class,"cbuild-my-builds__none")]' )->length );
		self::assertSame( 0, $dom->query( '//p[contains(@class,"cbuild-my-builds__none")]//a' )->length, 'no kit, no link' );
	}

	/**
	 * Audit 5: "distinct accessible names on every control". Each row's Open, Rename, Delete and name field are named
	 * for their build, so a list of the page's buttons is not twenty "Delete"s.
	 */
	public function test_each_rows_controls_are_named_for_their_build(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Street' ) );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Park' ) );
		$dom   = new \DOMXPath( self::html( $this->page() ) );
		$names = array();
		// The row's controls, its Compare box among them from 1.3.0 (#136); the one Compare button under the table is
		// named by its own words.
		foreach ( $dom->query( '//a[contains(@class,"cbuild-my-builds__open")] | //tbody//button | //input[@type="text"] | //input[@type="checkbox"]' ) as $control ) {
			self::assertInstanceOf( \DOMElement::class, $control );
			$names[] = $control->getAttribute( 'aria-label' );
		}
		sort( $names );
		self::assertSame( array( 'Compare Park', 'Compare Street', 'Delete Park', 'Delete Street', 'Name of Park', 'Name of Street', 'Open Park', 'Open Street', 'Rename Park', 'Rename Street' ), $names );
	}

	/**
	 * D-205: a page's requests for pictures have 10 of the queue's 50 places, so carts always have room. My builds is
	 * a page: with a page's share taken, it asks for none.
	 */
	public function test_my_builds_asks_for_pictures_as_a_page_does(): void {
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Street' ) );
		as_unschedule_all_actions( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::JOB, array(), Options::QUEUE_GROUP );
		for ( $i = 1; $i <= \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::PAGE_MOST; $i++ ) {
			as_enqueue_async_action( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::JOB, array( array( 'kit' => 9000 + $i, 'picks' => array( 'deck' => $i ) ) ), Options::QUEUE_GROUP );
		}
		try {
			$this->page();
			self::assertCount( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::PAGE_MOST, self::waiting( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::JOB ) );
		} finally {
			as_unschedule_all_actions( \CreativeBranding\SkateboardBuilder\Service\ComposedPictures::JOB, array(), Options::QUEUE_GROUP );
		}
	}

	/**
	 * The site as a cold request to My builds meets it, the same before each count (D-3070): the page drawn once, for
	 * what a PHP process does only the first time, then nothing cached. Two things outlive `wp_cache_flush()` unevenly
	 * and are put right here. WooCommerce's term counts are a transient, `wc_term_counts`, which the flush empties
	 * under a persistent object cache and leaves in the options table without one, so one count paid for making them
	 * again and the next did not. And the terms whose meta WordPress has yet to read wait in a queue the process keeps,
	 * so the first count read every term's meta in one query and the next read them a part's categories at a time, as a
	 * request in a process of its own does.
	 */
	private function cold(): void {
		$this->page();
		wp_cache_flush();
		delete_transient( 'wc_term_counts' );
		wp_metadata_lazyloader()->reset_queue( 'term' );
		$this->service( \CreativeBranding\SkateboardBuilder\Port\Kits::class )->forget();
	}

	/**
	 * Audit 2 and 8: My builds' queries do not grow with the builds on it.
	 */
	public function test_my_builds_makes_as_many_queries_for_twenty_builds_as_for_one(): void {
		// The test site has no placeholder image, which WordPress cannot cache and reads for each photo; a shop has one.
		update_option( 'woocommerce_placeholder_image', 0 );
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Build 1' ) );
		$this->cold();
		$before = get_num_queries();
		$this->page();
		$one = get_num_queries() - $before;
		for ( $i = 2; $i <= 20; $i++ ) {
			$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Build ' . $i ) );
		}
		$this->cold();
		$before = get_num_queries();
		$this->page();
		$twenty = get_num_queries() - $before;
		self::assertLessThanOrEqual( $one + 2, $twenty, sprintf( '%d queries for one build, %d for twenty', $one, $twenty ) );
	}

	// The release audit's ALL-D-1 (D-2978): each build with the shopper's graphic found the graphic by its token, twice,
	// and read its orders, a query or more a build. The page's graphics and their orders are read together now.
	public function test_my_builds_makes_as_many_queries_for_twenty_builds_with_a_graphic_as_for_one(): void {
		update_option( 'woocommerce_placeholder_image', 0 );
		wp_set_current_user( $this->ana );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		$owner = \CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner::signedIn( $this->ana )->key;
		$save  = function ( int $n ) use ( $owner ): void {
			$token = sprintf( '%032x', 0xab00 + $n );
			$this->graphic( $token, $owner, 2550, 9600 );
			WC()->session->set( \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::PLACED, array( $this->kit => array( 'token' => $token, 'at' => '0,0,150000,0' ) ) );
			$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Build ' . $n ) );
		};
		$count = function (): int {
			$this->cold();
			$before = get_num_queries();
			$html   = $this->page();
			self::assertStringContainsString( 'Your graphic is kept until', $html );
			return get_num_queries() - $before;
		};
		$save( 1 );
		$one = $count();
		for ( $n = 2; $n <= 20; $n++ ) {
			$save( $n );
		}
		$twenty = $count();
		WC()->session->set( \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::PLACED, null );
		self::assertSame( 20, substr_count( $this->page(), 'Your graphic is kept until' ), 'each build says until when' );
		self::assertLessThanOrEqual( $one + 2, $twenty, sprintf( '%d queries for one build with a graphic, %d for twenty', $one, $twenty ) );
	}

	// Cowork's review of 1.0.0, F19 (#105; D-309): a deck another plugin blurs in the cart's picture, which My builds
	// shows, is not shown by its photo while that picture is made.
	public function test_my_builds_shows_no_photo_of_a_deck_another_plugin_blurs_while_its_picture_is_made(): void {
		$photo = \CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles::attachment( 400, 400, false, 'jpeg' );
		$deck  = wc_get_product( $this->parts['deck'] );
		$deck->set_image_id( $photo );
		$deck->save();
		wp_set_current_user( $this->ana );
		$this->post( $this->saveFields( wp_create_nonce( SavedBuildHooks::SAVE ), 'Mine' ) );
		$file = (string) wp_basename( (string) get_attached_file( $photo ), '.jpeg' );
		self::assertStringContainsString( $file, $this->page(), 'the deck\'s photo, while the picture is made' );

		$flag = fn ( string $answer, int $part, string $slot, int $kit, string $use ): string => $part === $this->parts['deck'] && 'cart' === $use ? 'blurred' : $answer;
		add_filter( 'cbuild_composed_layer', $flag, 10, 5 );
		try {
			self::assertStringNotContainsString( $file, $this->page(), 'none of a deck flagged in the cart\'s picture' );
		} finally {
			remove_filter( 'cbuild_composed_layer', $flag, 10 );
		}
	}
}
