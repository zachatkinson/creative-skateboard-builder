<?php
/**
 * PictureUpkeep.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\PictureUpkeep;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPictureFiles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-5 (D-3335): the pictures folder's upkeep, its pruning and whether it is at its cap, is its
 * own job, apart from asking for pictures, drawing them and finding them (`ComposedPictures`).
 */
#[CoversClass( PictureUpkeep::class )]
final class PictureUpkeepTest extends TestCase {

	private const int NOW = 1_800_000_000;

	public function test_the_pruning_keeps_thirty_days_under_200_mb(): void {
		$files = new InMemoryPictureFiles();
		( new PictureUpkeep( $files, new FakeClock( self::NOW ) ) )->prune();
		self::assertSame( array( array( self::NOW - 30 * 86400, 200 * 1024 * 1024 ) ), $files->pruned );
	}

	public function test_the_folder_is_full_at_its_cap_or_while_no_prune_has_counted_it(): void {
		$files   = new InMemoryPictureFiles();
		$upkeep  = new PictureUpkeep( $files, new FakeClock( self::NOW ) );
		$counts  = array( null, 0, 200 * 1024 * 1024 - 1, 200 * 1024 * 1024, 200 * 1024 * 1024 + 1 );
		$answers = array();
		foreach ( $counts as $bytes ) {
			$files->bytes = $bytes;
			$answers[]    = $upkeep->full();
		}
		self::assertSame( array( true, false, false, true, true ), $answers );
	}
}
