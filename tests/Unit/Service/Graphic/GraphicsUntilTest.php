<?php
/**
 * GraphicsUntil and KeptUntil.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\KeptUntil;
use CreativeBranding\SkateboardBuilder\Service\GraphicsUntil;
use CreativeBranding\SkateboardBuilder\Service\GraphicUntil;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use DateTimeZone;
use DateTimeImmutable;

/**
 * The 1.10.0 audit's ALL-D-1 (D-2978): a page of saved builds asks until when each graphic is kept in one read of the
 * shopper's graphics and one of their orders, and each answer is the one `GraphicUntil::of()` gives for that token.
 */
#[CoversClass( GraphicsUntil::class )]
#[CoversClass( KeptUntil::class )]
#[CoversClass( GraphicUntil::class )]
final class GraphicsUntilTest extends TestCase {

	private const MINE    = 'a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1';
	private const HELD    = 'a2a2a2a2a2a2a2a2a2a2a2a2a2a2a2a2';
	private const DONE    = 'a3a3a3a3a3a3a3a3a3a3a3a3a3a3a3a3';
	private const ENDED   = 'a4a4a4a4a4a4a4a4a4a4a4a4a4a4a4a4';
	private const GONE    = 'a5a5a5a5a5a5a5a5a5a5a5a5a5a5a5a5';
	private const ANOTHER = 'a6a6a6a6a6a6a6a6a6a6a6a6a6a6a6a6';

	private InMemoryGraphics $graphics;

	private OwnGraphics $own;

