<?php
/**
 * The order's flag for a graphic waiting for staff, and the orders it lists.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WooGraphicReviews;
use CreativeBranding\SkateboardBuilder\Admin\Overview\Links;
use CreativeBranding\SkateboardBuilder\Admin\Overview\ListViews;
use CreativeBranding\SkateboardBuilder\Admin\OverviewScreen;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ToApprove;
use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\ToApproveMigration;
use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\ReviewMeta;
use CreativeBranding\SkateboardBuilder\Support\ToApproveKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicReviewFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Order;

/**
 * #391 (D-4065, D-4070): the review sets and clears `_cbuild_graphic_to_approve`, read through `wc_get_orders()` with
 * HPOS on, and off in the `hpos-off` variant.
 */
final class GraphicsToApproveTest extends IntegrationTestCase {

	use GraphicReviewFixture;

	/**
	 * The order's flag, read afresh.
	 *
	 * @param int $order The order's ID.
	 */
	private static function flag( int $order ): string {
		$found = wc_get_order( $order );
		self::assertInstanceOf( WC_Order::class, $found );
		return (string) $found->get_meta( ToApproveKeys::META );
	}

	private function port(): GraphicsToApprove {
		return $this->service( GraphicsToApprove::class );
	}

	public function test_a_placed_order_is_marked_at_checkout_and_listed(): void {
		$id = $this->order->get_id();
		self::assertSame( '1', self::flag( $id ), 'the checkout\'s hook marked it' );
		self::assertSame( 1, $this->port()->count() );
		$listed = $this->port()->orders( 20 );
		self::assertCount( 1, $listed );
		self::assertSame( array( $id, $this->order->get_order_number(), array( 'Deck to print' ) ), array( $listed[0]['order'], $listed[0]['number'], $listed[0]['decks'] ) );
		self::assertSame( $this->order->get_edit_order_url(), $listed[0]['edit'] );
		self::assertEqualsWithDelta( $this->now(), $listed[0]['placed']?->getTimestamp(), 2, 'when it was paid' );
	}

	public function test_approval_clears_the_flag(): void {
		$this->sent( 'approve' );
		self::assertSame( '', self::flag( $this->order->get_id() ) );
		self::assertSame( 0, $this->port()->count() );
		self::assertSame( array(), $this->port()->orders( 20 ) );
	}

	// The 1.14.0 diff audit's A-10: the reviews wrote the flag through a writer they built; they write it through the
	// port the container gives them, and test_approval_clears_the_flag shows the container gives it.
	public function test_a_decision_writes_the_flag_through_the_port_it_is_given(): void {
		$item = $this->order->get_item( $this->item );
		self::assertNotFalse( $item );
		$review = Review::read( ReviewMeta::of( $item ) );
		self::assertNotNull( $review );
		$spy = new class() implements GraphicsToApprove {

			/**
			 * The orders marked.
			 *
			 * @var list<int>
			 */
			public array $marked = array();

			public function mark( int $order ): void {
				$this->marked[] = $order;
			}

			public function count(): int {
				return 0;
			}

			public function orders( int $most ): array {
				return array();
			}
		};
		( new WooGraphicReviews() )->withApprove( static fn(): GraphicsToApprove => $spy )->decide( $this->order->get_id(), $this->item, $review );
		self::assertSame( array( $this->order->get_id() ), $spy->marked );
	}

	public function test_refusal_clears_the_flag(): void {
		$this->sent( 'refuse', 0 );
		self::assertSame( 'refused', $this->review()['state'] );
		self::assertSame( '', self::flag( $this->order->get_id() ) );
		self::assertSame( 0, $this->port()->count() );
	}

	public function test_an_order_waiting_for_payment_or_ended_is_marked_but_not_listed(): void {
		$placed = $this->order->get_id();
		$this->ordered( 'cheque', false, false );
		$unpaid = $this->order->get_id();
		self::assertSame( '1', self::flag( $unpaid ), 'marked: its line waits' );
		self::assertSame( 1, $this->port()->count(), 'the placed one alone' );
		self::assertSame( array( $placed ), array_column( $this->port()->orders( 20 ), 'order' ) );
		$this->order->set_status( 'processing' );
		$this->order->save();
		self::assertSame( 2, $this->port()->count(), 'once paid' );
		self::assertSame( array( $placed, $unpaid ), array_column( $this->port()->orders( 20 ), 'order' ), 'the oldest first' );
		self::assertSame( array( $placed ), array_column( $this->port()->orders( 1 ), 'order' ), 'as many as asked' );
		$this->order->set_status( 'cancelled' );
		$this->order->save();
		self::assertSame( 1, $this->port()->count(), 'an ended order can\'t be decided' );
	}

	public function test_a_flag_no_line_bears_out_is_cleared_as_the_list_is_read(): void {
		$id   = $this->order->get_id();
		$item = $this->order->get_item( $this->item );
		self::assertNotFalse( $item );
		$item->delete_meta_data( GraphicLineKeys::REVIEW );
		$item->save();
		self::assertSame( 1, $this->port()->count(), 'the flag alone is counted' );
		self::assertSame( array(), $this->port()->orders( 20 ) );
		self::assertSame( '', self::flag( $id ), 'and cleared' );
		self::assertSame( 0, $this->port()->count() );
	}

