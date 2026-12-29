<?php
/**
 * ToApproveMigration.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\ToApproveMigration;
use CreativeBranding\SkateboardBuilder\Port\UnreadGraphic;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\MarkedOrders;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * #391 (D-4070): an order placed before 1.14.0 is marked from the graphics' records, a page a run.
 */
final class ToApproveMigrationTest extends TestCase {

	/**
	 * A graphic held by these orders.
	 *
	 * @param string    $token  Its token.
	 * @param int       $order  The first order, or 0.
	 * @param list<int> $orders Every order still going that holds it.
	 */
	private static function graphic( string $token, int $order, array $orders ): Graphic {
		return new Graphic( $token, 'user:1', GraphicType::Png, 1, 1, 1, new DateTimeImmutable( '@' . ( 100 + strlen( $token ) ) ), $order, $orders );
	}

	public function test_each_order_a_record_names_is_marked_once_and_none_unheld(): void {
		$graphics                 = new InMemoryGraphics();
		$graphics->records['a']   = self::graphic( 'a', 7, array( 7, 9 ) );
		$graphics->records['bb']  = self::graphic( 'bb', 9, array( 9 ) );
		$graphics->records['ccc'] = self::graphic( 'ccc', 0, array() );
		$graphics->records['dddd'] = self::graphic( 'dddd', 5, array() );
		$graphics->unread[3]      = new UnreadGraphic( 3, null, 11 );
		$marked                   = new MarkedOrders();
		$migration                = ( new ToApproveMigration( $graphics ) )->withApprove( $marked );
		self::assertSame( 'to_approve_1', $migration->key() );
		$next = $migration->run( Cursor::start() );
		self::assertTrue( $next->done, 'fewer than a page read: done' );
		sort( $marked->marked );
		self::assertSame( array( 5, 7, 9 ), $marked->marked, 'a first order no longer going is read again; an unread record names no order it can be trusted with' );
		self::assertSame( array( array( 0, 50 ) ), $graphics->pageAsks );
	}

	public function test_a_full_page_goes_on_from_where_it_stopped(): void {
		$graphics = new InMemoryGraphics();
		for ( $i = 1; $i <= ToApproveMigration::PAGE + 1; $i++ ) {
			$graphics->records[ str_repeat( 'a', $i ) ] = self::graphic( str_repeat( 'a', $i ), $i, array( $i ) );
		}
		$marked    = new MarkedOrders();
		$migration = ( new ToApproveMigration( $graphics ) )->withApprove( $marked );
		$first     = $migration->run( Cursor::start() );
		self::assertFalse( $first->done );
		self::assertSame( ToApproveMigration::PAGE, $first->position );
		self::assertCount( ToApproveMigration::PAGE, $marked->marked );
		self::assertTrue( $migration->run( $first )->done );
		self::assertSame( array( array( 0, 50 ), array( 50, 50 ) ), $graphics->pageAsks );
		self::assertCount( ToApproveMigration::PAGE + 1, array_unique( $marked->marked ) );
		self::assertSame( 50, ToApproveMigration::PAGE );
	}

	// Built by 1.13.0's container in the update's own request, which binds no writer: the step fails, so the runner
	// tries it again on a later request, and reads nothing it could not mark.
	public function test_built_without_its_writer_the_step_fails_and_reads_nothing(): void {
		$graphics = new InMemoryGraphics();
		$this->expectException( PluginException::class );
		try {
			( new ToApproveMigration( $graphics ) )->run( Cursor::start() );
		} finally {
			self::assertSame( array(), $graphics->pageAsks );
		}
	}
}
