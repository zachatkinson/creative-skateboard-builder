<?php
/**
 * The plugin's schemas and WordPress's disk, each opened in one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Support\LocalDisk;
use CreativeBranding\SkateboardBuilder\Support\SchemaFile;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.6.0 audit's S4-10 (D-1828): the kits' and the settings' schemas are read through SchemaFile, and every reader
 * and writer of a file opens WordPress's direct disk through LocalDisk. PHPStan refuses either step anywhere else.
 */
final class SchemaAndDiskTest extends IntegrationTestCase {

	public function test_a_schema_is_read_from_the_plugins_folder_and_a_missing_one_is_none(): void {
		$settings = SchemaFile::read( 'settings.json' );
		self::assertIsArray( $settings );
		self::assertSame( 'object', $settings['type'] ?? null );
		self::assertIsArray( SchemaFile::read( 'kit-slots.json' ) );
		self::assertNull( SchemaFile::read( 'no-such-schema.json' ) );
	}

	public function test_the_disk_is_opened_with_its_classes_loaded_and_reads_and_writes(): void {
		$disk = LocalDisk::open();
		self::assertInstanceOf( \WP_Filesystem_Direct::class, $disk );
		$path = get_temp_dir() . 'cbuild-disk-' . wp_generate_password( 8, false ) . '.txt';
		self::assertTrue( $disk->put_contents( $path, 'Written', 0644 ) );
		self::assertSame( 'Written', LocalDisk::open()->get_contents( $path ) );
		self::assertTrue( $disk->delete( $path ) );
	}
}
