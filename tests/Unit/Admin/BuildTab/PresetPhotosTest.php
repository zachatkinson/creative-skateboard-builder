<?php
/**
 * The presets' rider photos, read with the products.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\PresetPhotos;
use PHPUnit\Framework\TestCase;

/**
 * ROT-A-101: the IDs of the presets' photos, each once, as numbers, and none where a preset names none.
 */
final class PresetPhotosTest extends TestCase {

	public function test_each_photo_once_as_a_number(): void {
		$presets = array(
			'presets' => array(
				array( 'image' => '12' ),
				array( 'image' => 7 ),
				'not a row',
				array( 'image' => '12' ),
				array( 'image' => '' ),
				array( 'name' => 'No photo' ),
			),
		);
		self::assertSame( array( 12, 7 ), PresetPhotos::ids( $presets ) );
	}

	public function test_no_presets_no_photos(): void {
		self::assertSame( array(), PresetPhotos::ids( null ) );
		self::assertSame( array(), PresetPhotos::ids( array( 'presets' => 'none' ) ) );
	}
}
