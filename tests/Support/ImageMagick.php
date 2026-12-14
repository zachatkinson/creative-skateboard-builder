<?php
/**
 * The integration site's ImageMagick.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use Imagick;
use PHPUnit\Framework\Assert;

/**
 * The one rule for ImageMagick in the integration suite (the 1.11.0 audit's ALL-L3-8, D-3440): wp-env's site and CI's
 * have it, with its JPEG coder, so a test that needs it fails where it is missing, never skips. Two rules stood
 * before: PrintFileTest failed, while PrintOriginalTest and WheelFacesTest passed over it, so a site that lost it ran
 * half their checks and said nothing.
 */
final class ImageMagick {

	/**
	 * Fails where the site has no ImageMagick, or none that reads and writes JPEG.
	 */
	public static function required(): void {
		Assert::assertTrue( class_exists( Imagick::class ), 'The integration site has ImageMagick (D-3440).' );
		Assert::assertNotSame( array(), Imagick::queryFormats( 'JPEG' ), 'Its ImageMagick has a JPEG coder (D-191, D-3440).' );
	}
}
