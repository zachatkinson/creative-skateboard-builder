<?php
/**
 * GraphicRelease.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Service\GraphicRelease;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeGraphicHolds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The unordered clock from an order's end and from a refusal (D-2448, D-2496, D-2507): a cancelled, failed or refunded
 * order lets go every graphic its lines carry, at the change; an order that comes back from one of those holds again
 * each one staff have not refused; a refused line lets its graphic go unless another line of the order still carries
 * it.
 */
final class GraphicReleaseTest extends TestCase {

	private const int ORDER = 40;

	private const string A = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	private const string B = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

	private InMemoryGraphicReviews $reviews;

	private FakeGraphicHolds $holds;

	private FakeClock $clock;

	private GraphicRelease $release;

	protected function setUp(): void {
		$this->reviews = new InMemoryGraphicReviews();
		$this->holds   = new FakeGraphicHolds();
		$this->clock   = new FakeClock();
		$this->release = new GraphicRelease( $this->reviews, $this->holds, $this->clock );
		$this->line( 7, self::A, Review::pending() );
		$this->line( 8, self::B, Review::pending() );
		$this->line( 9, self::A, Review::pending() );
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

	#[DataProvider( 'ends' )]
	public function test_an_order_that_ends_lets_each_of_its_graphics_go_once_at_the_change( string $to ): void {
		$this->release->changed( self::ORDER, 'processing', $to );
		$now = $this->clock->timestamp();
		self::assertSame(
			array(
				array( 'release', self::A, self::ORDER, $now ),
				array( 'release', self::B, self::ORDER, $now ),
			),
			$this->holds->calls
		);
	}

	public function test_an_order_that_comes_back_holds_again_each_graphic_staff_have_not_refused(): void {
		$this->line( 8, self::B, self::refused() );
		$this->release->changed( self::ORDER, 'failed', 'processing' );
		self::assertSame( array( array( 'hold', self::A, self::ORDER ) ), $this->holds->calls );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function others(): array {
		return array(
			'paid'                       => array( 'pending', 'processing' ),
			'completed'                  => array( 'processing', 'completed' ),
			'on hold'                    => array( 'pending', 'on-hold' ),
			'from one end to another'    => array( 'failed', 'cancelled' ),
			'refunded once cancelled'    => array( 'cancelled', 'refunded' ),
			'a status of another plugin' => array( 'processing', 'shipped' ),
		);
	}

	#[DataProvider( 'others' )]
	public function test_any_other_change_neither_holds_nor_lets_go( string $from, string $to ): void {
		$this->release->changed( self::ORDER, $from, $to );
		self::assertSame( array(), $this->holds->calls );
	}

	public function test_a_refused_line_lets_its_graphic_go_unless_another_line_still_carries_it(): void {
		$this->line( 8, self::B, self::refused() );
		$this->release->refused( self::ORDER, 8 );
		self::assertSame( array( array( 'release', self::B, self::ORDER, $this->clock->timestamp() ) ), $this->holds->calls );
		$this->holds->calls = array();
		$this->line( 7, self::A, self::refused() );
		$this->release->refused( self::ORDER, 7 );
		self::assertSame( array(), $this->holds->calls, 'line 9 carries it still' );
		$this->line( 9, self::A, self::refused() );
		$this->release->refused( self::ORDER, 9 );
		self::assertSame( array( array( 'release', self::A, self::ORDER, $this->clock->timestamp() ) ), $this->holds->calls, 'the last line refused' );
	}

	public function test_a_line_the_order_has_not_is_nothing_to_let_go(): void {
		$this->release->refused( self::ORDER, 99 );
		$this->release->refused( 41, 7 );
		self::assertSame( array(), $this->holds->calls );
	}

	private function line( int $item, string $token, Review $review ): void {
		$line = GraphicLine::read(
			array(
				'token'  => $token,
				'kit'    => 1,
				'deck'   => 2,
				'at'     => '0,0,215900,0',
				'dpi'    => 300,
				'width'  => 215900,
				'length' => 812800,
			)
		);
		self::assertNotNull( $line );
		$this->reviews->orders[ self::ORDER ][ $item ] = array(
			'line'   => $line,
			'review' => $review,
			'print'  => '',
		);
	}

	private static function refused(): Review {
		$refused = Review::pending()->refuse( 'It is too soft.', 3, new \DateTimeImmutable( '@1800000000' ) );
		self::assertNotNull( $refused );
		return $refused;
	}
}
