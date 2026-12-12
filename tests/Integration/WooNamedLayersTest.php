<?php
/**
 * The Media Library's images by file name, in a class of their own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\WooNamedLayers;
use CreativeBranding\SkateboardBuilder\Adapter\WooPartLayers;
use CreativeBranding\SkateboardBuilder\Port\NamedLayers;
use CreativeBranding\SkateboardBuilder\Port\PartLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The release audit's ALL-E5 (D-2983): `WooPartLayers` held two jobs, a part's layer meta and finding an image by its
 * file's name. The second is `WooNamedLayers`, which answers `Port\NamedLayers`; `WooPartLayers` passes its three
 * methods on, for `Port\PartLayers` and for 1.9.0's container. `LayerColumnTest` holds what the import does with them.
 */
final class WooNamedLayersTest extends IntegrationTestCase {

	public function test_an_image_is_found_by_its_files_name_through_either_class_and_the_port_is_the_new_one(): void {
		$image = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$other = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/test-image.png' );
		$named = new WooNamedLayers();
		$parts = new WooPartLayers();
		self::assertInstanceOf( WooNamedLayers::class, $this->service( NamedLayers::class ) );
		self::assertInstanceOf( WooPartLayers::class, $this->service( PartLayers::class ) );
		self::assertInstanceOf( NamedLayers::class, $parts, 'as 1.9.0\'s container binds it' );

		// The uploads folder may hold an earlier test's file of the same name, so each name is read, not assumed.
		$first  = wp_basename( (string) get_attached_file( $image ) );
		$second = wp_basename( (string) get_attached_file( $other ) );
		self::assertSame( array( $image ), $named->named( $first ) );
		self::assertSame(
			array(
				$first     => array( $image ),
				$second    => array( $other ),
				'none.png' => array(),
			),
			$named->allNamed( $first, $second, 'none.png' )
		);
		self::assertSame( $first, $named->fileName( $image ) );
		self::assertSame( '', $named->fileName( 0 ) );

		self::assertSame( $named->named( $first ), $parts->named( $first ), 'passed on' );
		self::assertSame( $named->allNamed( $first, 'none.png' ), $parts->allNamed( $first, 'none.png' ) );
		self::assertSame( $named->fileName( $image ), $parts->fileName( $image ) );
	}

	public function test_the_part_layers_adapter_holds_the_parts_meta_alone(): void {
		$own = array_map( static fn( \ReflectionMethod $method ): string => $method->getName(), ( new \ReflectionClass( WooPartLayers::class ) )->getMethods( \ReflectionMethod::IS_PRIVATE ) );
		self::assertSame( array(), $own, 'the lookup\'s private steps went with it' );
		self::assertSame( array(), array_keys( ( new \ReflectionClass( WooPartLayers::class ) )->getConstants() ) );
	}
}
