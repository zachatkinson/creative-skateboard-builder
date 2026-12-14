<?php
/**
 * `bash tools/lane.sh <n> reset`'s work on a site: tools/lane-reset.php.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\CacheTally;
use CreativeBranding\SkateboardBuilder\Adapter\PostGraphics;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Pipeline item 3 (D-2601): a long-lived lane site piled up 264 shoppers' graphics against the site's 200, and the
 * hour's upload counts of earlier runs, so its uploads were refused for the lane's age. A reset empties both, between
 * groups, without touching an order's graphic or what is not a count.
 */
final class LaneResetTest extends IntegrationTestCase {

	/**
	 * The tool.
	 */
	private const TOOL = __DIR__ . '/../../tools/lane-reset.php';

	/**
	 * A shopper's graphic, held by an order when it has a parent.
	 *
	 * @param int $order The order holding it, or 0.
	 */
	private static function graphic( int $order ): int {
		$id = wp_insert_post(
			array(
				'post_type'   => GraphicKeys::POST_TYPE,
				'post_status' => 'private',
				'post_name'   => wp_generate_password( 20, false ),
				'post_title'  => 'user:1',
				'post_parent' => $order,
			),
			true
		);
		self::assertIsInt( $id );
		return $id;
	}

	/**
	 * The rows the counts take in the options table.
	 */
	private static function countRows(): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_transient_' . Options::TRANSIENT_PREFIX . 'rate_' ) . '%' ) ); // phpcs:ignore
	}

	public function test_a_reset_empties_the_graphics_no_order_holds_and_the_rate_transients_and_keeps_the_rest(): void {
		self::assertFileExists( self::TOOL, 'tools/lane-reset.php does the reset' );
		require_once self::TOOL;

		$order     = self::factory()->post->create();
		$unordered = array( self::graphic( 0 ), self::graphic( 0 ), self::graphic( 0 ) );
		$ordered   = self::graphic( $order );
		$tally     = new CacheTally( new FakeClock() );
		foreach ( array( 'graphic|a', 'placement|b', 'c' ) as $key ) {
			$tally->add( hash( 'sha256', $key ), 3600 );
		}
		$tally->add( hash( 'sha256', 'graphic|a' ), 3600 );
		set_transient( Options::TRANSIENT_PREFIX . 'logged_graphic_site_full', 1, HOUR_IN_SECONDS );
		$route = Options::TRANSIENT_PREFIX . 'logged_route_' . md5( \RuntimeException::class );
		set_transient( $route, 1, HOUR_IN_SECONDS );
		set_transient( Options::RENDITIONS_FAILED, 1, DAY_IN_SECONDS );
		$draft = Options::TRANSIENT_PREFIX . 'kit_draft_7_1';
		set_transient( $draft, array( 'kept' ), HOUR_IN_SECONDS );
		if ( ! wp_using_ext_object_cache() ) {
			self::assertGreaterThan( 0, self::countRows() );
		}

		// ALL-I2-10 (D-3369): the reset's own query and the plugin's count of graphics no order holds are one condition,
		// so the reset takes exactly what Site Health and the purge call unordered.
		self::assertSame( 3, ( new PostGraphics() )->unordered(), 'the plugin counts the three the reset will take' );

		$said = cbuild_lane_reset();

		self::assertSame( 0, ( new PostGraphics() )->unordered(), 'and none is left by the plugin\'s count' );

		self::assertSame( 3, $said['graphics'], 'the three graphics no order holds' );
		self::assertSame( wp_using_ext_object_cache() ? 2 : 3, $said['held'], 'the log lines and the renditions\' wait, each counted once' );
		foreach ( $unordered as $id ) {
			self::assertNull( get_post( $id ), 'an unordered graphic is deleted' );
		}
		self::assertNotNull( get_post( $ordered ), 'an order\'s graphic is kept' );
		self::assertSame( 0, self::countRows(), 'no upload, placement or minute count is left' );
		self::assertSame( 1, $tally->add( hash( 'sha256', 'graphic|a' ), 3600 ), 'so an address\'s count starts again' );
		self::assertFalse( get_transient( Options::TRANSIENT_PREFIX . 'logged_graphic_site_full' ), 'the hour\'s once-only log lines go' );
		// A key that ends in a failure's hash is found by its row alone; a persistent object cache keeps no row and its
		// API lists no key, so the reset cannot name it there (D-3070).
		if ( ! wp_using_ext_object_cache() ) {
			self::assertFalse( get_transient( $route ), 'a failure\'s too, found by its row' );
		}
		self::assertFalse( get_transient( Options::RENDITIONS_FAILED ), 'and the renditions\' wait after a failure' );
		self::assertSame( array( 'kept' ), get_transient( $draft ), 'a transient that is no count is kept' );
		self::assertSame( 0, cbuild_lane_reset()['graphics'], 'a second reset finds nothing' );
	}
}
