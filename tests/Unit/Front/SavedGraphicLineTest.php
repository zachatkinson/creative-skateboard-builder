<?php
/**
 * SavedGraphicLine and GraphicUntil.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Front\SavedGraphicLine;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUntil;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Words\KeptWords;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #299 (D-2738): a saved build says until when the shop keeps its graphic, by the purge's own rule, in the shop's date
 * format; that it is gone once it is; and, while an order not completed holds it, only that it has one.
 */
#[CoversClass( SavedGraphicLine::class )]
#[CoversClass( GraphicUntil::class )]
#[CoversClass( KeptWords::class )]
final class SavedGraphicLineTest extends TestCase {

	private const TOKEN = 'abababababababababababababababab';

	private InMemoryGraphics $graphics;

	private SavedGraphicLine $line;

	protected function setUp(): void {
		$GLOBALS['cbuild_test_options']['date_format'] = 'j F Y';
		$this->graphics                                = new InMemoryGraphics();
		$this->graphics->asking                        = GraphicOwner::signedIn( 5 );
		$this->line                                    = new SavedGraphicLine( new GraphicUntil( new OwnGraphics( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ) ), $this->graphics, $this->graphics ) );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_options']['date_format'] );
	}

	/**
	 * Keep a graphic of the shopper's, uploaded 6 December 2026 at noon UTC.
	 *
	 * @param list<int> $orders The orders that hold it.
	 * @param int       $owner  Whose it is.
	 */
	private function kept( array $orders = array(), int $owner = 5 ): void {
		$this->graphics->records[ self::TOKEN ] = new Graphic( self::TOKEN, GraphicOwner::signedIn( $owner )->key, GraphicType::Png, 2550, 9600, 1000, new DateTimeImmutable( '2026-12-06 12:00:00', new DateTimeZone( 'UTC' ) ), $orders[0] ?? 0, $orders );
	}

	// ALL-D-1 (D-2978): a page's graphics are read by the page's reader where the line was given one, and one at a
	// time, every one, where it was not.
	public function test_a_pages_tokens_are_each_answered_by_the_pages_reader_where_there_is_one(): void {
		$this->kept();
		$other = 'cdcdcdcdcdcdcdcdcdcdcdcdcdcdcdcd';
		$day   = new DateTimeImmutable( '2026-12-13 12:00:00', new DateTimeZone( 'UTC' ) );
		self::assertEquals(
			array(
				self::TOKEN => $day,
				$other      => false,
			),
			$this->line->read( array( self::TOKEN, $other ) ),
			'with no reader for the page, each is asked alone'
		);

		// A reader over another shop's records answers differently, so whose answer it is shows.
		$page         = new InMemoryGraphics();
		$page->asking = GraphicOwner::signedIn( 5 );
		$own          = new OwnGraphics( $page, $page, $page, new GraphicRemoval( $page, $page, new FakeLogger() ) );
		$line         = new SavedGraphicLine( new GraphicUntil( new OwnGraphics( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ) ), $this->graphics, $this->graphics ), new \CreativeBranding\SkateboardBuilder\Service\GraphicsUntil( $page, $page, $own, $page, $page ) );
		self::assertSame(
			array(
				self::TOKEN => false,
				$other      => false,
			),
			$line->read( array( self::TOKEN, $other ) ),
			'the page\'s reader, which keeps neither'
		);
		self::assertSame( 'Your graphic is kept until 13 December 2026 unless you order this build.', $line->row( new SavedArt( self::TOKEN, '0,0,150000,0' ) ), 'one line alone is still asked alone' );
	}

	public function test_an_unordered_graphic_is_kept_the_shops_days_from_its_upload(): void {
		$this->kept();
		$art = new SavedArt( self::TOKEN, '0,0,150000,0' );
		self::assertSame( 'Your graphic is kept until 13 December 2026 unless you order this build.', $this->line->row( $art ) );
		self::assertSame( $this->line->row( $art ), $this->line->saving( $art ) );
		$this->graphics->settings = array( \CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention::UNORDERED_KEY => 10 );
		self::assertSame( 'Your graphic is kept until 16 December 2026 unless you order this build.', $this->line->saving( $art ), 'the shop\'s own days' );
	}

	public function test_while_an_order_holds_it_no_day_is_said_and_one_completed_counts_from_then(): void {
		$this->kept( array( 7 ) );
		$art                    = new SavedArt( self::TOKEN, '0,0,150000,0' );
		$this->graphics->orders = array( 7 => null );
		self::assertSame( 'With your own graphic', $this->line->row( $art ), 'an order not completed holds it' );
		self::assertSame( '', $this->line->saving( $art ) );
		$this->graphics->orders = array( 7 => new DateTimeImmutable( '2026-12-08 12:00:00', new DateTimeZone( 'UTC' ) ) );
		self::assertSame( 'Your graphic is kept until 8 March 2027 unless you order this build.', $this->line->row( $art ), '90 days from the order\'s completion' );
		self::assertSame( array( array( 7 ), array( 7 ), array( 7 ) ), $this->graphics->orderReads );
	}

	// The release audit's P-2 (D-2837): an order that ended with the plugin not hearing it lets its graphic go from its
	// last change in the purge's reading, and the saved build said no day at all, as if the order still held it.
	public function test_an_order_that_ended_unseen_gives_the_day_the_purge_deletes_it_on(): void {
		$this->kept( array( 7 ) );
		$art                      = new SavedArt( self::TOKEN, '0,0,150000,0' );
		$this->graphics->orders   = array( 7 => null );
		$this->graphics->ended[7] = new DateTimeImmutable( '2026-12-08 12:00:00', new DateTimeZone( 'UTC' ) );
		self::assertSame( 'Your graphic is kept until 15 December 2026 unless you order this build.', $this->line->row( $art ), 'the unordered days from the order\'s last change' );
	}

	public function test_a_graphic_gone_or_another_shoppers_is_said_gone_and_saving_without_one_says_nothing(): void {
		$art = new SavedArt( self::TOKEN, '0,0,150000,0' );
		self::assertSame( 'The shop no longer keeps this build\'s graphic. Open the build to upload it again.', $this->line->row( $art ) );
		self::assertSame( '', $this->line->saving( $art ) );
		$this->kept( array(), 6 );
		self::assertSame( KeptWords::gone(), $this->line->row( $art ), 'another shopper\'s' );
		self::assertSame( '', $this->line->saving( null ) );
		self::assertSame( array(), $this->graphics->orderReads, 'no order asked for one with none' );
	}
}
