<?php
/**
 * Whether a shopper's graphic may come, apart from keeping it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryTally;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use PHPUnit\Framework\TestCase;
use CreativeBranding\SkateboardBuilder\Service\UploadRate;
use CreativeBranding\SkateboardBuilder\Service\UploadAdmission;
use CreativeBranding\SkateboardBuilder\Service\PurgeDaily;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\DiskSpace;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;

/**
 * The release audit's ALL-C-3 (D-2980): `GraphicUploads` held two jobs, the checks that refuse and write nothing and
 * the keeping. The first is `UploadAdmission`, asked here alone: nothing is encoded, recorded or removed by it.
 * `GraphicUploadsTest`, unchanged, holds the two together.
 */
final class UploadAdmissionTest extends TestCase {

	private const KIT = 7;

	private InMemoryGraphics $graphics;

	private FakeClock $clock;

	private FakeQueue $queue;

	private InMemoryTally $tally;

	private FakeLogger $logger;

	private UploadAdmission $admission;

	protected function setUp(): void {
		$this->graphics  = new InMemoryGraphics();
		$this->clock     = new FakeClock();
		$this->queue     = new FakeQueue();
		$this->tally     = new InMemoryTally();
		$this->logger    = new FakeLogger();
		$this->admission = new UploadAdmission( $this->graphics, new UploadRate( $this->tally, $this->clock ), $this->graphics, $this->graphics, $this->graphics, $this->graphics, $this->logger, $this->queue, $this->clock );
	}

	private function refused( \Closure $asked ): UploadRefusal {
		try {
			$asked();
		} catch ( GraphicRefused $refused ) {
			return $refused->reason;
		}
		self::fail( 'It was let in.' );
	}

	private function kept( int $owner ): void {
		// Counted, not random (the 1.11.0 release audit's ALL-K5-18): the same run names the same files.
		$token                             = sprintf( '%032x', count( $this->graphics->records ) + 1 );
		$this->graphics->records[ $token ] = new Graphic( $token, 'user:' . $owner, GraphicType::Png, 1, 1, 1, $this->clock->now(), 0 );
	}

	public function test_a_sender_is_who_owns_it_the_type_it_is_and_the_shops_limits_and_nothing_is_written(): void {
		$this->graphics->asking = GraphicOwner::signedIn( 3 );
		[ $owner, $type, $limits ] = $this->admission->sender( '/tmp/a', 10, self::KIT, 'who' );
		self::assertSame( 'user:3', $owner->key );
		self::assertSame( GraphicType::Png, $type );
		self::assertSame( $this->graphics->limits()->count, $limits->count );
		self::assertSame( array(), $this->graphics->encoded );
		self::assertSame( array(), $this->graphics->records );
		self::assertSame( array(), $this->queue->recurring, 'the retention is the keeping\'s to queue' );
		self::assertCount( 1, $this->tally->counts, 'counted against the address' );
	}

	public function test_each_check_refuses_in_its_order(): void {
		$this->graphics->asking = null;
		self::assertSame( UploadRefusal::Off, $this->refused( fn() => $this->admission->sender( '/tmp/a', 10, 8, 'who' ) ) );
		self::assertSame( array(), $this->tally->counts, 'a kit that offers none is not counted' );
		self::assertNull( $this->graphics->asking, 'nor given a session' );

		$this->graphics->settings = array( 'graphic_hourly' => 1 );
		$this->admission->sender( '/tmp/a', 10, self::KIT, 'who' );
		$this->graphics->asking = null;
		self::assertSame( UploadRefusal::Hourly, $this->refused( fn() => $this->admission->sender( '/tmp/a', 10, self::KIT, 'who' ) ) );
		self::assertNull( $this->graphics->asking, 'counted before a session is started' );

		$this->graphics->startable = false;
		self::assertSame( UploadRefusal::NoSession, $this->refused( fn() => $this->admission->sender( '/tmp/a', 10, self::KIT, 'another' ) ) );

		$this->graphics->startable   = true;
		$this->graphics->headerReads = 0;
		self::assertSame( UploadRefusal::Missing, $this->refused( fn() => $this->admission->sender( '', 0, self::KIT, 'a third' ) ) );
		self::assertSame( 0, $this->graphics->headerReads, 'no header is read where no file came' );
	}

