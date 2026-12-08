<?php
/**
 * The layer image the panel says is in use is the one the picture draws.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B2-4 (D-2345): the panel's Layer image field chose between the part's own image and
 * its parent's by a rule of its own, beside `DrawnLayer::inUse()`, which the picture draws by. The field reads WooCommerce's
 * products, so `LayerImageFieldTest` (integration) proves what it shows; this reads that it asks the picture's rule.
 */
final class LayerInUseTest extends TestCase {

	public function test_the_field_shows_the_image_the_picture_draws(): void {
		$code = (string) file_get_contents( dirname( __DIR__, 4 ) . '/src/Admin/PartSpecs/Layer.php' );
		self::assertStringContainsString( 'DrawnLayer::inUse(', $code );
		self::assertStringNotContainsString( '$parent > 0 ? $parent : $own', $code );
	}
}
