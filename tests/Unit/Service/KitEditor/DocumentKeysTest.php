<?php
/**
 * The kit's document names, tied across the layers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * S2-27 (the 1.6.0 audit, D-1174): the editor's document names, the meta keys the kit is stored under and the
 * schemas each document is held to name the same seven documents, so a new one cannot be added to one of them alone.
 */
final class DocumentKeysTest extends TestCase {

	public function test_the_editors_documents_are_the_stored_documents_and_the_schemas(): void {
		$editor = array( Codes::SLOTS, Codes::RULES, Codes::PRESETS, Codes::ASSEMBLY, Codes::PICTURE, Codes::LAYOUT, Codes::SETTINGS );
		self::assertSame( array_keys( Options::kitDocumentNames() ), $editor, 'the meta keys, by the editor\'s names, in order' );

		$schemas = array();
		foreach ( (array) glob( dirname( __DIR__, 4 ) . '/schema/kit-*.json' ) as $file ) {
			$schemas[] = substr( basename( (string) $file, '.json' ), 4 );
		}
		sort( $schemas );
		$sorted = $editor;
		sort( $sorted );
		self::assertSame( $sorted, $schemas, 'a schema for each document, and no other' );
	}

	public function test_every_constant_naming_a_document_is_one_of_the_seven(): void {
		$names = array_keys( Options::kitDocumentNames() );
		foreach ( ( new ReflectionClass( Codes::class ) )->getReflectionConstants() as $constant ) {
			$value = $constant->getValue();
			if ( is_string( $value ) && in_array( $constant->getName(), array( 'SLOTS', 'RULES', 'PRESETS', 'ASSEMBLY', 'PICTURE', 'LAYOUT', 'SETTINGS' ), true ) ) {
				self::assertContains( $value, $names, $constant->getName() );
			}
		}
	}
}
