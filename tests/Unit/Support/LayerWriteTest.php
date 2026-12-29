<?php
/**
 * A part's layer image is written in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-302: the field's save and the import write a layer image through `LayerWrite` alone. What it
 * writes is held in wp-env, by LayerImageFieldTest and the import's tests, since it writes through WooCommerce's CRUD.
 */
final class LayerWriteTest extends TestCase {

	public function test_the_layer_meta_is_written_in_one_place(): void {
		self::assertSame( array( 'Support/LayerWrite.php' ), SourceCode::matching( '/_meta_data\(\s*Options::META_LAYER/' ) );
	}
}
