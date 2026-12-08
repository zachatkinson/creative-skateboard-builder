<?php
/**
 * The layer images' renditions' names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\SavedImage;
use CreativeBranding\SkateboardBuilder\Adapter\RenditionNames;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): WpLayerRenditions' rules apart from the files.
 */
#[CoversClass( RenditionNames::class )]
#[CoversClass( SavedImage::class )]
final class RenditionNamesTest extends TestCase {

	public function test_each_rendition_is_named_for_its_image_hash_pixels_and_type_avif_first(): void {
		self::assertSame(
			array(
				array( 'image/avif', '12-abc-200x100.avif', array( 200, 100 ) ),
				array( 'image/avif', '12-abc-400x200.avif', array( 400, 200 ) ),
				array( 'image/webp', '12-abc-200x100.webp', array( 200, 100 ) ),
				array( 'image/webp', '12-abc-400x200.webp', array( 400, 200 ) ),
			),
			RenditionNames::each( 12, 'abc', array( array( 200, 100 ), array( 400, 200 ) ) )
		);
		self::assertSame( array(), RenditionNames::each( 12, 'abc', array() ) );
	}

	public function test_the_stem_is_twenty_of_a_hash_of_the_id_the_name_and_the_size(): void {
		self::assertSame( substr( hash( 'sha256', '12|deck.png|300' ), 0, 20 ), RenditionNames::stem( 12, 'deck.png', 300 ) );
		self::assertSame( 20, strlen( RenditionNames::stem( 12, 'deck.png', 300 ) ) );
	}

	public function test_a_clear_keeps_only_the_files_of_the_stem_kept(): void {
		self::assertFalse( RenditionNames::cleared( '12-abc-200x100.avif', 12, 'abc' ) );
		self::assertTrue( RenditionNames::cleared( '12-old-200x100.avif', 12, 'abc' ) );
		self::assertTrue( RenditionNames::cleared( '12-abcd-200x100.avif', 12, 'abc' ), 'the stem whole' );
		self::assertTrue( RenditionNames::cleared( '12-abc-200x100.avif', 12, null ) );
		self::assertTrue( RenditionNames::cleared( '123-abc-200x100.avif', 12, 'abc' ) );
	}

	public function test_a_name_is_a_renditions_only_in_its_own_shape(): void {
		$stem = str_repeat( 'a1', 10 );

		self::assertTrue( RenditionNames::named( '12-' . $stem . '-200x100.avif' ) );
		self::assertTrue( RenditionNames::named( '12-' . $stem . '-200x100.webp' ) );
		self::assertFalse( RenditionNames::named( '12-' . $stem . '-200x100.png' ) );
		self::assertFalse( RenditionNames::named( 'x12-' . $stem . '-200x100.avif' ) );
		self::assertFalse( RenditionNames::named( '12-' . $stem . '-200x100.avif.bak' ) );
		self::assertFalse( RenditionNames::named( '12-' . $stem . '-200x100xavif' ), 'the dot is a dot' );
		self::assertFalse( RenditionNames::named( '12-' . $stem . 'b-200x100.avif' ) );
	}

	public function test_an_image_of_the_size_already_is_not_resized(): void {
		self::assertNull( RenditionNames::resize( array( 200, 100, 3 ), array( 200, 100 ) ) );
		self::assertSame( array( 200, 100 ), RenditionNames::resize( array( 400, 200 ), array( 200, 100 ) ) );
		self::assertSame( array( 200, 100 ), RenditionNames::resize( array( 200, 99 ), array( 200, 100 ) ) );
		self::assertSame( array( 200, 100 ), RenditionNames::resize( false, array( 200, 100 ) ) );
		self::assertSame( array( 200, 100 ), RenditionNames::resize( array(), array( 200, 100 ) ) );
	}

	public function test_a_save_is_said_done_only_for_the_file_and_type_asked(): void {
		self::assertNull(
			SavedImage::checked(
				array(
					'path'      => '/r/1.avif',
					'mime-type' => 'image/avif',
				),
				'/r/1.avif',
				'image/avif'
			)
		);
		self::assertSame( array( 'save', '' ), SavedImage::checked( false, '/r/1.avif', 'image/avif' ) );
		self::assertSame(
			array( 'type', '' ),
			SavedImage::checked(
				array(
					'path'      => '/r/1.avif',
					'mime-type' => 'image/png',
				),
				'/r/1.avif',
				'image/avif'
			)
		);
		self::assertSame(
			array( 'type', '/r/1.png' ),
			SavedImage::checked(
				array(
					'path'      => '/r/1.png',
					'mime-type' => 'image/avif',
				),
				'/r/1.avif',
				'image/avif'
			)
		);
		self::assertSame( array( 'type', '' ), SavedImage::checked( array(), '/r/1.avif', 'image/avif' ) );
	}
}
