<?php
/**
 * An order's graphics, for the staff who may see them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Port\GraphicStaff;
use CreativeBranding\SkateboardBuilder\Service\GraphicServed;
use CreativeBranding\SkateboardBuilder\Service\OrderGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's SEC-4 (D-2832): a role that edits orders without managing WooCommerce was shown the review box
 * with an image the route refused. Read on an order's behalf, a graphic is found by staff the one rule lets see that
 * order, where one of the order's lines holds it, and by no one else.
 */
#[CoversClass( OrderGraphics::class )]
#[CoversClass( GraphicServed::class )]
final class OrderGraphicsTest extends TestCase {

	private const string TOKEN = '0123456789abcdef0123456789abcdef';

	private InMemoryGraphics $graphics;

	private OrderGraphics $orders;

	/** @var list<int> */
	private array $asked = array();

	protected function setUp(): void {
		$this->graphics = new InMemoryGraphics();
		$graphic        = new Graphic( self::TOKEN, 'user:1', GraphicType::Png, 10, 10, 5, new DateTimeImmutable( '@1800000000' ), 0 );
		$this->graphics->records[ self::TOKEN ]        = $graphic;
		$this->graphics->files[ $graphic->fileName() ] = 'bytes';
		$reviews                                       = new InMemoryGraphicReviews();
		foreach ( array( 11 => self::TOKEN, 12 => self::TOKEN, 13 => str_repeat( 'e', 32 ) ) as $order => $token ) {
			$reviews->orders[ $order ][7] = array(
				'line'   => new GraphicLine( $token, 1, 2, new Placement( 0, 0, 150000, 0 ), 300, 2000, 8000 ),
				'review' => Review::pending(),
				'print'  => '',
			);
		}
		$staff        = new class( $this->asked ) implements GraphicStaff {
			/**
			 * @param list<int> $asked Each order asked about.
			 */
			public function __construct( private array &$asked ) {}

			public function sees( int $order ): bool {
				$this->asked[] = $order;
				return 11 !== $order;
			}
		};
		$this->orders = new OrderGraphics( $this->graphics, $this->graphics, $staff, $reviews );
	}

	public function test_staff_who_may_see_an_order_find_the_graphic_one_of_its_lines_holds(): void {
		self::assertSame( self::TOKEN, $this->orders->find( self::TOKEN, 12 )?->token );
		$served = $this->orders->served( self::TOKEN, 12, false );
		self::assertSame( self::TOKEN, $served['graphic']->token ?? null );
		self::assertSame( array( 5, self::TOKEN . '.png', 'image/png' ), array( $served['size'] ?? null, $served['file'] ?? null, $served['type'] ?? null ) );
		self::assertSame( array( 12, 12 ), $this->asked );
	}

	public function test_no_order_an_order_they_may_not_see_and_one_that_holds_another_graphic_find_nothing(): void {
		self::assertNull( $this->orders->find( self::TOKEN, 0 ), 'no order' );
		self::assertNull( $this->orders->find( self::TOKEN, -12 ) );
		self::assertNull( $this->orders->find( '../' . self::TOKEN, 12 ), 'not a token' );
		self::assertSame( array(), $this->asked, 'and no one is asked' );
		self::assertNull( $this->orders->find( self::TOKEN, 11 ), 'an order they may not see' );
		self::assertNull( $this->orders->served( self::TOKEN, 11, true ) );
		self::assertNull( $this->orders->find( self::TOKEN, 13 ), 'an order they may, that holds another graphic' );
		self::assertNull( $this->orders->find( self::TOKEN, 14 ), 'an order with no graphic' );
		self::assertSame( array( 11, 11, 13, 14 ), $this->asked );
	}

	public function test_a_graphic_whose_record_or_file_is_gone_is_nothing(): void {
		$this->graphics->files = array();
		self::assertNull( $this->orders->served( self::TOKEN, 12, false ), 'no file' );
		$this->graphics->records = array();
		self::assertNull( $this->orders->find( self::TOKEN, 12 ), 'no record' );
		self::assertNull( $this->orders->served( self::TOKEN, 12, false ) );
	}
}
