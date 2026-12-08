<?php
/**
 * The places on a product's screen an address names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelPlaces;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B-10 (D-2345): a variation's address is the prefix and its ID, as `part-link.ts`
 * reads it.
 */
final class PanelPlacesTest extends TestCase {

	public function test_a_variations_address_is_the_prefix_then_its_id(): void {
		self::assertSame( 'cbuild_variation_12', PanelPlaces::variation( 12 ) );
	}
}
