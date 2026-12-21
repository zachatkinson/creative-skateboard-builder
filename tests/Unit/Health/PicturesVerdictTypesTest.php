<?php
/**
 * The pictures' test names the renditions' types.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use PHPUnit\Framework\TestCase;

/**
 * W6-6 of the 1.13.0 whole read (D-3920): the pictures' test asks the image editors for each type
 * `Renditions::TYPES` lists, and its words name them, AVIF and WebP (D-214). A type added to the list fails here until
 * the words move with it.
 */
final class PicturesVerdictTypesTest extends TestCase {

	public function test_the_words_name_each_type_the_renditions_are_made_in(): void {
		self::assertSame( array( 'image/avif', 'image/webp' ), array_keys( Renditions::TYPES ) );
		self::assertStringContainsString( 'This server\\\'s image editors write neither AVIF nor WebP.', (string) file_get_contents( __DIR__ . '/../../../src/Health/PicturesVerdict.php' ) );
	}
}