	public function test_a_full_site_has_room_only_for_a_graphic_that_replaces_one_and_its_job_is_queued(): void {
		$this->graphics->settings = array( 'graphic_site_count' => 10 );
		$limits                   = $this->graphics->limits();
		for ( $i = 1; $i < 10; ++$i ) {
			$this->kept( $i );
		}
		$this->admission->room( $limits, false );
		self::assertSame( array(), $this->logger->lines );
		self::assertNull( $this->admission->past( $limits ) );
		$this->kept( 10 );
		self::assertNull( $this->admission->past( $limits ), 'at the count is not past it' );
		$this->admission->room( $limits, true );
		self::assertSame( array(), $this->queue->recurring, 'one that replaces the shopper\'s own takes no room' );

		self::assertSame( UploadRefusal::SiteFull, $this->refused( fn() => $this->admission->room( $limits, false ) ) );
		self::assertSame( array( GraphicJobs::PURGE => array( $this->clock->timestamp() + GraphicJobs::EVERY, GraphicJobs::EVERY ) ), $this->queue->recurring, 'UPD-1, D-2274' );
		self::assertSame(
			array(
				'held'  => 10,
				'limit' => 10,
			),
			$this->logger->lines[0]['context']
		);
		self::assertSame( Logger::ERROR, $this->logger->lines[0]['level'] );
		self::assertTrue( $this->logger->keys['graphic_site_full'] ?? false, 'once an hour' );

		$this->kept( 11 );
		self::assertSame( 11, $this->admission->past( $limits ), 'uploads that passed together' );
		self::assertSame( UploadRefusal::SiteFull, $this->refused( fn() => $this->admission->full( 11, $limits ) ) );
		self::assertCount( 1, $this->logger->lines, 'said once in the hour' );
	}

	public function test_the_disk_is_asked_only_where_it_is_given_and_after_the_site(): void {
		$limits = $this->graphics->limits();
		$full   = new class() implements DiskSpace {

			public int $asked = 0;

			public function free(): ?int {
				++$this->asked;
				return 1;
			}
		};
		$this->admission->room( $limits, false );
		$checked = $this->admission->withSpace( $full );
		self::assertNotSame( $this->admission, $checked );
		try {
			$checked->room( $limits, true );
			self::fail( 'It was let in.' );
		} catch ( SpaceRefused ) {
			self::assertTrue( $this->logger->keys['graphic_no_space'] ?? false, 'the shop is told once an hour (D-2493)' );
			self::assertSame( Logger::ERROR, $this->logger->lines[0]['level'] );
		}
		$this->admission->room( $limits, false );
		self::assertSame( 1, $full->asked, 'the copy without it asks nothing' );

		$this->graphics->settings = array( 'graphic_site_count' => 10 );
		for ( $i = 1; $i <= 10; ++$i ) {
			$this->kept( $i );
		}
		self::assertSame( UploadRefusal::SiteFull, $this->refused( fn() => $checked->room( $this->graphics->limits(), false ) ) );
		self::assertSame( 1, $full->asked, 'a full site is refused before the disk is read' );
	}

	public function test_the_retentions_job_is_queued_daily_from_a_day_on_and_once(): void {
		PurgeDaily::queue( $this->queue, $this->clock );
		$this->clock->advance( 60 );
		PurgeDaily::queue( $this->queue, $this->clock );
		self::assertSame( array( GraphicJobs::PURGE => array( $this->clock->timestamp() - 60 + 86400, 86400 ) ), $this->queue->recurring );
	}
}
