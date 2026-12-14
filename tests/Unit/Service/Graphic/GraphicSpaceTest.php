<?php
/**
 * A graphic refused for the disk's free space.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\UploadRate;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeDiskSpace;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryTally;
use PHPUnit\Framework\TestCase;

/**
 * D-2493: before a graphic is written, the disk must keep the shop's margin free after the most its files may take,
 * the shop's byte limit (D-2298); under it the upload is refused with its own code, nothing is written and the shop is
 * told once an hour. Where the free space can't be read, or the service is built as 1.9.0's container built it, nothing is refused
 * (D-2547).
 */
final class GraphicSpaceTest extends TestCase {

	private const KIT = 7;

	private const MIB = 1048576;

	private InMemoryGraphics $graphics;

	private FakeLogger $logger;

	protected function setUp(): void {
		$this->graphics           = new InMemoryGraphics();
		$this->graphics->settings = array( 'graphic_space_margin' => 100 );
		$this->logger             = new FakeLogger();
	}

	private function uploads( ?FakeDiskSpace $space ): GraphicUploads {
		$uploads = new GraphicUploads( $this->graphics, $this->graphics, $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ), new FakeClock(), new FakeQueue(), $this->graphics, new UploadRate( new InMemoryTally(), new FakeClock() ), $this->logger );
		return null === $space ? $uploads : $uploads->withSpace( $space );
	}

	public function test_a_graphic_that_leaves_the_margin_free_after_the_byte_limit_is_kept(): void {
		$limit = UploadLimits::MEGABYTES_DEFAULT * self::MIB;
		$space = new FakeDiskSpace( 100 * self::MIB + $limit );
		$this->uploads( $space )->upload( '/tmp/a', 10, self::KIT, 'who' );
		self::assertCount( 1, $this->graphics->records );
		self::assertSame( 1, $space->reads );
	}

	public function test_one_that_would_not_is_refused_with_its_own_code_nothing_written_and_the_shop_told_once_an_hour(): void {
		$limit = UploadLimits::MEGABYTES_DEFAULT * self::MIB;
		$space = new FakeDiskSpace( 100 * self::MIB + $limit - 1 );
		foreach ( array( 1, 2 ) as $time ) {
			try {
				$this->uploads( $space )->upload( '/tmp/a', 10, self::KIT, 'who' . $time );
				self::fail( 'refused' );
			} catch ( SpaceRefused $refused ) {
				self::assertSame( 'cbuild_graphic_space', $refused->getMessage() );
			}
		}
		self::assertSame( array(), $this->graphics->records );
		self::assertSame( array(), $this->graphics->files, 'nothing written' );
		self::assertSame( array( 'graphic_no_space' => true ), $this->logger->keys );
		self::assertSame( Logger::ERROR, $this->logger->lines[0]['level'] ?? null );
		self::assertCount( 1, $this->logger->lines, 'once an hour' );
	}

	public function test_the_disk_is_given_to_a_copy_and_the_service_it_came_from_checks_none(): void {
		$uploads = $this->uploads( null );
		$uploads->withSpace( new FakeDiskSpace( 0 ) );
		$uploads->upload( '/tmp/a', 10, self::KIT, 'who' );
		self::assertCount( 1, $this->graphics->records );
	}

	public function test_nothing_is_refused_where_the_free_space_is_not_known_or_not_asked(): void {
		$this->uploads( new FakeDiskSpace( null ) )->upload( '/tmp/a', 10, self::KIT, 'who1' );
		$this->uploads( null )->upload( '/tmp/b', 10, self::KIT, 'who2' );
		self::assertCount( 2, $this->graphics->records );
		self::assertSame( array(), $this->logger->keys );
	}

	public function test_a_file_refused_for_itself_says_so_before_the_disk_is_read(): void {
		$space = new FakeDiskSpace( 0 );
		try {
			$this->uploads( $space )->upload( '', 0, self::KIT, 'who' );
			self::fail( 'refused' );
		} catch ( GraphicRefused $refused ) {
			self::assertSame( UploadRefusal::Missing, $refused->reason );
		}
		self::assertSame( 0, $space->reads );
	}
}
