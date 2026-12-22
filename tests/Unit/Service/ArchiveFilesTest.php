<?php
/**
 * The images an export's archive takes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Service\ArchiveFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W1-12 (D-3928): the account's graphics and the billed orders' each built the archive's map.
 */
final class ArchiveFilesTest extends TestCase {

	public function test_each_image_still_there_is_taken_by_its_files_name(): void {
		$owner = GraphicOwner::signedIn( 5 )->key;
		$here  = KeptGraphics::png( 'cccccccccccccccccccccccccccccccc', $owner, 2700, 9900, 2048 );
		$gone  = KeptGraphics::png( 'dddddddddddddddddddddddddddddddd', $owner, 2700, 9900, 2048 );
		self::assertSame(
			array( 'cccccccccccccccccccccccccccccccc.png' => '/private/c.png' ),
			ArchiveFiles::of(
				array(
					array(
						'graphic' => $here,
						'path'    => '/private/c.png',
					),
					array(
						'graphic' => $gone,
						'path'    => null,
					),
				)
			)
		);
		self::assertSame( array(), ArchiveFiles::of( array() ) );
	}
}
