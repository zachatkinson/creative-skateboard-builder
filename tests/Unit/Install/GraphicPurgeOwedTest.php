<?php
/**
 * The graphics' retention job, owed on activation where a graphic is kept.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Install\GraphicPurgeOwed;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\UnreadGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Audit UPD-1 (D-2274): ActivationTest proves it in wp-env.
 */
final class GraphicPurgeOwedTest extends TestCase {

	private const int NOW = 1_800_000_000;

	public function test_no_graphic_kept_queues_nothing(): void {
		$queue = new FakeQueue();
		( new GraphicPurgeOwed( new InMemoryGraphics(), $queue, new FakeClock( self::NOW ) ) )->ensure();
		self::assertSame( array(), $queue->recurring );
	}

	public function test_a_graphic_kept_queues_the_daily_job_a_day_from_now(): void {
		$graphics                       = new InMemoryGraphics();
		$graphics->records['a']         = new Graphic( 'a', 'user:1', GraphicType::Png, 1, 1, 1, new DateTimeImmutable( '@0' ), 0 );
		$queue                          = new FakeQueue();
		( new GraphicPurgeOwed( $graphics, $queue, new FakeClock( self::NOW ) ) )->ensure();
		self::assertSame( array( GraphicJobs::PURGE => array( self::NOW + 86400, 86400 ) ), $queue->recurring );
		self::assertSame( array( array( 0, 1 ) ), $graphics->pageAsks, 'one record read is enough to know' );
	}

	public function test_a_record_that_cant_be_read_is_one_kept_too(): void {
		$graphics            = new InMemoryGraphics();
		$graphics->unread[3] = new UnreadGraphic( 3, null, 0 );
		$queue               = new FakeQueue();
		( new GraphicPurgeOwed( $graphics, $queue, new FakeClock( self::NOW ) ) )->ensure();
		self::assertArrayHasKey( GraphicJobs::PURGE, $queue->recurring );
	}
}
