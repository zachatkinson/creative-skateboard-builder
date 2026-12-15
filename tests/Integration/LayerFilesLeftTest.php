<?php
/**
 * The layer images a test puts in the Media Library leave the uploads folder with it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

/**
 * The 1.11.0 release audit's ALL-K2-12: `LayerFiles` copied each image into the uploads folder and deleted only its
 * temporary file; the attachment's row went with the test's transaction and the file stayed, so the site's uploads
 * grew with every run. The first test makes one of each kind and keeps their files' paths; the second, after the
 * first's tear_down, finds none of them.
 */
final class LayerFilesLeftTest extends IntegrationTestCase {

	/**
	 * The files the first test's attachments made.
	 *
	 * @var list<string>
	 */
	private static array $made = array();

	public function test_a_test_puts_layer_images_in_the_media_library(): void {
		foreach ( array( LayerFiles::attachment( 40, 30 ), LayerFiles::wheel(), LayerFiles::wheels( array( array( 200, 30, 40 ) ) ), LayerFiles::photo() ) as $id ) {
			$file = (string) get_attached_file( $id );
			self::assertFileExists( $file );
			self::$made[] = $file;
		}
	}

	/**
	 * @depends test_a_test_puts_layer_images_in_the_media_library
	 */
	public function test_the_next_test_finds_none_of_their_files(): void {
		self::assertNotSame( array(), self::$made );
		self::assertSame( array(), array_values( array_filter( self::$made, 'file_exists' ) ) );
	}
}
