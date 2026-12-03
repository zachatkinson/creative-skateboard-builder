<?php
/**
 * The pictures' Site Health verdict.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\PictureHealth;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPictureFiles;
use PHPUnit\Framework\TestCase;

/**
 * C-103 (D-1353): the verdict is its own job, read from the files and the last failure, not the pictures service's.
 */
final class PictureHealthTest extends TestCase {

	public function test_the_verdict_says_the_first_thing_that_stops_a_picture(): void {
		$files = new InMemoryPictureFiles();
		self::assertSame( array( 'status' => Health::GOOD, 'code' => ComposedPictures::HEALTH_FINE ), PictureHealth::of( $files, $files ) );
		$files->failure = 'move_failed';
		self::assertSame( array( 'status' => Health::RECOMMENDED, 'code' => PictureHealth::FAILED ), PictureHealth::of( $files, $files ) );
		self::assertSame( array( 'status' => Health::GOOD, 'code' => ComposedPictures::HEALTH_FINE ), PictureHealth::of( $files, null ), 'no failure kept, as a 1.6.0 container builds it' );
		$files->writable = false;
		self::assertSame( array( 'status' => Health::RECOMMENDED, 'code' => ComposedPictures::HEALTH_UNWRITABLE ), PictureHealth::of( $files, $files ), 'a folder it cannot write, before the last failure' );
		$files->library = null;
		self::assertSame( array( 'status' => Health::RECOMMENDED, 'code' => ComposedPictures::HEALTH_NO_LIBRARY ), PictureHealth::of( $files, $files ), 'no library first: nothing could be drawn anyway' );
	}
}
