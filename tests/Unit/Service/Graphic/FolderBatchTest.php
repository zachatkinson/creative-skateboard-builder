<?php
/**
 * FolderBatch.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Service\FolderBatch;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use PHPUnit\Framework\TestCase;

/**
 * D-2729: work over many graphics runs as one batch of the folder that can, and as it was on 1.9.0's or none.
 */
final class FolderBatchTest extends TestCase {

	public function test_the_work_runs_once_as_a_batch_of_the_folder_that_can_and_alone_otherwise(): void {
		$graphics = new InMemoryGraphics();
		self::assertSame( 'done', FolderBatch::over( $graphics, static fn(): string => 'done' ) );
		self::assertSame( 1, $graphics->batches );
		self::assertSame( 2, FolderBatch::over( $this->createStub( GraphicFiles::class ), static fn(): int => 2 ), 'a folder of 1.9.0\'s' );
		self::assertSame( 3, FolderBatch::over( null, static fn(): int => 3 ), 'none given' );
		self::assertSame( 1, $graphics->batches );
	}
}
