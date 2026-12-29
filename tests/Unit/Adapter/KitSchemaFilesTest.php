<?php
/**
 * Each kit document's schema file.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-39: `KitSchemas` listed the documents' names again beside
 * `Options::kitDocumentNames()`. It reads each from there, in its file `schema/kit-<name>.json`, one for each.
 */
final class KitSchemaFilesTest extends TestCase {

	public function test_each_kit_document_has_its_schema_file_and_each_file_its_document(): void {
		$files = array_map( static fn( string $path ): string => basename( $path ), (array) glob( SourceCode::path( 'schema/kit-*.json' ) ) );
		$names = array_map( static fn( string $name ): string => 'kit-' . $name . '.json', array_keys( Options::kitDocumentNames() ) );
		sort( $files );
		sort( $names );
		self::assertSame( $names, $files );
		self::assertStringNotContainsString( "'slots'", SourceCode::code( 'src/Adapter/KitSchemas.php' ) );
	}
}
