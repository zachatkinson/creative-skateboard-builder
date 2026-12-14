<?php
/**
 * PrintJob.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\PrintJob;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-3 (D-3332): approving a line, making its file again and the walk of the files owed each
 * wrote the print job's arguments. A key renamed in one would queue a job the hook can't read, and the same file twice.
 */
#[CoversClass( PrintJob::class )]
final class PrintJobTest extends TestCase {

	public function test_a_lines_print_job_is_queued_once_with_its_order_and_its_line(): void {
		$queue = new FakeQueue();
		PrintJob::queue( $queue, 41, 7 );
		PrintJob::queue( $queue, 41, 7 );
		self::assertSame( array( array( GraphicApproval::PRINT_JOB, array( 'order' => 41, 'item' => 7 ) ) ), $queue->distinct );
	}

	public function test_no_other_file_queues_the_print_job(): void {
		$copies = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 'PrintJob.php' !== $file->getFilename() && 1 === preg_match( '/enqueue\w*\(\s*(?:GraphicApproval|self)::PRINT_JOB/', (string) file_get_contents( (string) $file ) ) ) {
				$copies[] = $file->getFilename();
			}
		}
		sort( $copies );
		self::assertSame( array(), $copies );
	}
}