	protected function setUp(): void {
		$this->graphics         = new InMemoryGraphics();
		$this->graphics->asking = GraphicOwner::signedIn( 5 );
		$this->own              = new OwnGraphics( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ) );
		$this->keep( self::MINE );
		$this->keep( self::HELD, array( 7 ) );
		$this->keep( self::DONE, array( 8, 9 ) );
		$this->keep( self::ENDED, array( 10 ) );
		$this->keep( self::ANOTHER, array(), 6 );
		$this->graphics->orders = array(
			7  => null,
			8  => self::at( '2026-12-08 12:00:00' ),
			9  => self::at( '2026-12-09 12:00:00' ),
			10 => null,
		);
		$this->graphics->ended  = array( 10 => self::at( '2026-12-10 12:00:00' ) );
	}

	private static function at( string $when ): DateTimeImmutable {
		return new DateTimeImmutable( $when, new DateTimeZone( 'UTC' ) );
	}

	/**
	 * Keep a graphic uploaded 6 December 2026 at noon UTC.
	 *
	 * @param string    $token  Its token.
	 * @param list<int> $orders The orders that hold it.
	 * @param int       $owner  Whose it is.
	 */
	private function keep( string $token, array $orders = array(), int $owner = 5 ): void {
		$this->graphics->records[ $token ] = new Graphic( $token, GraphicOwner::signedIn( $owner )->key, GraphicType::Png, 2550, 9600, 1000, self::at( '2026-12-06 12:00:00' ), $orders[0] ?? 0, $orders );
	}

	private function each(): GraphicsUntil {
		return new GraphicsUntil( $this->graphics, $this->graphics, $this->own, $this->graphics, $this->graphics );
	}

	public function test_each_token_is_answered_as_one_asked_alone_is(): void {
		$tokens = array( self::MINE, self::HELD, self::DONE, self::ENDED, self::GONE, self::ANOTHER, 'not a token' );
		$alone  = new GraphicUntil( $this->own, $this->graphics, $this->graphics );
		$until  = $this->each()->of( $tokens );
		self::assertSame( $tokens, array_keys( $until ), 'every token asked, in order' );
		foreach ( $tokens as $token ) {
			self::assertEquals( $alone->of( $token ), $until[ $token ], $token );
		}
		self::assertEquals( self::at( '2026-12-13 12:00:00' ), $until[ self::MINE ], 'no order: seven days from its upload' );
		self::assertNull( $until[ self::HELD ], 'an order not completed holds it' );
		self::assertEquals( self::at( '2027-03-09 12:00:00' ), $until[ self::DONE ], 'ninety days from the last order completed' );
		self::assertEquals( self::at( '2026-12-17 12:00:00' ), $until[ self::ENDED ], 'seven days from when its order ended' );
		self::assertFalse( $until[ self::GONE ], 'no record' );
		self::assertFalse( $until[ self::ANOTHER ], 'another shopper\'s' );
		self::assertFalse( $until['not a token'] );
	}

	public function test_the_orders_of_every_graphic_are_read_once_each_order_once(): void {
		$this->keep( self::MINE, array( 8 ) );
		$this->each()->of( array( self::MINE, self::HELD, self::DONE, self::ENDED ) );
		self::assertSame( array( array( 8, 7, 9, 10 ) ), $this->graphics->orderReads, 'one read, order 8 asked once though two graphics name it' );
	}

	public function test_graphics_no_order_holds_read_no_order_and_no_token_reads_nothing(): void {
		self::assertEquals( array( self::MINE => self::at( '2026-12-13 12:00:00' ) ), $this->each()->of( array( self::MINE, self::MINE ) ), 'a token asked twice is answered once' );
		self::assertSame( array(), $this->graphics->orderReads );
		self::assertSame( array(), $this->each()->of( array() ) );
		$nobody                 = new InMemoryGraphics();
		$nobody->asking         = null;
		$nobody->records        = $this->graphics->records;
		$own                    = new OwnGraphics( $nobody, $nobody, $nobody, new GraphicRemoval( $nobody, $nobody, new FakeLogger() ) );
		$until                  = ( new GraphicsUntil( $nobody, $nobody, $own, $nobody, $nobody ) )->of( array( self::MINE ) );
		self::assertSame( array( self::MINE => false ), $until, 'a visitor with no session owns none' );
	}

	public function test_staff_are_answered_for_anothers_graphic_as_one_asked_alone_is(): void {
		$this->graphics->staff = true;
		$until                 = $this->each()->of( array( self::ANOTHER, self::GONE, self::MINE ) );
		self::assertEquals( self::at( '2026-12-13 12:00:00' ), $until[ self::ANOTHER ], 'found by itself, by the one rule for who may see it' );
		self::assertFalse( $until[ self::GONE ], 'one with no record is not looked for' );
		self::assertEquals( self::at( '2026-12-13 12:00:00' ), $until[ self::MINE ] );
	}

	public function test_a_page_of_the_shoppers_own_graphics_asks_for_them_once_and_for_no_other_record(): void {
		$store = $this->createMock( \CreativeBranding\SkateboardBuilder\Port\GraphicStore::class );
		$store->expects( self::once() )->method( 'ofOwner' )->with( 'user:5' )->willReturn( array( $this->graphics->records[ self::MINE ], $this->graphics->records[ self::HELD ] ) );
		$store->expects( self::never() )->method( 'recorded' );
		$store->expects( self::never() )->method( 'find' );
		$own   = new OwnGraphics( $store, $this->graphics, $this->graphics, new GraphicRemoval( $store, $this->graphics, new FakeLogger() ) );
		$until = ( new GraphicsUntil( $store, $this->graphics, $own, $this->graphics, $this->graphics ) )->of( array( self::HELD, 'not a token', self::MINE ) );
		self::assertSame( array( self::HELD, 'not a token', self::MINE ), array_keys( $until ) );
		self::assertNull( $until[ self::HELD ] );
		self::assertFalse( $until['not a token'], 'what is not a token is asked of no record' );
		self::assertEquals( self::at( '2026-12-13 12:00:00' ), $until[ self::MINE ] );
	}

	public function test_what_is_not_a_token_is_answered_each_and_no_session_is_started_to_ask(): void {
		$this->graphics->asking = null;
		self::assertSame(
			array(
				'not a token' => false,
				'nor this'    => false,
				'12'          => false,
			),
			$this->each()->of( array( 'not a token', 'nor this', '12' ) )
		);
		self::assertFalse( $this->each()->of( array( self::MINE ) )[ self::MINE ] );
		self::assertNull( $this->graphics->asking, 'a page that only reads starts no session' );
	}

	public function test_the_shops_own_days_are_read(): void {
		$this->graphics->settings = array( \CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention::UNORDERED_KEY => 10 );
		$until                    = ( new KeptUntil( $this->graphics, $this->graphics ) )->each( array( 'any key' => $this->graphics->records[ self::MINE ] ) );
		self::assertEquals( array( 'any key' => self::at( '2026-12-16 12:00:00' ) ), $until, 'by the key each was given under' );
	}
}
