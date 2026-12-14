<?php
/**
 * The words that name a graphic's types.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Words\EditorWords;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use PHPUnit\Framework\TestCase;

/**
 * #294's lane audit, 2 (D-2733): the shop's types and the editor's words name a type as `TypeName` does.
 */
final class TypeNamesTest extends TestCase {

	public function test_the_shops_types_and_the_editors_words_name_them_so(): void {
		self::assertSame( 'PNG', GraphicWords::types( UploadLimits::read( array() )->filtered( array( 'types' => array( 'image/png' ) ) ) ) );
		self::assertSame( 'JPEG or PNG', GraphicWords::types( UploadLimits::read( array() ) ) );
		self::assertStringContainsString( 'save a JPEG image', EditorWords::says( array( GraphicType::Jpeg ) ) );
		self::assertStringContainsString( 'save a PNG image', EditorWords::says( array( GraphicType::Png ) ) );
		self::assertStringContainsString( 'saves JPEG and PNG images', EditorWords::saved( array( GraphicType::Jpeg, GraphicType::Png ) ) );
	}

	// The 1.10.0 audit's UX-11 (D-2925): no string writes the types out, since `cbuild_graphic_limits` may narrow them.
	// A translator's comment may give them as an example.
	public function test_no_string_writes_the_types_out(): void {
		$written = array();
		$files   = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../src', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			foreach ( token_get_all( (string) file_get_contents( (string) $file ) ) as $token ) {
				if ( is_array( $token ) && T_CONSTANT_ENCAPSED_STRING === $token[0] && 1 === preg_match( '/JPEG (?:or|and) PNG|PNG (?:or|and) JPEG/', $token[1] ) ) {
					$written[] = basename( (string) $file ) . ':' . $token[2];
				}
			}
		}
		self::assertSame( array(), $written );
	}
}
