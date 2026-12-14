<?php
/**
 * The graphics on the orders placed with an email address, as WordPress's export lists them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Privacy;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Port\BilledOrders;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Privacy\BilledGraphicAnswers;
use CreativeBranding\SkateboardBuilder\Privacy\GraphicPrivacyAnswers;
use CreativeBranding\SkateboardBuilder\Service\BilledGraphics;
use CreativeBranding\SkateboardBuilder\Service\GraphicPrivacy;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's SEC-6 (D-2834): the exporter found graphics by account alone, so one a guest ordered, kept for
 * 90 days by default, was in no export. It is found through its order, by the billing email.
 */
final class BilledGraphicsTest extends TestCase {

	private const string GUEST = 'cccccccccccccccccccccccccccccccc';

	private const string OWN = 'dddddddddddddddddddddddddddddddd';

	private InMemoryGraphics $graphics;

	private InMemoryGraphicReviews $reviews;

	/**
	 * Each address's orders, and each page asked for.
	 *
	 * @var BilledOrders&object{orders: array<string, list<int>>, asked: list<array{string, int, int}>}
	 */
	private BilledOrders $orders;

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
		$this->reviews  = new InMemoryGraphicReviews();
		$this->orders   = new class() implements BilledOrders {

			/**
			 * Each address's orders.
			 *
			 * @var array<string, list<int>>
			 */
			public array $orders = array();

			/**
			 * Each page asked for.
			 *
			 * @var list<array{string, int, int}>
			 */
			public array $asked = array();

			public function billedTo( string $email, int $page, int $size ): array {
				$this->asked[] = array( $email, $page, $size );
				return array_slice( $this->orders[ $email ] ?? array(), ( $page - 1 ) * $size, $size );
			}
		};
	}

	public function test_a_guests_ordered_graphic_is_exported_through_its_order_by_the_billing_email(): void {
		$this->keep( self::GUEST, GraphicOwner::session( 'theirs' )->key );
		$this->line( 31, 1, self::GUEST );
		$this->orders->orders['shopper+1@example.com'] = array( 31 );
		$answer                                        = BilledGraphicAnswers::with( GraphicPrivacyAnswers::exported( $this->privacy( ... ), null, 1 ), $this->billed(), 'shopper+1@example.com', 0, 1 );
		self::assertTrue( $answer['done'] );
		self::assertCount( 1, $answer['data'], 'the guest\'s graphic, which no account owns' );
		$item = $answer['data'][0];
		self::assertSame( 'cbuild-graphics', $item['group_id'] );
		self::assertSame( 'cbuild-graphic-' . self::GUEST . '-order-31', $item['item_id'] );
		self::assertSame( KeptGraphics::pngFacts( self::GUEST . '.png' ), KeptGraphics::facts( $item ) );
		self::assertSame(
			array(
				'name'  => 'Order',
				'value' => '31',
			),
			$item['data'][5]
		);
		self::assertSame( array( self::GUEST . '.png' => '/private/' . self::GUEST . '.png' ), $this->billed()->files( 'shopper+1@example.com', 0 ), 'and its image goes in the archive' );
		self::assertSame( array(), $this->billed()->page( 'shopper+2@example.com', 0, 1 )['found'], 'another address finds none' );
	}

	public function test_the_accounts_own_graphic_is_listed_once_and_one_on_two_orders_with_each(): void {
		$this->keep( self::OWN, GraphicOwner::signedIn( 5 )->key );
		$this->keep( self::GUEST, GraphicOwner::session( 'theirs' )->key );
		$this->line( 31, 1, self::OWN );
		$this->line( 31, 2, self::GUEST );
		$this->line( 31, 3, self::GUEST );
		$this->line( 32, 4, self::GUEST );
		$this->line( 33, 5, 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee' );
		$this->orders->orders['shopper+1@example.com'] = array( 31, 32, 33 );
		$answer                                        = BilledGraphicAnswers::with( GraphicPrivacyAnswers::exported( $this->privacy( ... ), 5, 1 ), $this->billed(), 'shopper+1@example.com', 5, 1 );
		self::assertSame(
			array( 'cbuild-graphic-' . self::OWN, 'cbuild-graphic-' . self::GUEST . '-order-31', 'cbuild-graphic-' . self::GUEST . '-order-32' ),
			array_column( $answer['data'], 'item_id' ),
			'the account\'s own by its own list alone; two lines of one order once; a graphic already deleted not at all'
		);
		self::assertCount( 5, $answer['data'][0]['data'], 'the account\'s own names no order' );
		unset( $this->graphics->files[ self::GUEST . '.png' ] );
		$missing = BilledGraphicAnswers::with( GraphicPrivacyAnswers::exported( $this->privacy( ... ), null, 1 ), $this->billed(), 'shopper+1@example.com', 0, 1 );
		self::assertSame( 'Missing from the site, so it is not in this export', $missing['data'][1]['data'][0]['value'] );
		self::assertSame( array( self::OWN . '.png' => '/private/' . self::OWN . '.png' ), $this->billed()->files( 'shopper+1@example.com', 0 ), 'a file that is gone is not put in the archive' );
	}

	public function test_an_address_with_no_account_leaves_none_out_and_the_archive_takes_every_file(): void {
		$other = 'dddddddddddddddddddddddddddddddd';
		$this->keep( self::GUEST, GraphicOwner::signedIn( 0 )->key );
		$this->keep( $other, GraphicOwner::session( 'theirs' )->key );
		$this->line( 31, 1, self::GUEST );
		$this->line( 31, 2, $other );
		$this->orders->orders['shopper+1@example.com'] = array( 31 );
		self::assertCount( 2, $this->billed()->page( 'shopper+1@example.com', 0, 1 )['found'], 'user 0 is no account, so no owner is left out' );
		self::assertSame(
			array(
				self::GUEST . '.png' => '/private/' . self::GUEST . '.png',
				$other . '.png'      => '/private/' . $other . '.png',
			),
			$this->billed()->files( 'shopper+1@example.com', 0 )
		);
	}

	public function test_the_orders_are_read_a_page_at_a_time_until_a_page_is_short(): void {
		$this->keep( self::GUEST, GraphicOwner::session( 'theirs' )->key );
		$this->orders->orders['shopper+1@example.com'] = range( 1, BilledGraphics::PAGE + 1 );
		$this->line( BilledGraphics::PAGE + 1, 1, self::GUEST );
		$first = BilledGraphicAnswers::with( GraphicPrivacyAnswers::exported( $this->privacy( ... ), null, 1 ), $this->billed(), 'shopper+1@example.com', 0, 1 );
		self::assertFalse( $first['done'], 'a full page: another is asked for' );
		self::assertSame( array(), $first['data'] );
		$second = BilledGraphicAnswers::with( GraphicPrivacyAnswers::exported( $this->privacy( ... ), null, 2 ), $this->billed(), 'shopper+1@example.com', 0, 2 );
		self::assertTrue( $second['done'] );
		self::assertCount( 1, $second['data'] );
		$this->orders->asked = array();
		self::assertCount( 1, $this->billed()->files( 'shopper+1@example.com', 0 ) );
		self::assertSame( array( array( 'shopper+1@example.com', 1, BilledGraphics::PAGE ), array( 'shopper+1@example.com', 2, BilledGraphics::PAGE ) ), $this->orders->asked );
		$this->orders->orders['shopper+1@example.com'] = range( 1, BilledGraphics::PAGE * ( BilledGraphics::PAGES + 1 ) );
		$this->orders->asked                           = array();
		$this->billed()->files( 'shopper+1@example.com', 0 );
		self::assertCount( BilledGraphics::PAGES, $this->orders->asked, 'the archive reads 1,000 orders at most' );
		self::assertTrue( BilledGraphicAnswers::with( GraphicPrivacyAnswers::exported( $this->privacy( ... ), null, 0 ), $this->billed(), 'nobody@example.com', 0, 0 )['done'], 'a page below 1 is the first' );
		self::assertSame( array( 'nobody@example.com', 1, BilledGraphics::PAGE ), end( $this->orders->asked ) );
	}

	// The 1.11.0 audit's ALL-C-16 (D-3339): a graphic the asking account owns, on two lines of one order, was found
	// again on each, as it was marked seen only when listed.
	public function test_a_graphic_on_two_lines_of_an_order_is_found_once_whoever_owns_it(): void {
		$this->keep( self::OWN, GraphicOwner::signedIn( 5 )->key );
		$this->line( 31, 1, self::OWN );
		$this->line( 31, 2, self::OWN );
		$this->line( 31, 3, 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee' );
		$this->line( 31, 4, 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee' );
		$this->orders->orders['shopper+1@example.com'] = array( 31 );
		self::assertSame( array(), $this->billed()->page( 'shopper+1@example.com', 5, 1 )['found'] );
		self::assertSame( array( self::OWN, 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee' ), $this->graphics->finds, 'the account\'s own and one already deleted, each once' );
	}

	// The 1.11.0 audit's ALL-C-17 (D-3339): the archive stops at 1,000 orders (D-2834), and said nothing there. It says
	// so once, with the pages read, so a shop asked why an export is short can see why.
	public function test_the_archive_says_once_where_it_stops_at_its_most_pages(): void {
		$logger                                        = new FakeLogger();
		$plain                                         = $this->billed();
		$billed                                        = $plain->withLogger( $logger );
		$this->orders->orders['shopper+1@example.com'] = range( 1, BilledGraphics::PAGE * BilledGraphics::PAGES );
		$billed->files( 'shopper+1@example.com', 0 );
		self::assertSame( array(), $logger->lines, 'exactly 1,000 orders: the last page is full, but the archive is whole' );
		$this->orders->orders['shopper+1@example.com'] = range( 1, BilledGraphics::PAGE * BilledGraphics::PAGES + 1 );
		$billed->files( 'shopper+1@example.com', 0 );
		self::assertCount( 1, $logger->lines );
		self::assertSame( Logger::WARNING, $logger->lines[0]['level'] );
		self::assertSame( array( 'orders' => BilledGraphics::PAGE * BilledGraphics::PAGES ), $logger->lines[0]['context'], 'the orders read, and no address' );
		$plain->files( 'shopper+1@example.com', 0 );
		self::assertCount( 1, $logger->lines, 'the graphics given no logger say nothing, as 1.10.0\'s did' );
	}

	private function billed(): BilledGraphics {
		return new BilledGraphics( $this->orders, $this->reviews, $this->graphics, $this->graphics );
	}

	private function privacy(): GraphicPrivacy {
		return new GraphicPrivacy( $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ), $this->graphics );
	}

	private function keep( string $token, string $owner ): void {
		$graphic                                       = new Graphic( $token, $owner, GraphicType::Png, 2700, 9900, 2048, new DateTimeImmutable( '@1800000000' ), 31, array( 31 ) );
		$this->graphics->records[ $graphic->token ]    = $graphic;
		$this->graphics->files[ $graphic->fileName() ] = 'bytes';
	}

	private function line( int $order, int $item, string $token ): void {
		$this->reviews->orders[ $order ][ $item ] = array(
			'line'   => new GraphicLine( $token, 7, 101, new Placement( 0, 0, 215900, 0 ), 300, 215900, 812800 ),
			'review' => Review::pending(),
			'print'  => '',
		);
	}
}
