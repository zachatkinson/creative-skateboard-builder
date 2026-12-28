<?php
/**
 * GraphicPurge and GraphicPrivacy.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Service\GraphicPrivacy;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\UnreadGraphic;
use CreativeBranding\SkateboardBuilder\Service\GraphicLeftovers;
use CreativeBranding\SkateboardBuilder\Service\GraphicPurge;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * The retention deletes each graphic on the Clock (spec: Your own graphic, Retention), and the privacy tools list a
 * signed-in shopper's graphics and erase those no order holds (Privacy tools).
 */
final class GraphicPurgeTest extends TestCase {

	private const int DAY = 86400;

	private InMemoryGraphics $graphics;

	private FakeClock $clock;

	private GraphicPurge $purge;

	private FakeQueue $queue;

	private FakeLogger $logger;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
		$this->clock    = new FakeClock();
		$this->queue    = new FakeQueue();
		$this->logger   = new FakeLogger();
		$this->purge    = new GraphicPurge( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, $this->logger ), $this->clock, $this->queue, new GraphicLeftovers( $this->graphics, $this->graphics, $this->logger ), $this->logger );
	}

	public function test_an_unordered_graphic_goes_seven_days_after_it_came(): void {
		$this->keep( 'a', -7 * self::DAY );
		$this->keep( 'b', -7 * self::DAY + 1 );
		self::assertSame( 1, $this->purge->run( 0 ) );
		self::assertSame( array( 'b' ), array_keys( $this->graphics->records ) );
		self::assertSame( array( 'b.png' ), array_keys( $this->graphics->files ) );
		$this->clock->advance( 1 );
		self::assertSame( 1, $this->purge->run( 0 ) );
		self::assertSame( array(), $this->graphics->records );
	}

	// D-2729: a page's deletions run as one batch of the folder, so it is listed once, not twice a graphic.
	public function test_a_page_of_graphics_is_deleted_in_one_batch_of_the_folder(): void {
		$this->keep( 'a', -7 * self::DAY );
		$this->keep( 'b', -7 * self::DAY );
		$this->keep( 'c', 0 );
		self::assertSame( 2, $this->purge->withFolder( $this->graphics )->run( 0 ) );
		self::assertSame( 1, $this->graphics->batches );
		$this->keep( 'd', -7 * self::DAY );
		self::assertSame( 1, $this->purge->run( 0 ) );
		self::assertSame( 1, $this->graphics->batches, 'a copy: the purge it was made from lists nothing' );
		self::assertSame( array( 'c' ), array_keys( $this->graphics->records ) );
	}

	// D-2806: the purge reads a graphic's orders through HoldingOrders, the one home: 1.10.0's list, else the one order
	// 1.9.0 kept, and none for a 1.9.0 graphic kept with no order, which goes by the unordered clock.
	public function test_a_graphic_of_1_9_0_is_held_by_its_one_order_and_one_with_none_asks_for_none(): void {
		$this->graphics->orders[9] = null;
		$this->keep( 'a', -400 * self::DAY, 9 );
		$this->keep( 'b', -7 * self::DAY );
		self::assertSame( 1, $this->purge->run( 0 ) );
		self::assertSame( array( 'a' ), array_keys( $this->graphics->records ), 'its one order, not completed, holds it' );
		self::assertSame( array( array( 9 ) ), $this->graphics->orderReads, 'and order 0 is never asked for' );
	}

	public function test_the_days_are_the_shops(): void {
		$this->graphics->settings = array( 'graphic_unordered_days' => 1 );
		$this->keep( 'a', -self::DAY );
		self::assertSame( 1, $this->purge->run( 0 ) );
	}

	public function test_an_order_not_completed_keeps_its_graphic(): void {
		$this->graphics->orders[9] = null;
		$this->keep( 'a', -400 * self::DAY, 9 );
		self::assertSame( 0, $this->purge->run( 0 ) );
	}

	public function test_a_completed_orders_graphic_goes_ninety_days_after(): void {
		$this->graphics->orders[9] = $this->clock->now()->setTimestamp( $this->clock->timestamp() - 90 * self::DAY );
		$this->graphics->orders[8] = $this->clock->now()->setTimestamp( $this->clock->timestamp() - 90 * self::DAY + 1 );
		$this->keep( 'a', -400 * self::DAY, 9 );
		$this->keep( 'b', -400 * self::DAY, 8 );
		self::assertSame( 1, $this->purge->run( 0 ) );
		self::assertSame( array( 'b' ), array_keys( $this->graphics->records ) );
	}

	public function test_a_graphic_whose_order_is_gone_ends_as_one_no_order_holds(): void {
		$this->keep( 'a', -7 * self::DAY, 9 );
		self::assertSame( 1, $this->purge->run( 0 ) );
	}

	// A4's audit, A-5 (D-2690): an order that ended, cancelled, failed or refunded, where the status hook never reached
	// the plugin (it was inactive, or the status was written by an import), lets go of its graphic all the same, from
	// when the order was last changed: the daily run reads it, so the graphic is not kept for good.
	public function test_an_order_that_ended_unseen_lets_its_graphic_go_from_its_last_change(): void {
		$this->graphics->orders[9] = null;
		$this->graphics->orders[8] = null;
		$this->graphics->ended[9]  = $this->clock->now()->setTimestamp( $this->clock->timestamp() - 7 * self::DAY );
		$this->graphics->ended[8]  = $this->clock->now()->setTimestamp( $this->clock->timestamp() - 7 * self::DAY + 1 );
		$this->keep( 'a', -400 * self::DAY, 9, 'user:1', array( 9 ) );
		$this->keep( 'b', -400 * self::DAY, 8, 'user:1', array( 8 ) );
		self::assertSame( 1, $this->purge->run( 0 ) );
		self::assertSame( array( 'b' ), array_keys( $this->graphics->records ) );
		// One an open order holds too is kept.
		$this->graphics->orders[7] = null;
		$this->keep( 'c', -400 * self::DAY, 8, 'user:1', array( 8, 7 ) );
		$this->clock->advance( 1 );
		self::assertSame( 1, $this->purge->run( 0 ) );
		self::assertSame( array( 'c' ), array_keys( $this->graphics->records ) );
	}

	public function test_an_order_that_ended_unseen_before_another_let_it_go_keeps_it_from_the_later(): void {
		// D-2690 with D-2689: the later of the release kept and the unseen end.
		$this->graphics->orders[9] = null;
		$this->graphics->ended[9]  = $this->clock->now()->setTimestamp( $this->clock->timestamp() - 30 * self::DAY );
		$this->keep( 'a', -400 * self::DAY, 9, 'user:1', array( 9 ), -7 * self::DAY + 1 );
		self::assertSame( 0, $this->purge->run( 0 ), 'kept from its release, a day less than the unordered days ago' );
		self::assertSame( array( 'a' ), array_keys( $this->graphics->records ) );
	}

	// D-2448, D-2496 (D-2507): a graphic its orders let go, by an order's end or a refusal, goes the unordered days after
	// it was let go, not after it came.
	public function test_a_graphic_let_go_goes_the_unordered_days_after_it_was_let_go(): void {
		$this->keep( 'a', -400 * self::DAY, 0, 'user:1', array(), -7 * self::DAY );
		$this->keep( 'b', -400 * self::DAY, 0, 'user:1', array(), -7 * self::DAY + 1 );
		self::assertSame( 1, $this->purge->run( 0 ) );
		self::assertSame( array( 'b' ), array_keys( $this->graphics->records ) );
	}

	// Many orders to one graphic (D-2507): it is kept while any order holding it is open, and goes the ordered days after
	// the last of them is completed.
	public function test_a_graphic_two_orders_hold_waits_for_both(): void {
		$this->graphics->orders[9] = $this->clock->now()->setTimestamp( $this->clock->timestamp() - 400 * self::DAY );
		$this->graphics->orders[8] = null;
		$this->keep( 'a', -400 * self::DAY, 9, 'user:1', array( 9, 8 ) );
		self::assertSame( 0, $this->purge->run( 0 ), 'the second order is open' );
		$this->graphics->orders[8] = $this->clock->now()->setTimestamp( $this->clock->timestamp() - 90 * self::DAY + 1 );
		self::assertSame( 0, $this->purge->run( 0 ), 'ninety days after the later, less a second' );
		$this->clock->advance( 1 );
		self::assertSame( 1, $this->purge->run( 0 ) );
		self::assertSame( array( 9, 8 ), $this->graphics->orderReads[ count( $this->graphics->orderReads ) - 1 ] ?? null, 'both orders asked for' );
	}

	public function test_deleting_as_it_reads_passes_over_none(): void {
		for ( $i = 0; $i < 450; ++$i ) {
			$this->keep( sprintf( 'g%03d', $i ), -10 * self::DAY + $i );
		}
		$this->keep( 'young', 0 );
		self::assertSame( 450, $this->purge->run( 0 ) );
		self::assertSame( array( 'young' ), array_keys( $this->graphics->records ) );
		self::assertSame( array(), $this->queue->distinct, 'read to the end, nothing queued' );
	}

	// Audit #5 (D-2223): kept and due graphics mixed, the read goes past each kept one alone, so a deletion moves
	// nothing under it and every due one goes.
	public function test_kept_graphics_among_due_ones_are_passed_over_and_the_rest_deleted(): void {
		for ( $i = 0; $i < 500; ++$i ) {
			$this->keep( sprintf( 'g%03d', $i ), -10 * self::DAY + $i, 0 === $i % 3 ? 9 : 0 );
		}
		$this->graphics->orders[9] = null;
		self::assertSame( 333, $this->purge->run( 0 ) );
		self::assertCount( 167, $this->graphics->records, 'the graphics an open order holds' );
	}

	// Audit #5 (D-2223): a run reads ten batches at most, then queues the next from where it stopped, past what it kept.
	public function test_a_run_stops_after_its_batches_and_queues_the_next_from_there(): void {
		for ( $i = 0; $i < 2000; ++$i ) {
			$this->keep( sprintf( 'k%04d', $i ), -10 * self::DAY + $i, 9 );
		}
		$this->graphics->orders[9] = null;
		$this->keep( 'z-old', -9 * self::DAY );
		$this->keep( 'z-older', -9 * self::DAY );
		self::assertSame( 10, GraphicJobs::PAGES );
		self::assertSame( 0, $this->purge->run( 0 ), 'ten batches of kept graphics, the due ones not reached' );
		self::assertSame( array( array( GraphicJobs::PURGE, array( 'from' => 2000 ) ) ), $this->queue->distinct );
		self::assertSame( 2, $this->purge->run( 2000 ), 'the next run goes on from there' );
		self::assertSame( array( array( GraphicJobs::PURGE, array( 'from' => 2000 ) ) ), $this->queue->distinct, 'and, read to the end, queues none' );
	}

	public function test_a_place_to_start_below_none_starts_from_the_oldest(): void {
		$this->keep( 'a', -7 * self::DAY );
		$this->keep( 'b', -7 * self::DAY );
		self::assertSame( 2, $this->purge->run( -3 ) );
	}

	public function test_a_run_with_less_than_its_batches_to_read_queues_none(): void {
		for ( $i = 0; $i < 1999; ++$i ) {
			$this->keep( sprintf( 'k%04d', $i ), -10 * self::DAY + $i, 9 );
		}
		$this->graphics->orders[9] = null;
		self::assertSame( 0, $this->purge->run( 0 ) );
		self::assertSame( array(), $this->queue->distinct );
	}

	// The release audit's COH-14 (D-2289): a page's orders are read at once, not one by one.
	public function test_a_pages_orders_are_read_in_one_ask(): void {
		foreach ( array( 1, 2, 3, 4, 5 ) as $order ) {
			$this->graphics->orders[ $order ] = null;
			$this->keep( 'o' . $order, -100 * self::DAY, $order );
		}
		$this->graphics->orders[2] = $this->clock->now()->setTimestamp( $this->clock->timestamp() - 91 * self::DAY );
		$this->keep( 'gone', -100 * self::DAY, 7 );
		$this->keep( 'again', -1, 5 );
		$this->keep( 'none', -100 * self::DAY );
		self::assertSame( 3, $this->purge->run( 0 ), 'the completed order\'s, the missing order\'s and the unordered one' );
		self::assertCount( 1, $this->graphics->orderReads, 'one ask for the page' );
		$asked = $this->graphics->orderReads[0];
		self::assertTrue( array_is_list( $asked ), 'a list, as the port takes' );
		sort( $asked );
		self::assertSame( array( 1, 2, 3, 4, 5, 7 ), $asked, 'each order once, and no 0' );
	}

	// D-2273: a record that can't be read and isn't due is kept, and the next page reads past it as past a graphic kept.
	public function test_the_next_page_starts_past_every_record_kept_unreadable_ones_too(): void {
		for ( $i = 0; $i < 199; ++$i ) {
			$this->keep( sprintf( 'g%03d', $i ), -1 );
		}
		$this->graphics->unread[3] = new UnreadGraphic( 3, $this->clock->now(), 0 );
		self::assertSame( 0, $this->purge->run( 0 ) );
		self::assertSame( array( array( 0, 200 ), array( 200, 200 ) ), $this->graphics->pageAsks );
	}

	public function test_a_full_last_page_is_followed_by_an_empty_one(): void {
		for ( $i = 0; $i < 200; ++$i ) {
			$this->keep( sprintf( 'g%03d', $i ), -10 * self::DAY );
		}
		self::assertSame( 200, $this->purge->run( 0 ) );
		self::assertSame( array(), $this->queue->distinct );
	}

	public function test_a_users_graphics_are_listed_and_those_no_order_holds_erased(): void {
		$privacy = new GraphicPrivacy( $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ), $this->graphics );
		$this->keep( 'a', -2, 0, 'user:5' );
		$this->keep( 'b', -1, 3, 'user:5' );
		$this->keep( 'c', 0, 0, 'user:6' );
		$this->keep( 'z', 0, 0, 'user:0' );
		self::assertSame( array( 'a', 'b' ), array_map( static fn( Graphic $graphic ): string => $graphic->token, $privacy->of( 5 ) ) );
		self::assertSame( array(), $privacy->of( 0 ), 'a guest has no account to find them by' );
		self::assertSame(
			array(
				'removed' => 1,
				'kept'    => 1,
				'failed'  => 0,
			),
			$privacy->erase( 5 )
		);
		self::assertSame( array( 'b', 'c', 'z' ), array_keys( $this->graphics->records ) );
		self::assertArrayNotHasKey( 'a.png', $this->graphics->files );
	}

	public function test_a_graphics_print_file_goes_with_it_in_either_type(): void {
		$privacy = new GraphicPrivacy( $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ), $this->graphics );
		// Tokens as they are, 32 hex characters: the print files are found by a token alone (ALL-R-5, D-2957).
		$mine   = str_repeat( 'a', 32 );
		$others = str_repeat( 'b', 32 );
		$this->keep( $mine, -2, 0, 'user:5' );
		// A line's file each, in either type (D-2685).
		$this->graphics->files[ $mine . '.print.7.png' ]   = 'print';
		$this->graphics->files[ $mine . '.print.9.jpg' ]   = 'print';
		$this->graphics->files[ $others . '.print.7.png' ] = 'another\'s';
		$privacy->erase( 5 );
		self::assertSame( array( $others . '.print.7.png' ), array_keys( $this->graphics->files ) );
	}

	// Audit #7 (D-2225): the export's archive holds the images themselves, each by its file's name.
	public function test_a_users_images_are_found_for_the_export_and_one_gone_from_the_folder_left_out(): void {
		$privacy = new GraphicPrivacy( $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ), $this->graphics );
		$this->keep( 'a', -2, 0, 'user:5' );
		$this->keep( 'b', -1, 3, 'user:5' );
		$this->keep( 'c', -1, 0, 'user:5' );
		$this->keep( 'd', 0, 0, 'user:6' );
		unset( $this->graphics->files['c.png'] );
		self::assertSame(
			array(
				'a.png' => '/private/a.png',
				'b.png' => '/private/b.png',
			),
			$privacy->files( 5 )
		);
		self::assertSame( array(), $privacy->files( 0 ) );
	}

	public function test_the_eraser_goes_on_past_a_graphic_an_order_holds(): void {
		$privacy = new GraphicPrivacy( $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ), $this->graphics );
		$this->keep( 'a', -2, 3, 'user:5' );
		$this->keep( 'b', -1, 0, 'user:5' );
		self::assertSame(
			array(
				'removed' => 1,
				'kept'    => 1,
				'failed'  => 0,
			),
			$privacy->erase( 5 )
		);
		self::assertSame( array( 'a' ), array_keys( $this->graphics->records ) );
	}

	// Audit UPD-4 (D-2271): a file the host won't delete keeps its record, so the next run, the eraser and the export
	// still find it; the shop is told once an hour, by the type alone; and the read passes over it as over a kept one.
	public function test_a_file_the_host_will_not_delete_keeps_its_record_and_is_said_once_an_hour(): void {
		for ( $i = 0; $i < 199; ++$i ) {
			$this->keep( sprintf( 'g%03d', $i ), -10 * self::DAY + $i, 9 );
		}
		$this->graphics->orders[9] = null;
		$this->keep( 'stuck', -9 * self::DAY );
		$this->keep( 'stuck2', -9 * self::DAY );
		$this->keep( 'later', -8 * self::DAY );
		$this->graphics->undeletable = array( 'stuck.png', 'stuck2.png' );
		self::assertSame( 1, $this->purge->run( 0 ), 'the one past them, on the next page' );
		self::assertArrayHasKey( 'stuck', $this->graphics->records );
		self::assertArrayHasKey( 'stuck.png', $this->graphics->files );
		self::assertArrayNotHasKey( 'later', $this->graphics->records );
		self::assertSame(
			array(
				array(
					'level'   => 'error',
					'message' => 'A shopper\'s graphic was kept: its file could not be deleted.',
					'context' => array( 'type' => 'image/png' ),
				),
			),
			$this->logger->lines,
			'once an hour, however many'
		);
		self::assertSame( array( 'graphic_not_deleted' => true ), $this->logger->keys );
		$this->graphics->undeletable = array();
		self::assertSame( 2, $this->purge->run( 0 ), 'tried again the next day' );
		self::assertSame( array(), array_intersect( array( 'stuck.png', 'stuck2.png' ), array_keys( $this->graphics->files ) ) );
	}

	public function test_the_eraser_counts_a_graphic_whose_file_stays_as_kept_for_that(): void {
		$privacy = new GraphicPrivacy( $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, $this->logger ), $this->graphics );
		$this->keep( 'a', -2, 0, 'user:5' );
		$this->keep( 'b', -1, 0, 'user:5' );
		$this->keep( 'c', -1, 4, 'user:5' );
		$this->graphics->undeletable = array( 'a.png' );
		self::assertSame(
			array(
				'removed' => 1,
				'kept'    => 1,
				'failed'  => 1,
			),
			$privacy->erase( 5 )
		);
		self::assertSame( array( 'a', 'c' ), array_keys( $this->graphics->records ) );
	}

	// Audit UPD-3 (D-2273): a record that can't be read neither ends the run early nor stays for ever. It goes on the same
	// rule as a graphic, from when it was recorded, at once where that can't be read; one an open order holds stays.
	public function test_a_record_that_cant_be_read_goes_on_the_retention_and_never_ends_the_run_early(): void {
		for ( $i = 0; $i < 199; ++$i ) {
			$this->keep( sprintf( 'k%03d', $i ), -10 * self::DAY + $i, 9 );
		}
		$this->graphics->orders[9]  = null;
		$this->graphics->unread[71] = new UnreadGraphic( 71, $this->at( -6 * self::DAY ), 0 );
		$this->graphics->unread[72] = new UnreadGraphic( 72, $this->at( -7 * self::DAY ), 0 );
		$this->graphics->unread[73] = new UnreadGraphic( 73, null, 0 );
		$this->graphics->unread[74] = new UnreadGraphic( 74, $this->at( -400 * self::DAY ), 9 );
		self::assertSame( 199 + 4, count( $this->graphics->records ) + count( $this->graphics->unread ) );
		self::assertSame( 0, $this->purge->run( 0 ), 'no graphic deleted; the records past the first page read all the same' );
		self::assertSame( array( 71, 74 ), array_keys( $this->graphics->unread ), 'one not yet due, and one an open order holds' );
		self::assertSame( array(), $this->queue->distinct );
	}

	// The 1.14.0 rotation's ROT-D-5: a record whose time does not read, as Moment reads one that names no real day, was
	// discarded at once though an order holds its graphic, and the order's print file with it. It stays while the order
	// is there; one whose order is gone, or that no order holds, still goes at once.
	public function test_a_record_whose_time_does_not_read_stays_while_an_order_holds_it(): void {
		$this->graphics->orders[9]  = null;
		$this->graphics->unread[81] = new UnreadGraphic( 81, null, 9 );
		$this->graphics->unread[82] = new UnreadGraphic( 82, null, 404 );
		$this->graphics->unread[83] = new UnreadGraphic( 83, null, 0 );
		$this->purge->run( 0 );
		self::assertSame( array( 81 ), array_keys( $this->graphics->unread ), 'the one order 9 holds; order 404 is gone' );
	}

	public function test_a_page_of_records_that_cant_be_read_reads_on(): void {
		for ( $i = 0; $i < 200; ++$i ) {
			$this->graphics->unread[ $i ] = new UnreadGraphic( $i, $this->at( -10 * self::DAY ), 0 );
		}
		$this->keep( 'due', -8 * self::DAY );
		self::assertSame( 1, $this->purge->run( 0 ), 'the graphic past a page of them' );
		self::assertSame( array(), $this->graphics->unread );
	}

	// Audit UPD-2 (D-2276): a run that fails is said in the log, by its class and code alone, and thrown again so the
	// queue marks it failed.
	public function test_a_run_that_fails_is_logged_and_thrown_again(): void {
		$this->graphics->pageFails = new \RuntimeException( 'the database went away', 7 );
		try {
			$this->purge->run( 0 );
			self::fail( 'The failure was swallowed.' );
		} catch ( \RuntimeException $thrown ) {
			self::assertSame( $this->graphics->pageFails, $thrown );
		}
		self::assertSame(
			array(
				array(
					'level'   => 'error',
					'message' => 'The graphics\' retention failed; the graphics due were not all deleted.',
					'context' => array(
						'class' => 'RuntimeException',
						'code'  => 7,
					),
				),
			),
			$this->logger->lines
		);
	}

	/**
	 * A moment, from the Clock's now.
	 *
	 * @param int $age Seconds from now.
	 */
	private function at( int $age ): DateTimeImmutable {
		return new DateTimeImmutable( '@' . ( $this->clock->timestamp() + $age ) );
	}

	/**
	 * A graphic kept.
	 *
	 * @param list<int> $orders   The orders that hold it, from 1.10.0.
	 * @param int|null  $released Seconds from now it was let go, or null.
	 */
	private function keep( string $token, int $age, int $order = 0, string $owner = 'user:1', array $orders = array(), ?int $released = null ): void {
		$let                                        = null === $released ? null : new DateTimeImmutable( '@' . ( $this->clock->timestamp() + $released ) );
		$graphic                                    = new Graphic( $token, $owner, GraphicType::Png, 10, 10, 5, new DateTimeImmutable( '@' . ( $this->clock->timestamp() + $age ) ), $order, $orders, $let );
		$this->graphics->records[ $graphic->token ] = $graphic;
		$this->graphics->files[ $graphic->fileName() ]  = 'bytes';
	}
}
