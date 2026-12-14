<?php
/**
 * The print files approved lines are owed are queued again on activation.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Install\PrintFilesOwed;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\PrintsOwed;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's UPD-3 (D-2835): deactivation cancels the print job, and nothing queued it again, so an approved
 * line stayed with no file. Activation queues a walk that queues it for each approved line with none.
 */
final class PrintsOwedTest extends TestCase {

	private InMemoryGraphics $graphics;

	private InMemoryGraphicReviews $reviews;

	private FakeQueue $queue;

	private PrintsOwed $owed;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
		$this->reviews  = new InMemoryGraphicReviews();
		$this->queue    = new FakeQueue();
		$this->owed     = new PrintsOwed( $this->graphics, $this->reviews, $this->queue, $this->reviews );
	}

	public function test_activation_queues_the_walk_only_where_a_graphic_is_kept(): void {
		( new PrintFilesOwed( $this->graphics, $this->queue ) )->ensure();
		self::assertSame( array(), $this->queue->distinct, 'a site that never took a graphic gets no job' );
		self::assertSame( array( array( 0, 1 ) ), $this->graphics->pageAsks, 'one record is enough to know' );
		$this->keep( 'a', 31 );
		( new PrintFilesOwed( $this->graphics, $this->queue ) )->ensure();
		( new PrintFilesOwed( $this->graphics, $this->queue ) )->ensure();
		self::assertSame( array( array( PrintsOwed::JOB, array( 'from' => 0 ) ) ), $this->queue->distinct, 'once' );
	}

	public function test_each_approved_line_with_no_print_file_gets_its_job_again(): void {
		$approved = Review::pending()->approve( 2, new DateTimeImmutable( '2026-12-06', new DateTimeZone( 'UTC' ) ) );
		self::assertNotNull( $approved );
		$this->keep( 'a', 31, 32 );
		$this->keep( 'b', 33 );
		$this->keep( 'c', 0 );
		$this->line( 31, 1, 'a', $approved, '' );
		$this->line( 31, 2, 'a', $approved, 'a.print.2.png' );
		$this->line( 31, 3, 'a', Review::pending(), '' );
		$this->line( 31, 4, 'b', $approved, '' );
		$this->line( 32, 5, 'a', $approved, '' );
		$this->line( 33, 6, 'b', $approved, '' );
		self::assertSame( 3, $this->owed->run( -4 ) );
		self::assertSame(
			array(
				array( GraphicApproval::PRINT_JOB, array( 'order' => 31, 'item' => 1 ) ),
				array( GraphicApproval::PRINT_JOB, array( 'order' => 32, 'item' => 5 ) ),
				array( GraphicApproval::PRINT_JOB, array( 'order' => 33, 'item' => 6 ) ),
			),
			$this->queue->distinct,
			'not a line with its file, one not approved, or another graphic\'s line the order no longer holds it by'
		);
		self::assertSame( GraphicLineKeys::OWED, PrintsOwed::JOB, 'the name the queue files it by is the job\'s' );
		self::assertSame( GraphicLineKeys::JOB, GraphicApproval::PRINT_JOB );
		$this->queue->distinct = array();
		$this->reviews->ended  = true;
		self::assertSame( 0, $this->owed->run( 0 ), 'an order that ended prints nothing' );
		self::assertSame( array(), $this->queue->distinct );
	}

	public function test_a_site_with_more_graphics_than_a_run_reads_goes_on_in_another_job(): void {
		$most = GraphicJobs::BATCH * GraphicJobs::PAGES;
		for ( $i = 0; $i < $most + 1; ++$i ) {
			$this->keep( sprintf( '%032x', $i ), 0 );
		}
		self::assertSame( 0, $this->owed->run( 0 ) );
		self::assertSame( array( array( PrintsOwed::JOB, array( 'from' => $most ) ) ), $this->queue->distinct );
		$this->queue->distinct = array();
		self::assertSame( 0, $this->owed->run( $most ) );
		self::assertSame( array(), $this->queue->distinct, 'the last page is short, so the walk ends' );
	}

	// The 1.11.0 audit's ALL-C-18: an order holding three graphics was read three times, once for each. A page's
	// graphics are gathered by order, and each order read once.
	public function test_each_order_a_page_holds_is_read_once_however_many_graphics_it_holds(): void {
		$approved = Review::pending()->approve( 2, new DateTimeImmutable( '2026-12-06', new DateTimeZone( 'UTC' ) ) );
		self::assertNotNull( $approved );
		foreach ( array( 'a', 'b', 'c' ) as $at => $token ) {
			$this->keep( $token, 31, 32 );
			$this->line( 31, $at + 1, $token, $approved, '' );
		}
		self::assertSame( 3, $this->owed->run( 0 ) );
		self::assertSame( array( 31, 32 ), $this->reviews->read );
	}

	private function keep( string $token, int ...$orders ): void {
		$held                             = array_values( array_filter( $orders ) );
		$this->graphics->records[ $token ] = KeptGraphics::png( $token, 'user:5', 2700, 9900, 2048, $held );
	}

	private function line( int $order, int $item, string $token, Review $review, string $print ): void {
		$this->reviews->orders[ $order ][ $item ] = KeptGraphics::line( $token, 7, 101, 215900, 812800, $review, $print );
	}
}
