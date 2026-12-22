<?php
/**
 * Whether a size guide's shoe sizes are the plugin's US sizes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SizeGuide;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\UsSizes;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 whole read's F5-2: one rule for the three shoe size labels.
 */
final class UsSizesTest extends TestCase {

	public function test_the_plugins_rows_and_no_guide_are_us_sizes_and_a_shops_own_are_not(): void {
		self::assertTrue( UsSizes::of( null ), 'no guide: the plugin\'s rows' );
		self::assertTrue( UsSizes::of( SizeGuide::plugins() ), 'the plugin\'s rows' );
		$own = KitSettings::fromDocument(
			array(
				'schema_version' => 1,
				'width_guide'    => array( 'rows' => array( array( 'shoe' => 'EU 40', 'from' => '8' ) ) ),
			)
		)->guide;
		self::assertFalse( UsSizes::of( $own ), 'the shop\'s own rows' );
	}
}
