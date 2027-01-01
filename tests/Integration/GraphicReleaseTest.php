<?php
/**
 * A graphic let go when its order ends or staff refuse it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WooGraphicOrders;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Order\GraphicOrderHooks;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\DeckOrder;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicKit;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product_Simple;

/**
 * The unordered clock from an order's end and from a refusal (D-2448, D-2496, D-2507), on WooCommerce's orders: a
 * cancelled, failed or refunded order lets its graphic go at the change, and it is deleted the shop's unordered days
 * later; an order paid after failing holds it again; a graphic two orders hold is kept while either goes on; a refused
 * line lets its graphic go at the refusal. A held graphic is held in the indexed column the site's count reads.
 */
final class GraphicReleaseTest extends IntegrationTestCase {

	use GraphicKit;
	use GraphicRetention;

	private const string TOKEN = 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee';

	private const string FIXTURE = __DIR__ . '/../Fixtures/graphics/plain.png';

	private const int DAY = 86400;

	public function set_up(): void {
		parent::set_up();
		remove_all_actions( 'woocommerce_order_status_changed' );
		$this->service( GraphicOrderHooks::class )->register();
		$graphic = new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 40, 30, 146, $this->service( Clock::class )->now(), 0 );
		copy( self::FIXTURE, (string) $this->service( GraphicFiles::class )->path( $graphic->fileName() ) );
		$this->service( GraphicStore::class )->add( $graphic );
	}

	public function tear_down(): void {
		$this->service( GraphicStore::class )->remove( self::TOKEN );
		parent::tear_down();
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function ends(): array {
		return array(
			'cancelled' => array( 'cancelled' ),
			'failed'    => array( 'failed' ),
			'refunded'  => array( 'refunded' ),
		);
	}

	/**
	 * @dataProvider ends
	 *
	 * @param string $end The status it ends in.
	 */
	public function test_an_order_that_ends_lets_its_graphic_go_and_it_goes_the_unordered_days_after( string $end ): void {
		$order = $this->ordered();
		self::assertSame( array( $order->get_id() ), $this->meta()['orders'] ?? null, 'held at checkout' );
		self::assertSame( $order->get_id(), $this->parent(), 'in the indexed column' );
		$before = $this->now();
		$order->update_status( $end );
		$after = $this->now();
		$meta  = $this->meta();
		self::assertSame( array( array(), 0 ), array( $meta['orders'] ?? null, $meta['order'] ?? null ) );
		self::assertSame( 0, $this->parent() );
		$graphic = $this->service( GraphicStore::class )->find( self::TOKEN );
		self::assertNotNull( $graphic?->released );
		$released = $graphic->released->getTimestamp();
		self::assertGreaterThanOrEqual( $before, $released );
		self::assertLessThanOrEqual( $after, $released );
		self::assertFalse( $graphic->ordered(), 'the eraser sees one no order holds' );
		self::assertSame( 0, $this->purge( $released + 7 * self::DAY - 1 ), 'a second before seven days from the change' );
		self::assertSame( 1, $this->purge( $released + 7 * self::DAY ) );
		self::assertNull( $this->service( GraphicStore::class )->find( self::TOKEN ) );
	}

	public function test_an_order_paid_after_failing_holds_its_graphic_again(): void {
		$now = $this->now();
		$order = $this->ordered();
		$order->update_status( 'failed' );
		$order->update_status( 'processing' );
		$meta = $this->meta();
		self::assertSame( array( array( $order->get_id() ), $order->get_id(), '' ), array( $meta['orders'] ?? null, $meta['order'] ?? null, $meta['released'] ?? null ) );
		self::assertSame( $order->get_id(), $this->parent() );
		self::assertSame( 0, $this->purge( $now + 400 * self::DAY ), 'its order is open' );
	}

	public function test_a_graphic_two_orders_hold_is_kept_while_either_goes_on(): void {
		$now = $this->now();
		$first  = $this->ordered();
		$second = $this->ordered();
		self::assertSame( array( $first->get_id(), $second->get_id() ), $this->meta()['orders'] ?? null );
		$first->update_status( 'cancelled' );
		$meta = $this->meta();
		self::assertSame( array( array( $second->get_id() ), $second->get_id() ), array( $meta['orders'] ?? null, $meta['order'] ?? null ) );
		self::assertNotSame( '', $meta['released'] ?? '', 'each let-go is kept, the last to let go counting (D-2689)' );
		self::assertSame( $second->get_id(), $this->parent() );
		self::assertSame( 0, $this->purge( $now + 400 * self::DAY ), 'the second order is open' );
		$second->set_date_completed( $now );
		$second->save();
		// One moment for the whole test (the 1.13.0 audit's TST-10): the completion and the purge read the same now, so
		// the margin is a second, not a minute a slow runner had to finish inside.
		self::assertSame( 0, $this->purge( $now + 90 * self::DAY - 1 ), 'kept ninety days after the second is completed, to the second' );
		// To the second on both sides (TINT-14): a 91 day keep would pass a purge a day later.
		self::assertSame( 1, $this->purge( $now + 90 * self::DAY ), 'gone at ninety days' );
	}

	// The whole pass's ALL-E13 (D-2838): a hold read the list of orders, changed it and wrote it with nothing between,
	// so one that landed from another request between the read and the write was written over, and the graphic went on
	// the unordered clock while that order held it. The write is held to the meta as read, and tried again.
	public function test_a_hold_that_lands_between_anothers_read_and_write_is_kept(): void {
		global $wpdb;
		$first = $this->ordered();
		$post  = $this->post();
		// Orders no other holds: a fixed ID met the first order's on a suite whose random order had made that many posts
		// (#453), and a hold of an order already listed writes nothing.
		$landed = $first->get_id() + 1;
		$late   = $first->get_id() + 2;
		// What this request read, in the cache; then another request's hold, written to the table past it.
		self::assertSame( array( $first->get_id() ), $this->meta()['orders'] ?? null );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$meta = maybe_unserialize( (string) $wpdb->get_var( $wpdb->prepare( 'SELECT meta_value FROM %i WHERE post_id = %d AND meta_key = %s', $wpdb->postmeta, $post, GraphicKeys::META ) ) );
		self::assertIsArray( $meta );
		$meta['orders'][] = $landed;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_value, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$wpdb->update( $wpdb->postmeta, array( 'meta_value' => maybe_serialize( $meta ) ), array( 'post_id' => $post, 'meta_key' => GraphicKeys::META ) );
		self::assertSame( array( $first->get_id() ), $this->meta()['orders'] ?? null, 'the cached copy is the one read before' );
		$this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicHolds::class )->hold( self::TOKEN, $late );
		wp_cache_delete( $post, 'post_meta' );
		self::assertSame( array( $first->get_id(), $landed, $late ), $this->meta()['orders'] ?? null, 'both holds are listed' );
	}

	public function test_a_hold_that_cannot_be_written_is_logged_and_thrown(): void {
		global $wpdb;
		$first  = $this->ordered();
		// An order no other holds, so the hold has a row to write: a fixed ID that met the first order's was already listed,
		// and the hold wrote nothing and threw nothing (#453).
		$late   = $first->get_id() + 1;
		$logger = new \CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger();
		// The table takes no write of the record.
		$fails = static fn( string $sql ): string => str_starts_with( $sql, 'UPDATE' ) && str_contains( $sql, $wpdb->postmeta ) && str_contains( $sql, GraphicKeys::META ) ? 'SELECT 1 FROM DUAL WHERE 1 = 0' : $sql;
		add_filter( 'query', $fails );
		try {
			( new \CreativeBranding\SkateboardBuilder\Adapter\PostGraphicHolds( new \CreativeBranding\SkateboardBuilder\Repository\GraphicMetaRepository(), $logger ) )->hold( self::TOKEN, $late );
			self::fail( 'A hold that was not written was passed over in silence.' );
		} catch ( \CreativeBranding\SkateboardBuilder\Support\PluginException $thrown ) {
			self::assertSame( 'The orders that hold a graphic could not be written.', $thrown->getMessage() );
		} finally {
			remove_filter( 'query', $fails );
		}
		wp_cache_delete( $this->post(), 'post_meta' );
		self::assertSame( array( $first->get_id() ), $this->meta()['orders'] ?? null );
		self::assertCount( 1, $logger->lines );
		self::assertSame( $late, $logger->lines[0]['context']['order'] ?? null );
	}

	// ROT-S-8: a release whose meta was written and whose post's parent was refused was tried again; the order was gone
	// from the list, so the try changed nothing and counted as done, and the parent still named the order, which kept the
	// graphic out of the count of those no order holds.
	public function test_a_release_whose_parent_was_refused_once_brings_the_parent_into_line_on_the_next_try(): void {
		$order  = $this->ordered();
		$post   = $this->post();
		$refused = 0;
		$refuse  = static function ( bool $empty, array $data ) use ( $post, &$refused ): bool {
			if ( 0 === $refused && $post === (int) ( $data['ID'] ?? 0 ) ) {
				++$refused;
				return true;
			}
			return $empty;
		};
		self::assertSame( $order->get_id(), (int) get_post_field( 'post_parent', $post ) );
		add_filter( 'wp_insert_post_empty_content', $refuse, 10, 2 );
		try {
			$this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicHolds::class )->release( self::TOKEN, $order->get_id(), new \DateTimeImmutable( '@' . $this->now() ) );
		} finally {
			remove_filter( 'wp_insert_post_empty_content', $refuse );
		}
		self::assertSame( 1, $refused, 'the first write of the parent was refused' );
		self::assertSame( array(), $this->meta()['orders'] ?? null );
		clean_post_cache( $post );
		self::assertSame( 0, (int) get_post_field( 'post_parent', $post ), 'no order is its parent' );
	}

	public function test_an_order_let_go_after_another_was_completed_keeps_it_the_unordered_days_from_then(): void {
		$now = $this->now();
		// A4's audit, A-4 (D-2689): the first order was completed 100 days ago; the second fails now. The ordered clock
		// alone ended ten days ago, so the day's run deleted the graphic the second, paid on a second try, needs.
		$first = $this->ordered();
		$first->update_status( 'completed' );
		// Completed 100 days ago: WooCommerce stamps the status change now (class-wc-order.php:389), so the date after.
		$first->set_date_completed( $now - 100 * self::DAY );
		$first->save();
		$second = $this->ordered();
		$second->update_status( 'failed' );
		// To the second, from when the second let it go: a day off either way fails (the 1.11.0 audit's ALL-L-10).
		$released = $this->service( GraphicStore::class )->find( self::TOKEN )?->released;
		self::assertNotNull( $released );
		self::assertSame( 0, $this->purge( $released->getTimestamp() + 7 * self::DAY - 1 ), 'kept the unordered days from the second\'s end' );
		self::assertSame( 1, $this->purge( $released->getTimestamp() + 7 * self::DAY ) );
	}

	public function test_an_order_that_ended_where_the_plugin_never_heard_lets_its_graphic_go(): void {
		// A4's audit, A-5 (D-2690): the status written while the plugin was inactive, or by an import.
		$order = $this->ordered();
		remove_all_actions( 'woocommerce_order_status_changed' );
		$order->update_status( 'cancelled' );
		self::assertSame( array( $order->get_id() ), $this->meta()['orders'] ?? null, 'the plugin never heard' );
		// To the second, from WooCommerce's modified date (ALL-L-10).
		$changed = wc_get_order( $order->get_id() )?->get_date_modified()?->getTimestamp();
		self::assertIsInt( $changed );
		self::assertSame( 0, $this->purge( $changed + 7 * self::DAY - 1 ), 'kept the unordered days from its last change' );
		self::assertSame( 1, $this->purge( $changed + 7 * self::DAY ) );
	}

	/**
	 * The 1.10.0 audit's PERF-7: the purge's page asked WooCommerce for its orders twice, once for what holds the
	 * graphics and once again for those that ended (D-2690). The orders `held()` read answer `ended()` for the same
	 * orders, with no query of their own, and say the same as a read of their own.
	 */
	public function test_the_orders_a_page_holds_are_read_once_for_both_questions(): void {
		$open  = $this->ordered()->get_id();
		$ended = $this->ordered();
		$ended->update_status( 'cancelled' );
		$binned = $this->ordered();
		$bin    = $binned->get_id();
		$binned->delete( false );
		$asked = array( $open, $ended->get_id(), $bin );
		$fresh = new WooGraphicOrders();
		$alone = $fresh->ended( $asked );
		$read  = new WooGraphicOrders();
		wp_cache_flush();
		$held = $read->held( $asked );
		$found = array_keys( $held );
		sort( $found );
		self::assertSame( $asked, $found, 'each order is found, the bin\'s too' );
		$before = get_num_queries();
		$said   = $read->ended( $asked );
		self::assertSame( 0, get_num_queries() - $before, 'what ended is read from the orders just read' );
		self::assertEquals( $alone, $said, 'and says what a read of its own says' );
		self::assertSame( array( $ended->get_id() ), array_keys( $said ), 'the cancelled order alone, not the bin\'s' );
		$before = get_num_queries();
		$read->ended( array( $open, $ended->get_id(), PHP_INT_MAX ) );
		self::assertGreaterThan( 0, get_num_queries() - $before, 'an order held() was not asked is read' );
	}

	public function test_a_refused_line_lets_its_graphic_go_from_the_refusal(): void {
		$order   = $this->ordered( true );
		$item    = array_key_first( $order->get_items() );
		$reasons = array( 'It is too soft.' );
		$before  = $this->now();
		self::assertNull( $this->service( GraphicApproval::class )->refuse( $order->get_id(), (int) $item, $reasons[0], $reasons, 1, 'Pay it back.', 'Not refunded: %s' ) );
		$graphic = $this->service( GraphicStore::class )->find( self::TOKEN );
		self::assertNotNull( $graphic?->released );
		self::assertGreaterThanOrEqual( $before, $graphic->released->getTimestamp() );
		self::assertSame( array(), $graphic->orders );
		self::assertSame( 'processing', wc_get_order( $order->get_id() )?->get_status(), 'the order goes on, its wheels not refunded' );
		self::assertSame( 1, $this->purge( $graphic->released->getTimestamp() + 7 * self::DAY ) );
	}

	public function test_a_held_graphic_is_not_counted_among_those_no_order_holds(): void {
		$store = $this->service( GraphicStore::class );
		$none  = $store->unordered();
		$order = $this->ordered();
		self::assertSame( $none - 1, $store->unordered(), 'the site\'s cap counts it no longer' );
		$order->update_status( 'cancelled' );
		self::assertSame( $none, $store->unordered() );
	}

	/**
	 * A paid order with a deck line carrying the graphic, held as checkout holds it.
	 *
	 * @param bool $wheels Whether a line of wheels comes too, so refunding the deck leaves the order going.
	 */
	private function ordered( bool $wheels = false ): WC_Order {
		$deck = DeckOrder::deck();
		$order = wc_create_order();
		$id    = (int) $order->add_product( $deck, 1 );
		if ( $wheels ) {
			$other = new WC_Product_Simple();
			$other->set_name( 'Wheels' );
			$other->set_status( 'publish' );
			$other->set_regular_price( '40' );
			$other->save();
			$order->add_product( $other, 1 );
		}
		$order->set_billing_email( 'shopper+2@example.com' );
		$order->set_payment_method( 'cheque' );
		$order->calculate_totals();
		$order->save();
		$item = $order->get_item( $id );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		DeckOrder::carries( $item, self::TOKEN, $deck->get_id() );
		// Read again, as checkout's hook gets it: the saved line with its graphic.
		$saved = wc_get_order( $order->get_id() );
		self::assertInstanceOf( WC_Order::class, $saved );
		$this->service( GraphicOrderHooks::class )->hold( $saved );
		$saved->update_status( 'processing' );
		return $saved;
	}

	/**
	 * The graphic's meta.
	 *
	 * @return array<string, mixed>
	 */
	private function meta(): array {
		$meta = get_post_meta( $this->post(), GraphicKeys::META, true );
		self::assertIsArray( $meta );
		return $meta;
	}

	/**
	 * The graphic's post's parent.
	 */
	private function parent(): int {
		return (int) get_post_field( 'post_parent', $this->post() );
	}

	/**
	 * The graphic's post.
	 */
	private function post(): int {
		return $this->postOfToken( self::TOKEN );
	}
}