	// The 1.14.0 diff audit's A-9: the Overview read the count before the list cleared a flag no line bears out, so its
	// tile said 1 above a table that said none, on the load that cleared it.
	public function test_the_overview_counts_after_the_list_clears_a_flag_no_line_bears_out(): void {
		$item = $this->order->get_item( $this->item );
		self::assertNotFalse( $item );
		$item->delete_meta_data( GraphicLineKeys::REVIEW );
		$item->save();
		self::assertSame( 1, $this->port()->count(), 'the flag alone is counted' );
		ob_start();
		$this->service( OverviewScreen::class )->render();
		$html = (string) ob_get_clean();
		self::assertMatchesRegularExpression( '#data-tile="graphics">\s*<h2>Graphics to approve</h2>\s*<p class="cbuild-overview__line"><span class="cbuild-overview__figure">0</span> orders wait#', $html );
		self::assertStringContainsString( 'No graphic is waiting.', $html );
	}

	public function test_the_update_marks_an_order_placed_before_it_and_run_again_writes_nothing(): void {
		$id    = $this->order->get_id();
		$order = wc_get_order( $id );
		self::assertInstanceOf( WC_Order::class, $order );
		$order->delete_meta_data( ToApproveKeys::META );
		$order->save_meta_data();
		self::assertSame( 0, $this->port()->count(), 'as 1.13.0 placed it' );
		$migration = $this->service( ToApproveMigration::class );
		self::assertTrue( $migration->run( Cursor::start() )->done );
		self::assertSame( '1', self::flag( $id ) );
		self::assertSame( 1, $this->port()->count() );
		$saves = did_action( 'woocommerce_update_order' );
		self::assertTrue( $migration->run( Cursor::start() )->done );
		self::assertSame( $saves, did_action( 'woocommerce_update_order' ), 'nothing saved again' );
		self::assertSame( '1', self::flag( $id ) );
	}

	public function test_the_orders_list_gains_a_view_of_them_and_its_query_keeps_to_them_where_asked(): void {
		$links = $this->service( ListViews::class );
		$views = $links->views( array( 'all' => '<a href="x" class="current" aria-current="page">All</a>' ) );
		self::assertIsArray( $views );
		self::assertStringContainsString( '>Graphics to approve <span class="count">(1)</span></a>', (string) $views[ ToApproveKeys::PARAM ] );
		self::assertStringContainsString( 'href="' . esc_url( Links::ordersUrl() ) . '"', (string) $views[ ToApproveKeys::PARAM ] );
		self::assertSame( array( 'status' => array( 'wc-processing' ) ), $links->orders( array( 'status' => array( 'wc-processing' ) ) ), 'not asked' );
		$_GET[ ToApproveKeys::PARAM ] = '1';
		try {
			$views = $links->views( array( 'all' => '<a href="x" class="current" aria-current="page">All</a>' ) );
			self::assertIsArray( $views );
			self::assertSame( '<a href="x">All</a>', $views['all'], 'the view shown is the one marked' );
			self::assertStringContainsString( 'class="current" aria-current="page"', (string) $views[ ToApproveKeys::PARAM ] );
			$args = $links->orders( array( 'limit' => 20 ) );
			self::assertIsArray( $args );
			self::assertSame( array( ToApproveKeys::META, '1' ), array( $args['meta_key'] ?? null, $args['meta_value'] ?? null ) );
			// The 1.14.0 audit's DOM-6 and SRV-1 (D-4143): the view reads what the Overview's count reads, less the paging.
			self::assertSame( ToApproveKeys::query( ToApprove::listed( array_keys( wc_get_order_statuses() ) ) ) + array( 'limit' => 20 ), $args );
			$found = wc_get_orders( $args + array( 'return' => 'ids' ) );
			self::assertSame( array( $this->order->get_id() ), $found, 'as the HPOS list asks wc_get_orders()' );
		} finally {
			unset( $_GET[ ToApproveKeys::PARAM ] );
		}
		$this->sent( 'approve' );
		self::assertSame( array( 'all' => 'x' ), $links->views( array( 'all' => 'x' ) ), 'no view while none waits' );
	}

	public function test_the_overview_lists_the_order_with_its_deck(): void {
		$page = $this->service( OverviewScreen::class );
		ob_start();
		$page->render();
		$html = (string) ob_get_clean();
		self::assertMatchesRegularExpression( '#data-tile="graphics">\s*<h2>Graphics to approve</h2>\s*<p class="cbuild-overview__line"><span class="cbuild-overview__figure">1</span> order waits for your review</p>#', $html );
		self::assertStringContainsString( '<a href="' . esc_url( $this->order->get_edit_order_url() ) . '">', $html );
		self::assertStringContainsString( 'Order #' . $this->order->get_order_number(), $html );
		self::assertStringContainsString( '<td>Deck to print</td>', $html );
	}
}
