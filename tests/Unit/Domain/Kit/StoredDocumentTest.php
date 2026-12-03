<?php
/**
 * StoredDocument.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\StoredDocument;
use PHPUnit\Framework\TestCase;

/**
 * D-1631: a kit's document is stored as the JSON text of an object, and anything else reads as none.
 */
final class StoredDocumentTest extends TestCase {

	public function test_the_text_of_an_object_is_a_document(): void {
		self::assertSame(
			array(
				'version' => 1,
				'slots'   => array( array( 'key' => 'deck' ) ),
			),
			StoredDocument::decode( '{"version":1,"slots":[{"key":"deck"}]}' )
		);
	}

	public function test_a_document_is_stored_with_its_slashes_and_letters_as_they_are(): void {
		$document = array(
			'name'  => 'Planche/roues é',
			'slots' => array( array( 'key' => 'deck' ) ),
		);
		$text     = StoredDocument::encode( $document );
		self::assertSame( '{"name":"Planche/roues é","slots":[{"key":"deck"}]}', $text );
		self::assertSame( $document, StoredDocument::decode( $text ) );
		self::assertSame( "{\"name\":\"a\u{FFFD}b\"}", StoredDocument::encode( array( 'name' => "a\xC3b" ) ), 'what is not UTF-8 is replaced' );
	}

	public function test_a_document_json_cannot_write_is_not_stored(): void {
		self::assertNull( StoredDocument::encode( array( 'width' => NAN ) ) );
	}

	public function test_anything_else_is_none(): void {
		foreach ( array( '', 'not json', '[]', '{}', '[1,2]', '"text"', '7', 'null', '{"a":1', null, 7, array( 'a' => 1 ) ) as $stored ) {
			self::assertNull( StoredDocument::decode( $stored ), var_export( $stored, true ) );
		}
	}
}
